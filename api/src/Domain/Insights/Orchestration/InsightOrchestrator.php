<?php

namespace Domain\Insights\Orchestration;

use Domain\Auth\Models\User;
use Domain\Insights\InsightException;
use Domain\Insights\Intelligence\FollowUpInterpreter;
use Domain\Insights\Intelligence\QuestionResolver;
use Domain\Insights\Presentation\DashboardComposer;
use Domain\Insights\Presentation\DashboardValidator;
use Domain\Insights\Query\HanabQueryEngine;
use Domain\Insights\Query\QueryDefinition;
use Domain\Insights\Query\QueryValidator;
use Domain\Insights\State\InsightStateStore;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class InsightOrchestrator
{
    public function __construct(
        private QuestionResolver $resolver,
        private FollowUpInterpreter $followUps,
        private QueryValidator $validator,
        private HanabQueryEngine $engine,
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
        $revised = $this->followUps->apply($question, $payload);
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
     * @return array<string, mixed>
     */
    public function restore(User $user): array
    {
        $state = $this->states->find($user);
        if ($state === null || ! is_array($state->definition)) {
            return $this->emptyState();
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
    private function emptyState(): array
    {
        return [
            'status' => 'empty',
            'code' => null,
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

        $result = $this->envelope($requestId, 'ok', null, $executed['datasets'], $layout, $query->toArray(), $started, $interpreter);
        if ($persist) {
            $result['state'] = ['revision' => $this->states->put($user, $query->toArray(), $hint)];
        }
        $this->log($user, $result);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $datasets
     * @param  array<string, mixed>|null  $layout
     * @param  array<string, mixed>|null  $query
     * @param  list<string>  $suggestions
     * @return array<string, mixed>
     */
    private function envelope(string $requestId, string $status, ?string $code, array $datasets, ?array $layout, ?array $query, int $started, string $interpreter = 'none', array $suggestions = []): array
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

        return [
            'requestId' => $requestId,
            'schemaVersion' => 1,
            'status' => $status,
            'code' => $code,
            'context' => [
                'resource' => $query['resource'] ?? null,
                'operation' => $query['operation'] ?? null,
            ],
            'query' => $query,
            'datasets' => $datasets,
            'layout' => $layout,
            'meta' => [
                'generatedAt' => now()->toIso8601String(),
                'durationMs' => (int) ((hrtime(true) - $started) / 1_000_000),
                'freshness' => 'live',
                'interpreter' => $interpreter,
            ],
            'suggestions' => array_values($suggestions),
        ];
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
        ]);
    }
}
