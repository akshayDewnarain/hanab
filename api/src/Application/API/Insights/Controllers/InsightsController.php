<?php

namespace Application\API\Insights\Controllers;

use Domain\Auth\Models\User;
use Domain\Insights\InsightException;
use Domain\Insights\Orchestration\InsightOrchestrator;
use Domain\Support\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InsightsController
{
    public function ask(Request $request, InsightOrchestrator $orchestrator): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        return $this->respond(function () use ($orchestrator, $request, $validated): array {
            return $orchestrator->ask($this->user($request), $validated['question']);
        });
    }

    public function followUp(Request $request, InsightOrchestrator $orchestrator): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:200'],
            'query' => ['required', 'array'],
            'baseRevision' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);

        return $this->respond(function () use ($orchestrator, $request, $validated): array {
            return $orchestrator->followUp(
                $this->user($request),
                $validated['question'],
                $validated['query'],
                $validated['baseRevision'] ?? null,
            );
        });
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
            'query' => ['required', 'array'],
        ]);

        return $this->respond(function () use ($orchestrator, $request, $validated): array {
            return $orchestrator->query($this->user($request), $validated['query']);
        });
    }

    private function respond(callable $callback): JsonResponse
    {
        try {
            $result = $callback();
        } catch (InsightException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'code' => $exception->errorCode,
                'errors' => $exception->errors,
            ], $exception->httpStatus);
        }

        return ApiResponse::default([
            'success' => $result['status'] === 'ok',
            'message' => $result['status'] === 'ok' ? 'Success' : (string) ($result['code'] ?? 'Error'),
            'data' => $result,
        ]);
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
