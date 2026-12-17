<?php

namespace Application\API\Insights\Controllers;

use Domain\Auth\Models\User;
use Domain\Insights\InsightException;
use Domain\Insights\Models\DashboardRun;
use Domain\Insights\Models\DashboardRunFeedback;
use Domain\Insights\Models\SavedDashboard;
use Domain\Insights\Observability\DashboardRunRecorder;
use Domain\Insights\Observability\InsightRedactor;
use Domain\Insights\Orchestration\InsightOrchestrator;
use Domain\Support\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InsightLibraryController
{
    public function runs(Request $request): JsonResponse
    {
        $runs = DashboardRun::query()
            ->where('user_id', $this->user($request)->id)
            ->whereIn('origin', ['ask', 'follow_up'])
            ->withExists('savedDashboards as saved')
            ->latest()
            ->paginate(10);

        return ApiResponse::success('Success', [
            'items' => collect($runs->items())->map(fn (DashboardRun $run): array => [
                'id' => $run->id,
                'prompt' => $run->prompt,
                'status' => $run->status,
                'intent' => $run->intent,
                'createdAt' => $run->created_at?->toIso8601String(),
                'saved' => (bool) $run->saved,
            ])->all(),
            'currentPage' => $runs->currentPage(),
            'lastPage' => $runs->lastPage(),
        ]);
    }

    public function reopen(Request $request, string $run, InsightOrchestrator $orchestrator, DashboardRunRecorder $recorder): JsonResponse
    {
        $record = $this->ownedRun($request, $run);

        return $this->open($request, $record, $record->prompt, $orchestrator, $recorder);
    }

    public function feedback(Request $request, string $run): JsonResponse
    {
        $record = $this->ownedRun($request, $run);
        $validated = $request->validate([
            'positive' => ['required', 'boolean'],
            'reason' => ['nullable', 'required_if:positive,false,0', 'in:misunderstood,wrong_data,wrong_visualization,missing_information,other'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);
        $positive = (bool) $validated['positive'];
        $feedback = DashboardRunFeedback::query()->updateOrCreate(
            [
                'dashboard_run_id' => $record->id,
                'user_id' => $this->user($request)->id,
            ],
            [
                'positive' => $positive,
                'reason' => $positive ? null : $validated['reason'],
                'comment' => isset($validated['comment']) ? InsightRedactor::text($validated['comment'], 500) : null,
            ],
        );

        return ApiResponse::success('Success', [
            'positive' => $feedback->positive,
            'reason' => $feedback->reason,
            'comment' => $feedback->comment,
        ]);
    }

    public function saved(Request $request): JsonResponse
    {
        $dashboards = SavedDashboard::query()
            ->where('user_id', $this->user($request)->id)
            ->latest('updated_at')
            ->get();

        return ApiResponse::success('Success', $dashboards->map(fn (SavedDashboard $dashboard): array => $this->savedSummary($dashboard))->all());
    }

    public function storeSaved(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'runId' => ['required', 'uuid'],
            'title' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $record = $this->ownedRun($request, $validated['runId']);
        if ($record->status !== 'completed' || ! is_array($record->structured_query) || ! in_array($record->definition_kind, ['plan', 'query'], true)) {
            return ApiResponse::error('Only a completed dashboard can be saved.');
        }

        $dashboard = SavedDashboard::query()->create([
            'user_id' => $this->user($request)->id,
            'dashboard_run_id' => $record->id,
            'title' => $this->title($validated['title']),
            'description' => $this->description($validated['description'] ?? null),
            'definition_kind' => $record->definition_kind,
            'definition' => $record->structured_query,
        ]);

        return ApiResponse::created('Success', $this->savedSummary($dashboard));
    }

    public function updateSaved(Request $request, int $saved): JsonResponse
    {
        $dashboard = $this->ownedSaved($request, $saved);
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:80'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);
        if (array_key_exists('title', $validated)) {
            $dashboard->title = $this->title($validated['title']);
        }
        if (array_key_exists('description', $validated)) {
            $dashboard->description = $this->description($validated['description']);
        }
        $dashboard->save();

        return ApiResponse::updated('Success', $this->savedSummary($dashboard));
    }

    public function destroySaved(Request $request, int $saved): JsonResponse
    {
        $this->ownedSaved($request, $saved)->delete();

        return ApiResponse::deleted('Saved dashboard removed.');
    }

    public function openSaved(Request $request, int $saved, InsightOrchestrator $orchestrator, DashboardRunRecorder $recorder): JsonResponse
    {
        $dashboard = $this->ownedSaved($request, $saved);
        $record = new DashboardRun([
            'id' => $dashboard->dashboard_run_id,
            'session_id' => (string) Str::uuid(),
            'definition_kind' => $dashboard->definition_kind,
            'structured_query' => $dashboard->definition,
            'status' => 'completed',
        ]);

        return $this->open($request, $record, $dashboard->title, $orchestrator, $recorder);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $userId = $this->user($request)->id;
        $saved = SavedDashboard::query()->where('user_id', $userId)->latest('updated_at')->limit(6)->get();
        $seen = [];
        $items = [];
        foreach ($saved as $dashboard) {
            $seen[$this->hash($dashboard->definition)] = true;
            $items[] = [
                'kind' => 'saved',
                'id' => $dashboard->id,
                'title' => $dashboard->title,
                'description' => $dashboard->description,
            ];
        }

        $runs = DashboardRun::query()
            ->where('user_id', $userId)
            ->where('status', 'completed')
            ->whereIn('origin', ['ask', 'follow_up'])
            ->whereNotNull('structured_query')
            ->latest()
            ->limit(20)
            ->get();
        foreach ($runs as $run) {
            if (count($items) >= 6) {
                break;
            }
            $hash = $this->hash($run->structured_query);
            if (isset($seen[$hash])) {
                continue;
            }
            $seen[$hash] = true;
            $items[] = [
                'kind' => 'run',
                'id' => $run->id,
                'title' => mb_substr($run->prompt, 0, 80),
                'description' => null,
            ];
        }

        return ApiResponse::success('Success', $items);
    }

    private function open(Request $request, DashboardRun $record, string $prompt, InsightOrchestrator $orchestrator, DashboardRunRecorder $recorder): JsonResponse
    {
        $user = $this->user($request);
        if (! is_array($record->structured_query) || ! in_array($record->definition_kind, ['plan', 'query'], true)) {
            return ApiResponse::error('This dashboard cannot be opened again.');
        }

        $started = hrtime(true);
        $sessionId = is_string($record->session_id) && Str::isUuid($record->session_id) ? $record->session_id : null;
        $parentId = is_string($record->id) && Str::isUuid($record->id) ? $record->id : null;
        try {
            $result = $record->definition_kind === 'plan'
                ? $orchestrator->reopenPlan($user, $record->structured_query)
                : $orchestrator->query($user, $record->structured_query);
        } catch (InsightException $exception) {
            $recorder->recordException($user, $prompt, 'reopen', $sessionId, $parentId, $exception, $started);

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'code' => $exception->errorCode,
                'errors' => $exception->errors,
            ], $exception->httpStatus);
        }

        $result['run'] = $recorder->record($user, $prompt, 'reopen', $sessionId, $parentId, $result);

        return ApiResponse::success('Success', $result);
    }

    private function ownedRun(Request $request, string $id): DashboardRun
    {
        return DashboardRun::query()
            ->where('user_id', $this->user($request)->id)
            ->whereKey($id)
            ->firstOrFail();
    }

    private function ownedSaved(Request $request, int $id): SavedDashboard
    {
        return SavedDashboard::query()
            ->where('user_id', $this->user($request)->id)
            ->whereKey($id)
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function savedSummary(SavedDashboard $dashboard): array
    {
        return [
            'id' => $dashboard->id,
            'runId' => $dashboard->dashboard_run_id,
            'title' => $dashboard->title,
            'description' => $dashboard->description,
            'createdAt' => $dashboard->created_at?->toIso8601String(),
            'updatedAt' => $dashboard->updated_at?->toIso8601String(),
        ];
    }

    private function title(string $title): string
    {
        $title = trim(preg_replace('/\s+/', ' ', strip_tags($title)) ?? '');
        if ($title === '') {
            abort(422, 'A title is required.');
        }

        return mb_substr($title, 0, 80);
    }

    private function description(?string $description): ?string
    {
        if ($description === null) {
            return null;
        }
        $description = trim(strip_tags($description));

        return $description === '' ? null : mb_substr($description, 0, 500);
    }

    private function hash(mixed $definition): string
    {
        $encoded = json_encode($definition);

        return hash('sha256', is_string($encoded) ? $encoded : '');
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }
}
