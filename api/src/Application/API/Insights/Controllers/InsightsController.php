<?php

namespace Application\API\Insights\Controllers;

use Domain\Auth\Models\User;
use Domain\Insights\InsightException;
use Domain\Insights\Observability\DashboardRunRecorder;
use Domain\Insights\Orchestration\InsightOrchestrator;
use Domain\Support\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class InsightsController
{
    public function ask(Request $request, InsightOrchestrator $orchestrator, DashboardRunRecorder $runs): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:20000'],
            'sessionId' => ['sometimes', 'nullable', 'uuid'],
            'parentRunId' => ['sometimes', 'nullable', 'uuid'],
        ]);
        $started = hrtime(true);

        return $this->respond(
            fn (): array => $orchestrator->ask($this->user($request), $validated['question']),
            fn (array $result): array => $runs->record(
                $this->user($request),
                $validated['question'],
                'ask',
                $validated['sessionId'] ?? null,
                $validated['parentRunId'] ?? null,
                $result,
            ),
            fn (InsightException $exception): array => $runs->recordException(
                $this->user($request),
                $validated['question'],
                'ask',
                $validated['sessionId'] ?? null,
                $validated['parentRunId'] ?? null,
                $exception,
                $started,
            ),
        );
    }

    public function followUp(Request $request, InsightOrchestrator $orchestrator, DashboardRunRecorder $runs): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:20000'],
            'query' => ['required_without:plan', 'array'],
            'plan' => ['required_without:query', 'array'],
            'baseRevision' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'sessionId' => ['sometimes', 'nullable', 'uuid'],
            'parentRunId' => ['sometimes', 'nullable', 'uuid'],
        ]);
        $started = hrtime(true);

        return $this->respond(
            fn (): array => $orchestrator->followUp(
                $this->user($request),
                $validated['question'],
                $validated,
                $validated['baseRevision'] ?? null,
            ),
            fn (array $result): array => $runs->record(
                $this->user($request),
                $validated['question'],
                'follow_up',
                $validated['sessionId'] ?? null,
                $validated['parentRunId'] ?? null,
                $result,
            ),
            fn (InsightException $exception): array => $runs->recordException(
                $this->user($request),
                $validated['question'],
                'follow_up',
                $validated['sessionId'] ?? null,
                $validated['parentRunId'] ?? null,
                $exception,
                $started,
            ),
        );
    }

    public function show(Request $request, InsightOrchestrator $orchestrator): JsonResponse
    {
        return $this->respond(fn (): array => $orchestrator->restore($this->user($request)));
    }

    public function destroy(Request $request, InsightOrchestrator $orchestrator): JsonResponse
    {
        $orchestrator->forget($this->user($request));

        return ApiResponse::deleted('Insight state removed.');
    }

    public function query(Request $request, InsightOrchestrator $orchestrator): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required_without:plan', 'array'],
            'plan' => ['required_without:query', 'array'],
        ]);

        return $this->respond(function () use ($orchestrator, $request, $validated): array {
            if (isset($validated['plan']) && is_array($validated['plan'])) {
                return $orchestrator->executePlan($this->user($request), $validated['plan']);
            }

            return $orchestrator->query($this->user($request), $validated['query']);
        });
    }

    /**
     * @param  callable(): array<string, mixed>  $callback
     * @param  (callable(array<string, mixed>): array{id: string|null, sessionId: string|null})|null  $recorded
     * @param  (callable(InsightException): array{id: string|null, sessionId: string|null})|null  $failed
     */
    private function respond(callable $callback, ?callable $recorded = null, ?callable $failed = null): JsonResponse
    {
        try {
            $result = $callback();
        } catch (InsightException $exception) {
            if ($failed !== null) {
                $this->capture($failed, $exception);
            }

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'code' => $exception->errorCode,
                'errors' => $exception->errors,
            ], $exception->httpStatus);
        }

        if ($recorded !== null) {
            $result['run'] = $this->capture($recorded, $result);
        }

        return ApiResponse::default([
            'success' => $result['status'] === 'ok',
            'message' => $result['status'] === 'ok' ? 'Success' : (string) ($result['code'] ?? 'Error'),
            'data' => $result,
        ]);
    }

    /**
     * @param  callable(mixed): array{id: string|null, sessionId: string|null}  $callback
     * @return array{id: string|null, sessionId: string|null}
     */
    private function capture(callable $callback, mixed $value): array
    {
        try {
            return $callback($value);
        } catch (Throwable $exception) {
            Log::error('insights.run.record', [
                'message' => $exception->getMessage(),
            ]);

            return ['id' => null, 'sessionId' => null];
        }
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
