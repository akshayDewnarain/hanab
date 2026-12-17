<?php

namespace Application\API\Insights\Controllers;

use Carbon\Carbon;
use Domain\Insights\Models\DashboardRun;
use Domain\Insights\Models\DashboardRunDailyStat;
use Domain\Insights\Models\DashboardRunFeedback;
use Domain\Insights\Models\SavedDashboard;
use Domain\Insights\Refinement\DefinitionDiff;
use Domain\Support\Helpers\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InsightDiagnosticsController
{
    public function summary(Request $request): JsonResponse
    {
        [$from, $to] = $this->range($request);
        $totals = $this->prompts($from, $to)
            ->selectRaw('count(*) as total')
            ->selectRaw("sum(case when status = 'completed' then 1 else 0 end) as completed")
            ->selectRaw("sum(case when status = 'unrecognized' then 1 else 0 end) as unrecognized")
            ->selectRaw("sum(case when status in ('validation_failed', 'execution_failed') then 1 else 0 end) as failed")
            ->selectRaw('sum(case when parent_run_id is not null then 1 else 0 end) as refinements')
            ->selectRaw('sum(case when model is not null then 1 else 0 end) as ai')
            ->selectRaw('avg(duration_ms) as average_duration')
            ->first();
        $rolled = $this->rolled($from, $to);

        return ApiResponse::success('Success', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'prompts' => (int) ($totals->total ?? 0) + (int) $rolled->sum('total'),
            'completed' => (int) ($totals->completed ?? 0) + (int) $rolled->where('status', 'completed')->sum('total'),
            'unrecognized' => (int) ($totals->unrecognized ?? 0) + (int) $rolled->where('status', 'unrecognized')->sum('total'),
            'failed' => (int) ($totals->failed ?? 0) + (int) $rolled->whereIn('status', ['validation_failed', 'execution_failed'])->sum('total'),
            'refinements' => (int) ($totals->refinements ?? 0),
            'saved' => SavedDashboard::query()->whereBetween('created_at', [$from, $to])->count(),
            'feedback' => [
                'positive' => DashboardRunFeedback::query()->whereBetween('created_at', [$from, $to])->where('positive', true)->count(),
                'negative' => DashboardRunFeedback::query()->whereBetween('created_at', [$from, $to])->where('positive', false)->count(),
            ],
            'ai' => (int) ($totals->ai ?? 0) + (int) $rolled->where('model', '!=', '')->sum('total'),
            'averageDurationMs' => $totals->average_duration === null ? null : (int) round((float) $totals->average_duration),
            'topics' => $this->topics($from, $to),
            'visualizations' => $this->visualizations($from, $to),
            'failures' => $this->failures($from, $to),
            'refinementPatterns' => $this->patterns($from, $to),
            'savedTopics' => $this->savedTopics($from, $to),
            'versions' => $this->versions($from, $to),
            'problems' => $this->problems($from, $to),
            'refinementChanges' => $this->refinementChanges($from, $to),
        ]);
    }

    public function runs(Request $request): JsonResponse
    {
        [$from, $to] = $this->range($request);
        $validated = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:200'],
            'status' => ['sometimes', 'nullable', 'in:completed,unrecognized,validation_failed,execution_failed'],
            'interpreter' => ['sometimes', 'nullable', 'string', 'max:40'],
            'model' => ['sometimes', 'nullable', 'string', 'max:80'],
            'kind' => ['sometimes', 'in:all,initial,refinement'],
            'feedback' => ['sometimes', 'in:all,positive,negative,none'],
        ]);

        $runs = $this->prompts($from, $to)
            ->with('feedback')
            ->when(($validated['q'] ?? null) !== null && $validated['q'] !== '', function (Builder $query) use ($validated): void {
                $query->where('prompt', 'like', '%'.addcslashes((string) $validated['q'], '%_\\').'%');
            })
            ->when(($validated['status'] ?? null) !== null && $validated['status'] !== '', fn (Builder $query) => $query->where('status', $validated['status']))
            ->when(($validated['interpreter'] ?? null) !== null && $validated['interpreter'] !== '', fn (Builder $query) => $query->where('interpreter', $validated['interpreter']))
            ->when(($validated['model'] ?? null) !== null && $validated['model'] !== '', fn (Builder $query) => $query->where('model', $validated['model']))
            ->when(($validated['kind'] ?? 'all') === 'initial', fn (Builder $query) => $query->whereNull('parent_run_id'))
            ->when(($validated['kind'] ?? 'all') === 'refinement', fn (Builder $query) => $query->whereNotNull('parent_run_id'))
            ->when(($validated['feedback'] ?? 'all') === 'positive', fn (Builder $query) => $query->whereHas('feedback', fn (Builder $feedback) => $feedback->where('positive', true)))
            ->when(($validated['feedback'] ?? 'all') === 'negative', fn (Builder $query) => $query->whereHas('feedback', fn (Builder $feedback) => $feedback->where('positive', false)))
            ->when(($validated['feedback'] ?? 'all') === 'none', fn (Builder $query) => $query->whereDoesntHave('feedback'))
            ->latest()
            ->paginate(20);

        return ApiResponse::success('Success', [
            'items' => collect($runs->items())->map(fn (DashboardRun $run): array => [
                'id' => $run->id,
                'prompt' => $run->prompt,
                'interpreter' => $run->interpreter,
                'interpreterVersion' => $run->interpreter_version,
                'model' => $run->model,
                'status' => $run->status,
                'durationMs' => $run->duration_ms,
                'intent' => $run->intent,
                'refinement' => $run->parent_run_id !== null,
                'feedback' => $run->feedback === null ? null : ($run->feedback->positive ? 'positive' : 'negative'),
                'createdAt' => $run->created_at?->toIso8601String(),
            ])->all(),
            'currentPage' => $runs->currentPage(),
            'lastPage' => $runs->lastPage(),
        ]);
    }

    public function show(string $run): JsonResponse
    {
        $record = DashboardRun::query()
            ->with([
                'feedback',
                'savedDashboards',
                'parent:id,prompt,status,intent,structured_query,visualization_config',
                'children' => fn ($query) => $query->where('origin', 'follow_up')->orderBy('created_at')->limit(50),
            ])
            ->findOrFail($run);

        return ApiResponse::success('Success', [
            'id' => $record->id,
            'userId' => $record->user_id,
            'sessionId' => $record->session_id,
            'origin' => $record->origin,
            'prompt' => $record->prompt,
            'interpreter' => $record->interpreter,
            'interpreterVersion' => $record->interpreter_version,
            'promptTemplateVersion' => $record->prompt_template_version,
            'schemaVersion' => $record->schema_version,
            'model' => $record->model,
            'intent' => $record->intent,
            'status' => $record->status,
            'errorCode' => $record->error_code,
            'errorMessage' => $record->error_message,
            'durationMs' => $record->duration_ms,
            'startedAt' => $record->started_at?->toIso8601String(),
            'completedAt' => $record->completed_at?->toIso8601String(),
            'structuredQuery' => $record->structured_query,
            'visualization' => $record->visualization_config,
            'parent' => $record->parent === null ? null : [
                'id' => $record->parent->id,
                'prompt' => $record->parent->prompt,
                'status' => $record->parent->status,
                'intent' => $record->parent->intent,
            ],
            'refinements' => $record->children->map(fn (DashboardRun $child): array => [
                'id' => $child->id,
                'prompt' => $child->prompt,
                'status' => $child->status,
                'intent' => $child->intent,
                'createdAt' => $child->created_at?->toIso8601String(),
            ])->all(),
            'saved' => $record->savedDashboards->map(fn ($dashboard): array => [
                'id' => $dashboard->id,
                'title' => $dashboard->title,
            ])->all(),
            'feedback' => $record->feedback === null ? null : [
                'positive' => $record->feedback->positive,
                'reason' => $record->feedback->reason,
                'comment' => $record->feedback->comment,
            ],
            'diagnosticsEnabled' => (bool) config('insights.diagnostics'),
            'trace' => $this->trace($record),
            'repair' => [
                'attempted' => (bool) $record->repair_attempted,
                'succeeded' => (bool) $record->repair_succeeded,
                'durationMs' => $record->repair_duration_ms,
                'errors' => is_array($record->validation_errors) ? $record->validation_errors : [],
            ],
            'changes' => $record->parent === null ? null : DefinitionDiff::compare(
                $record->parent->structured_query,
                $record->parent->visualization_config,
                $record->structured_query,
                $record->visualization_config,
            ),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function trace(DashboardRun $run): ?array
    {
        if (! config('insights.diagnostics')) {
            return null;
        }

        $trace = $run->trace()->where('expires_at', '>', now())->first();
        if ($trace === null) {
            return null;
        }

        return [
            'model' => $trace->model,
            'request' => $trace->request_payload,
            'response' => $trace->response_payload,
            'tokenUsage' => $trace->token_usage,
            'durationMs' => $trace->duration_ms,
            'expiresAt' => $trace->expires_at?->toIso8601String(),
        ];
    }

    /**
     * @return Builder<DashboardRun>
     */
    private function prompts(Carbon $from, Carbon $to): Builder
    {
        return DashboardRun::query()
            ->whereIn('origin', ['ask', 'follow_up'])
            ->whereBetween('created_at', [$from, $to]);
    }

    /**
     * @return list<array{intent: string, total: int}>
     */
    private function topics(Carbon $from, Carbon $to): array
    {
        return $this->prompts($from, $to)
            ->whereNotNull('intent')
            ->select('intent')
            ->selectRaw('count(*) as total')
            ->groupBy('intent')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn (DashboardRun $run): array => [
                'intent' => (string) $run->intent,
                'total' => (int) $run->total,
            ])
            ->all();
    }

    /**
     * @return list<array{type: string, total: int}>
     */
    private function visualizations(Carbon $from, Carbon $to): array
    {
        $counts = [];
        $rows = $this->prompts($from, $to)
            ->where('status', 'completed')
            ->whereNotNull('intent')
            ->select('intent')
            ->selectRaw('count(*) as total')
            ->groupBy('intent')
            ->get();
        foreach ($rows as $row) {
            foreach (explode('+', (string) $row->intent) as $type) {
                if (! in_array($type, ['kpi', 'bar', 'table'], true)) {
                    continue;
                }
                $counts[$type] = ($counts[$type] ?? 0) + (int) $row->total;
            }
        }
        arsort($counts);

        return collect($counts)->map(fn (int $total, string $type): array => [
            'type' => $type,
            'total' => $total,
        ])->values()->all();
    }

    /**
     * @return list<array{prompt: string, status: string, errorCode: string|null, total: int}>
     */
    private function failures(Carbon $from, Carbon $to): array
    {
        return $this->prompts($from, $to)
            ->whereIn('status', ['unrecognized', 'validation_failed', 'execution_failed'])
            ->select('prompt', 'status', 'error_code')
            ->selectRaw('count(*) as total')
            ->groupBy('prompt', 'status', 'error_code')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn (DashboardRun $run): array => [
                'prompt' => $run->prompt,
                'status' => $run->status,
                'errorCode' => $run->error_code,
                'total' => (int) $run->total,
            ])
            ->all();
    }

    /**
     * @return list<array{from: string, to: string, total: int}>
     */
    private function patterns(Carbon $from, Carbon $to): array
    {
        $pairs = [];
        $children = DashboardRun::query()
            ->where('origin', 'follow_up')
            ->whereNotNull('parent_run_id')
            ->whereBetween('created_at', [$from, $to])
            ->with('parent:id,intent')
            ->limit(500)
            ->get(['id', 'parent_run_id', 'intent']);
        foreach ($children as $child) {
            $fromIntent = $child->parent?->intent;
            $toIntent = $child->intent;
            if (! is_string($fromIntent) || ! is_string($toIntent) || $fromIntent === $toIntent) {
                continue;
            }
            $key = $fromIntent.'→'.$toIntent;
            $pairs[$key] = ($pairs[$key] ?? 0) + 1;
        }
        arsort($pairs);

        return collect(array_slice($pairs, 0, 8, true))->map(function (int $total, string $key): array {
            [$fromIntent, $toIntent] = explode('→', $key, 2);

            return ['from' => $fromIntent, 'to' => $toIntent, 'total' => $total];
        })->values()->all();
    }

    /**
     * @return list<array{intent: string, total: int}>
     */
    private function savedTopics(Carbon $from, Carbon $to): array
    {
        return SavedDashboard::query()
            ->whereBetween('saved_dashboards.created_at', [$from, $to])
            ->join('dashboard_runs', 'dashboard_runs.id', '=', 'saved_dashboards.dashboard_run_id')
            ->whereNotNull('dashboard_runs.intent')
            ->select('dashboard_runs.intent')
            ->selectRaw('count(*) as total')
            ->groupBy('dashboard_runs.intent')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn ($row): array => [
                'intent' => (string) $row->intent,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    /**
     * @return array{
     *     errors: list<array{code: string, total: int}>,
     *     unrecognized: list<array{intent: string, total: int}>,
     *     invalidPlans: int,
     *     repair: array{attempted: int, succeeded: int}
     * }
     */
    private function problems(Carbon $from, Carbon $to): array
    {
        $errors = $this->prompts($from, $to)
            ->whereNotNull('error_code')
            ->select('error_code')
            ->selectRaw('count(*) as total')
            ->groupBy('error_code')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn (DashboardRun $run): array => [
                'code' => (string) $run->error_code,
                'total' => (int) $run->total,
            ])
            ->all();

        $unrecognized = $this->prompts($from, $to)
            ->where('status', 'unrecognized')
            ->select('intent')
            ->selectRaw('count(*) as total')
            ->groupBy('intent')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn (DashboardRun $run): array => [
                'intent' => $run->intent === null || $run->intent === '' ? '—' : (string) $run->intent,
                'total' => (int) $run->total,
            ])
            ->all();

        $repair = $this->prompts($from, $to)
            ->selectRaw('sum(case when repair_attempted = 1 then 1 else 0 end) as attempted')
            ->selectRaw('sum(case when repair_succeeded = 1 then 1 else 0 end) as succeeded')
            ->first();
        $rolled = $this->rolled($from, $to);
        $invalid = (int) $this->prompts($from, $to)->where('status', 'validation_failed')->count()
            + (int) $rolled->where('status', 'validation_failed')->sum('total');

        return [
            'errors' => $errors,
            'unrecognized' => $unrecognized,
            'invalidPlans' => $invalid,
            'repair' => [
                'attempted' => (int) ($repair->attempted ?? 0) + (int) $rolled->sum('repair_attempted'),
                'succeeded' => (int) ($repair->succeeded ?? 0) + (int) $rolled->sum('repair_succeeded'),
            ],
        ];
    }

    /**
     * @return array{changes: list<array{type: string, total: int}>, charts: list<array{from: string, to: string, total: int}>}
     */
    private function refinementChanges(Carbon $from, Carbon $to): array
    {
        $children = $this->prompts($from, $to)
            ->where('origin', 'follow_up')
            ->whereNotNull('parent_run_id')
            ->with('parent:id,structured_query,visualization_config')
            ->limit(200)
            ->get();
        $changes = [];
        $charts = [];
        foreach ($children as $child) {
            if ($child->parent === null) {
                continue;
            }
            $diff = DefinitionDiff::compare(
                $child->parent->structured_query,
                $child->parent->visualization_config,
                $child->structured_query,
                $child->visualization_config,
            );
            if ($diff === null) {
                continue;
            }
            foreach ($diff as $change) {
                $type = is_string($change['type'] ?? null) ? $change['type'] : '';
                if ($type === '') {
                    continue;
                }
                $changes[$type] = ($changes[$type] ?? 0) + 1;
                if ($type === 'visualization_changed') {
                    $key = (string) ($change['from'] ?? '').'→'.(string) ($change['to'] ?? '');
                    $charts[$key] = ($charts[$key] ?? 0) + 1;
                }
            }
        }
        arsort($changes);
        arsort($charts);

        return [
            'changes' => collect(array_slice($changes, 0, 8, true))->map(fn (int $total, string $type): array => [
                'type' => $type,
                'total' => $total,
            ])->values()->all(),
            'charts' => collect(array_slice($charts, 0, 8, true))->map(function (int $total, string $key): array {
                [$from, $to] = explode('→', $key, 2);

                return ['from' => $from, 'to' => $to, 'total' => $total];
            })->values()->all(),
        ];
    }

    /**
     * @return list<array{interpreterVersion: string, templateVersion: string|null, model: string|null, total: int, completed: int, invalid: int, repairAttempted: int, repairSucceeded: int, refinements: int, negativeFeedback: int, averageDurationMs: int|null}>
     */
    private function versions(Carbon $from, Carbon $to): array
    {
        $buckets = [];
        $rows = $this->prompts($from, $to)
            ->select('interpreter_version', 'prompt_template_version', 'model')
            ->selectRaw('count(*) as total')
            ->selectRaw("sum(case when status = 'completed' then 1 else 0 end) as completed")
            ->selectRaw("sum(case when status = 'validation_failed' then 1 else 0 end) as invalid")
            ->selectRaw('sum(case when repair_attempted = 1 then 1 else 0 end) as repair_attempted_total')
            ->selectRaw('sum(case when repair_succeeded = 1 then 1 else 0 end) as repair_succeeded_total')
            ->selectRaw('sum(case when parent_run_id is not null then 1 else 0 end) as refinements')
            ->selectRaw('avg(duration_ms) as average_duration')
            ->groupBy('interpreter_version', 'prompt_template_version', 'model')
            ->get();
        foreach ($rows as $run) {
            $key = $this->versionKey($run->interpreter_version, $run->prompt_template_version, $run->model);
            $buckets[$key] = [
                'interpreterVersion' => (string) $run->interpreter_version,
                'templateVersion' => $run->prompt_template_version,
                'model' => $run->model,
                'total' => (int) $run->total,
                'completed' => (int) $run->completed,
                'invalid' => (int) $run->invalid,
                'repairAttempted' => (int) $run->repair_attempted_total,
                'repairSucceeded' => (int) $run->repair_succeeded_total,
                'refinements' => (int) $run->refinements,
                'negativeFeedback' => 0,
                'averageDurationMs' => $run->average_duration === null ? null : (int) round((float) $run->average_duration),
            ];
        }

        $feedback = DashboardRunFeedback::query()
            ->join('dashboard_runs', 'dashboard_runs.id', '=', 'dashboard_run_feedback.dashboard_run_id')
            ->whereIn('dashboard_runs.origin', ['ask', 'follow_up'])
            ->whereBetween('dashboard_runs.created_at', [$from, $to])
            ->where('dashboard_run_feedback.positive', false)
            ->select('dashboard_runs.interpreter_version', 'dashboard_runs.prompt_template_version', 'dashboard_runs.model')
            ->selectRaw('count(*) as negative')
            ->groupBy('dashboard_runs.interpreter_version', 'dashboard_runs.prompt_template_version', 'dashboard_runs.model')
            ->get();
        foreach ($feedback as $row) {
            $key = $this->versionKey($row->interpreter_version, $row->prompt_template_version, $row->model);
            if (! isset($buckets[$key])) {
                continue;
            }
            $buckets[$key]['negativeFeedback'] = (int) $row->negative;
        }

        foreach ($this->rolled($from, $to) as $stat) {
            $template = $stat->prompt_template_version === '' ? null : $stat->prompt_template_version;
            $model = $stat->model === '' ? null : $stat->model;
            $key = $this->versionKey($stat->interpreter_version, $template, $model);
            if (! isset($buckets[$key])) {
                $buckets[$key] = [
                    'interpreterVersion' => (string) $stat->interpreter_version,
                    'templateVersion' => $template,
                    'model' => $model,
                    'total' => 0,
                    'completed' => 0,
                    'invalid' => 0,
                    'repairAttempted' => 0,
                    'repairSucceeded' => 0,
                    'refinements' => 0,
                    'negativeFeedback' => 0,
                    'averageDurationMs' => null,
                ];
            }
            $buckets[$key]['total'] += (int) $stat->total;
            if ($stat->status === 'completed') {
                $buckets[$key]['completed'] += (int) $stat->total;
            }
            if ($stat->status === 'validation_failed') {
                $buckets[$key]['invalid'] += (int) $stat->total;
            }
            $buckets[$key]['repairAttempted'] += (int) $stat->repair_attempted;
            $buckets[$key]['repairSucceeded'] += (int) $stat->repair_succeeded;
        }

        uasort($buckets, fn (array $left, array $right): int => $right['total'] <=> $left['total']);

        return array_values(array_slice($buckets, 0, 8));
    }

    private function versionKey(?string $interpreter, ?string $template, ?string $model): string
    {
        return ($interpreter ?? '')."\n".($template ?? '')."\n".($model ?? '');
    }

    private function rolled(Carbon $from, Carbon $to)
    {
        return DashboardRunDailyStat::query()
            ->whereBetween('day', [$from->toDateString(), $to->toDateString()])
            ->get();
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date'],
        ]);
        $from = isset($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : now()->subDays(29)->startOfDay();
        $to = isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now()->endOfDay();
        if ($from->greaterThan($to)) {
            return [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }
}
