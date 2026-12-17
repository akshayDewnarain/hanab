<?php

namespace Domain\Insights\Orchestration;

use Domain\Auth\Models\User;
use Domain\Insights\InsightException;
use Domain\Insights\Intelligence\FollowUpInterpreter;
use Domain\Insights\Intelligence\QuestionResolver;
use Domain\Insights\Models\InsightState;
use Domain\Insights\Observability\PlanRepairReport;
use Domain\Insights\Planning\DashboardPlan;
use Domain\Insights\Planning\DashboardPlanner;
use Domain\Insights\Planning\DashboardPlanValidator;
use Domain\Insights\Presentation\DashboardComposer;
use Domain\Insights\Presentation\DashboardValidator;
use Domain\Insights\Query\HanabQueryEngine;
use Domain\Insights\Query\QueryDefinition;
use Domain\Insights\Query\QueryRunner;
use Domain\Insights\Query\QueryValidator;
use Domain\Insights\State\InsightStateStore;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class InsightOrchestrator
{
    public function __construct(
        private QuestionResolver $resolver,
        private DashboardPlanner $planner,
        private DashboardPlanValidator $plans,
        private FollowUpInterpreter $followUps,
        private QueryValidator $validator,
        private HanabQueryEngine $engine,
        private QueryRunner $runner,
        private DashboardComposer $composer,
        private DashboardValidator $layouts,
        private InsightStateStore $states,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function ask(User $user, string $question): array
    {
        $started = hrtime(true);
        $requestId = (string) Str::uuid();

        if ($this->planner->enabled()) {
            $planned = $this->planner->plan($question, null);
            if ($planned instanceof DashboardPlan) {
                return $this->renderPlan($user, $planned, 'model', $started, $requestId, true, false, null);
            }
            if (is_array($planned)) {
                return $this->plannerStatus($user, $planned, $started, $requestId);
            }

            $result = $this->askResolved($user, $question, $started, $requestId);
            $result['meta']['planner'] = 'unavailable';
            $result['meta']['limitation'] = 'PLANNER_UNAVAILABLE';

            return $result;
        }

        return $this->askResolved($user, $question, $started, $requestId);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function followUp(User $user, string $question, array $payload, ?int $baseRevision = null): array
    {
        $current = $this->states->find($user);
        if ($baseRevision !== null && $current !== null && $current->revision !== $baseRevision) {
            throw new InsightException('REVISION_CONFLICT', 'The dashboard changed.', [], 409);
        }

        $started = hrtime(true);
        $requestId = (string) Str::uuid();

        if ($this->planner->enabled()) {
            $stored = $this->storedPlan($current);
            $base = $stored ?? (isset($payload['plan']) && is_array($payload['plan']) ? $this->plans->validate($payload['plan']) : null);
            if ($base instanceof DashboardPlan) {
                $revised = $this->planner->plan($question, $base->toArray());
                if ($revised instanceof DashboardPlan) {
                    return $this->renderPlan(
                        $user,
                        $revised,
                        'model',
                        $started,
                        $requestId,
                        true,
                        true,
                        is_array($current?->datasets) ? $current->datasets : null,
                    );
                }
                if (is_array($revised)) {
                    return $this->plannerStatus($user, $revised, $started, $requestId, 'FOLLOW_UP_UNSUPPORTED');
                }

                $result = $this->envelope($requestId, 'unsupported', 'FOLLOW_UP_UNSUPPORTED', [], null, null, $started, 'model', [], null, 'PLANNER_UNAVAILABLE');
                $this->log($user, $result);

                return $result;
            }
        }

        $query = $payload['query'] ?? null;
        if (! is_array($query)) {
            $result = $this->envelope($requestId, 'unsupported', 'FOLLOW_UP_UNSUPPORTED', [], null, null, $started, 'follow-up');
            $this->log($user, $result);

            return $result;
        }

        $revised = $this->followUps->apply($question, $query);
        if ($revised === null) {
            $result = $this->envelope($requestId, 'unsupported', 'FOLLOW_UP_UNSUPPORTED', [], null, null, $started, 'follow-up');
            $this->log($user, $result);

            return $result;
        }

        return $this->render($user, $this->validator->validate($revised['query']), [
            'titleKey' => $revised['titleKey'],
            'titleParams' => $revised['titleParams'],
            'presentation' => $revised['presentation'],
        ], 'follow-up', $started, $requestId);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function query(User $user, array $payload): array
    {
        $started = hrtime(true);
        $requestId = (string) Str::uuid();

        return $this->render($user, $this->validator->validate($payload), null, 'query', $started, $requestId);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function executePlan(User $user, array $payload): array
    {
        $plan = $this->plans->validate($payload);
        $current = $this->states->find($user);
        $started = hrtime(true);
        $requestId = (string) Str::uuid();

        return $this->renderPlan(
            $user,
            $plan,
            'query',
            $started,
            $requestId,
            true,
            true,
            is_array($current?->datasets) ? $current->datasets : null,
        );
    }

    /**
     * Runs a stored plan again. Cached rows are not reused.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function reopenPlan(User $user, array $payload): array
    {
        $plan = $this->plans->validate($payload);
        $started = hrtime(true);

        return $this->renderPlan($user, $plan, 'restore', $started, (string) Str::uuid(), true, false, null);
    }

    /**
     * @return array<string, mixed>
     */
    public function restore(User $user): array
    {
        $state = $this->states->find($user);
        if ($state === null || ! is_array($state->definition)) {
            return $this->emptyState();
        }

        $plan = $this->storedPlan($state);
        if ($plan instanceof DashboardPlan) {
            $started = hrtime(true);
            $requestId = (string) Str::uuid();
            $result = $this->renderPlan($user, $plan, 'restore', $started, $requestId, false, false, null, true);
            $result['state'] = ['revision' => $state->revision];

            return $result;
        }

        try {
            $query = $this->validator->validate($state->definition);
        } catch (InsightException) {
            $this->states->forget($user);

            return $this->emptyState();
        }

        $started = hrtime(true);
        $requestId = (string) Str::uuid();
        $presentation = is_array($state->presentation) ? $state->presentation : null;
        $result = $this->render($user, $query, $presentation, 'restore', $started, $requestId, false);
        $result['state'] = ['revision' => $state->revision];

        return $result;
    }

    public function forget(User $user): void
    {
        $this->states->forget($user);
    }

    /**
     * @return array<string, mixed>
     */
    private function askResolved(User $user, string $question, int $started, string $requestId): array
    {
        $interpreted = $this->resolver->resolve($question);
        $source = is_string($interpreted['source'] ?? null) ? $interpreted['source'] : 'none';
        if (($interpreted['ambiguous'] ?? false) === true) {
            $result = $this->envelope($requestId, 'ambiguous', 'AMBIGUOUS_QUESTION', [], null, null, $started, $source, $interpreted['choices'] ?? []);
            $this->log($user, $result);

            return $result;
        }
        if (($interpreted['unavailable'] ?? false) === true) {
            $result = $this->envelope($requestId, 'unavailable', 'DATA_UNAVAILABLE', [], null, null, $started, $source);
            $this->log($user, $result);

            return $result;
        }
        if (! isset($interpreted['query']) || ! is_array($interpreted['query'])) {
            $result = $this->envelope($requestId, 'unsupported', 'UNSUPPORTED_QUESTION', [], null, null, $started, $source);
            $this->log($user, $result);

            return $result;
        }

        return $this->render($user, $this->validator->validate($interpreted['query']), [
            'titleKey' => is_string($interpreted['titleKey'] ?? null) ? $interpreted['titleKey'] : 'INSIGHTS_TITLE_RESULTS',
            'titleParams' => is_array($interpreted['titleParams'] ?? null) ? $interpreted['titleParams'] : [],
        ], $source, $started, $requestId);
    }

    /**
     * @param  array<string, mixed>  $planned
     * @return array<string, mixed>
     */
    private function plannerStatus(User $user, array $planned, int $started, string $requestId, string $unsupported = 'UNSUPPORTED_QUESTION'): array
    {
        $status = is_string($planned['status'] ?? null) ? $planned['status'] : 'unsupported';
        if ($status === 'ambiguous') {
            $choices = is_array($planned['choices'] ?? null) ? $planned['choices'] : [];
            $result = $this->envelope($requestId, 'ambiguous', 'AMBIGUOUS_QUESTION', [], null, null, $started, 'model', $choices);
        } elseif ($status === 'unavailable') {
            $result = $this->envelope($requestId, 'unavailable', 'DATA_UNAVAILABLE', [], null, null, $started, 'model');
        } elseif ($status === 'invalid') {
            $result = $this->envelope($requestId, 'invalid', 'PLAN_INVALID', [], null, null, $started, 'model');
        } elseif ($status === 'provider_error') {
            $result = $this->envelope($requestId, 'error', 'MODEL_PROVIDER_ERROR', [], null, null, $started, 'model');
        } else {
            $result = $this->envelope($requestId, 'unsupported', $unsupported, [], null, null, $started, 'model');
        }
        $this->log($user, $result);

        return $result;
    }

    private function storedPlan(?InsightState $state): ?DashboardPlan
    {
        if ($state === null || ! is_array($state->definition) || ! isset($state->definition['queries'], $state->definition['components'])) {
            return null;
        }

        try {
            return $this->plans->validate($state->definition);
        } catch (InsightException) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyState(): array
    {
        return [
            'status' => 'empty',
            'code' => null,
            'plan' => null,
            'query' => null,
            'datasets' => [],
            'layout' => null,
            'state' => null,
        ];
    }

    /**
     * @param  array{titleKey?: string, titleParams?: array<string, string>, presentation?: string}|null  $hint
     * @return array<string, mixed>
     */
    private function render(User $user, QueryDefinition $query, ?array $hint, string $interpreter, int $started, string $requestId, bool $persist = true): array
    {
        $executed = $this->engine->run($user, $query);
        $layout = $this->composer->compose($query, $executed['datasets'], $hint);
        if (! $this->layouts->valid($layout, $executed['datasets'])) {
            $layout = $this->composer->fallback($executed['datasets']);
        }

        $result = $this->envelope($requestId, 'ok', null, $executed['datasets'], $layout, $query->toArray(), $started, $interpreter, [], null, null, 1);
        if ($persist) {
            $result['state'] = ['revision' => $this->states->put($user, $query->toArray(), $hint)];
        }
        $this->log($user, $result);

        return $result;
    }

    /**
     * @param  array<string, mixed>|null  $cache
     * @return array<string, mixed>
     */
    private function renderPlan(User $user, DashboardPlan $plan, string $interpreter, int $started, string $requestId, bool $persist, bool $reuse, ?array $cache, bool $refreshCache = false): array
    {
        $run = $this->runner->run($user, $plan->queries, $cache, $reuse);
        $datasets = $this->flatten($run['byName']);
        $layout = $this->composer->assemble($plan);
        if (! $this->plans->bound($layout, $datasets)) {
            $result = $this->envelope($requestId, 'invalid', 'PLAN_INVALID', [], null, null, $started, $interpreter, [], null, null, $run['executed']);
            $this->log($user, $result);

            return $result;
        }

        $result = $this->envelope($requestId, 'ok', null, $datasets, $layout, null, $started, $interpreter, [], $plan->toArray(), null, $run['executed']);
        if ($persist) {
            $result['state'] = ['revision' => $this->states->put($user, $plan->toArray(), null, $run['cache'], true)];
        } elseif ($refreshCache) {
            $this->states->refreshCache($user, $run['cache']);
        }
        $this->log($user, $result);

        return $result;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byName
     * @return array<string, mixed>
     */
    private function flatten(array $byName): array
    {
        $datasets = [];
        foreach ($byName as $name => $group) {
            $datasets[$name] = $group;
        }

        return $datasets;
    }

    /**
     * @param  array<string, mixed>  $datasets
     * @param  array<string, mixed>|null  $layout
     * @param  array<string, mixed>|null  $query
     * @param  list<string>  $suggestions
     * @param  array<string, mixed>|null  $plan
     * @return array<string, mixed>
     */
    private function envelope(string $requestId, string $status, ?string $code, array $datasets, ?array $layout, ?array $query, int $started, string $interpreter = 'none', array $suggestions = [], ?array $plan = null, ?string $limitation = null, ?int $executed = null): array
    {
        if ($suggestions === [] && $status === 'unsupported') {
            $suggestions = [
                'INSIGHTS_EXAMPLE_SKILL',
                'INSIGHTS_EXAMPLE_CERTIFICATE',
                'INSIGHTS_EXAMPLE_DISTRIBUTION',
                'INSIGHTS_EXAMPLE_MISSING',
                'INSIGHTS_EXAMPLE_LOCATIONS',
            ];
        }

        $result = [
            'requestId' => $requestId,
            'schemaVersion' => 1,
            'status' => $status,
            'code' => $code,
            'context' => [
                'resource' => $query['resource'] ?? ($plan === null ? null : 'employee'),
                'operation' => $query['operation'] ?? null,
            ],
            'plan' => $plan,
            'query' => $query,
            'datasets' => $datasets,
            'layout' => $layout,
            'meta' => [
                'generatedAt' => now()->toIso8601String(),
                'durationMs' => (int) ((hrtime(true) - $started) / 1_000_000),
                'freshness' => 'live',
                'interpreter' => $interpreter,
                'planner' => match (true) {
                    $limitation === 'PLANNER_UNAVAILABLE' => 'unavailable',
                    $code === 'MODEL_PROVIDER_ERROR' => 'provider',
                    $interpreter === 'model' => 'model',
                    default => null,
                },
                'limitation' => $limitation,
                'executedQueries' => $executed,
            ],
            'suggestions' => array_values($suggestions),
        ];
        if ($interpreter !== 'model') {
            return $result;
        }
        $report = app(PlanRepairReport::class);
        $result['meta']['repairAttempted'] = $report->attempted;
        $result['meta']['repairSucceeded'] = $report->succeeded;
        $result['meta']['repairDurationMs'] = $report->durationMs;
        if ($report->errors !== []) {
            $result['meta']['validationErrors'] = $report->errors;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function log(User $user, array $result): void
    {
        $summary = $result['datasets']['summary']['value'] ?? null;
        Log::info('insights.ask', [
            'request_id' => $result['requestId'],
            'user_id' => $user->id,
            'status' => $result['status'],
            'operation' => $result['context']['operation'] ?? null,
            'interpreter' => $result['meta']['interpreter'] ?? null,
            'duration_ms' => $result['meta']['durationMs'] ?? null,
            'result_count' => is_numeric($summary) ? (int) $summary : null,
            'executed_queries' => $result['meta']['executedQueries'] ?? null,
        ]);
    }
}
