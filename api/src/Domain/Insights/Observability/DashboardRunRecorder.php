<?php

namespace Domain\Insights\Observability;

use Domain\Auth\Models\User;
use Domain\Insights\InsightException;
use Domain\Insights\Models\DashboardAiTrace;
use Domain\Insights\Models\DashboardRun;
use Domain\Insights\Planning\DashboardPlanner;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Persists one dashboard execution. A logging failure is reported and then ignored
 * so a valid dashboard request still returns.
 */
class DashboardRunRecorder
{
    /**
     * @param  array<string, mixed>  $result
     * @return array{id: string|null, sessionId: string|null}
     */
    public function record(User $user, string $prompt, string $origin, ?string $sessionId, ?string $parentRunId, array $result): array
    {
        $sessionId = $this->session($sessionId);

        try {
            return $this->store($user, $prompt, $origin, $sessionId, $parentRunId, $result);
        } catch (Throwable $exception) {
            $this->flush();
            Log::error('insights.run.record', [
                'message' => $exception->getMessage(),
            ]);

            return ['id' => null, 'sessionId' => $sessionId];
        }
    }

    /**
     * @return array{id: string|null, sessionId: string|null}
     */
    public function recordException(User $user, string $prompt, string $origin, ?string $sessionId, ?string $parentRunId, InsightException $exception, int $started): array
    {
        return $this->record($user, $prompt, $origin, $sessionId, $parentRunId, [
            'requestId' => (string) Str::uuid(),
            'status' => 'error',
            'code' => $exception->errorCode,
            'schemaVersion' => 1,
            'context' => [],
            'plan' => null,
            'query' => null,
            'layout' => null,
            'meta' => [
                'durationMs' => (int) ((hrtime(true) - $started) / 1_000_000),
                'interpreter' => 'none',
            ],
            'errorMessage' => InsightRedactor::text($exception->getMessage(), 200),
        ]);
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array{id: string|null, sessionId: string|null}
     */
    private function store(User $user, string $prompt, string $origin, string $sessionId, ?string $parentRunId, array $result): array
    {
        $this->pruneTraces();
        $exchanges = $this->flush();
        $id = is_string($result['requestId'] ?? null) && Str::isUuid($result['requestId'])
            ? $result['requestId']
            : (string) Str::uuid();
        $status = $this->status(is_string($result['status'] ?? null) ? $result['status'] : 'error');
        $interpreter = is_string($result['meta']['interpreter'] ?? null) ? $result['meta']['interpreter'] : 'none';
        $plan = is_array($result['plan'] ?? null) ? $result['plan'] : null;
        $query = is_array($result['query'] ?? null) ? $result['query'] : null;
        $definition = $plan ?? $query;
        $kind = $plan !== null ? 'plan' : ($query !== null ? 'query' : null);
        $duration = is_numeric($result['meta']['durationMs'] ?? null) ? (int) $result['meta']['durationMs'] : 0;
        $code = is_string($result['code'] ?? null) ? $result['code'] : null;
        $model = $this->model($interpreter, $exchanges);
        $completed = now();

        DashboardRun::query()->updateOrCreate(
            ['id' => $id],
            [
                'user_id' => $user->id,
                'session_id' => $sessionId,
                'parent_run_id' => $this->parent($user, $parentRunId, $id),
                'origin' => $origin,
                'prompt' => InsightRedactor::text($prompt),
                'interpreter' => mb_substr($interpreter, 0, 40),
                'interpreter_version' => (string) config('insights.interpreter_version', 'insights-1'),
                'intent' => $this->intent($result),
                'model' => $model,
                'prompt_template_version' => $interpreter === 'model' ? DashboardPlanner::TEMPLATE_VERSION : null,
                'schema_version' => is_numeric($result['schemaVersion'] ?? null) ? (int) $result['schemaVersion'] : 1,
                'definition_kind' => $kind,
                'structured_query' => InsightRedactor::payload($definition),
                'visualization_config' => InsightRedactor::payload(is_array($result['layout'] ?? null) ? $result['layout'] : null),
                'status' => $status,
                'error_code' => $status === 'completed' ? null : $code,
                'error_message' => $status === 'completed' ? null : $this->message($result, $code),
                'repair_attempted' => (bool) ($result['meta']['repairAttempted'] ?? false),
                'repair_succeeded' => (bool) ($result['meta']['repairSucceeded'] ?? false),
                'repair_duration_ms' => is_numeric($result['meta']['repairDurationMs'] ?? null) ? max(0, (int) $result['meta']['repairDurationMs']) : null,
                'validation_errors' => $this->validationErrors($result),
                'duration_ms' => max(0, $duration),
                'started_at' => $completed->copy()->subMilliseconds(max(0, $duration)),
                'completed_at' => $completed,
            ],
        );

        if (config('insights.diagnostics') && $exchanges !== []) {
            $this->trace($id, $model, $exchanges);
        }

        return ['id' => $id, 'sessionId' => $sessionId];
    }

    /**
     * @param  list<array<string, mixed>>  $exchanges
     */
    private function trace(string $runId, ?string $model, array $exchanges): void
    {
        $requests = [];
        $responses = [];
        $usage = ['prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0];
        $sawUsage = false;
        $duration = 0;

        foreach ($exchanges as $exchange) {
            $requests[] = InsightRedactor::payload(is_array($exchange['request'] ?? null) ? $exchange['request'] : []) ?? [];
            $responses[] = [
                'httpStatus' => is_numeric($exchange['httpStatus'] ?? null) ? (int) $exchange['httpStatus'] : null,
                'content' => InsightRedactor::text(is_string($exchange['response'] ?? null) ? $exchange['response'] : '', 8000),
            ];
            $duration += is_numeric($exchange['durationMs'] ?? null) ? (int) $exchange['durationMs'] : 0;
            $counts = is_array($exchange['usage'] ?? null) ? $exchange['usage'] : [];
            foreach (array_keys($usage) as $key) {
                if (is_numeric($counts[$key] ?? null)) {
                    $usage[$key] += (int) $counts[$key];
                    $sawUsage = true;
                }
            }
        }

        DashboardAiTrace::query()->updateOrCreate(
            ['dashboard_run_id' => $runId],
            [
                'model' => $model,
                'request_payload' => $requests,
                'response_payload' => $responses,
                'token_usage' => $sawUsage ? $usage : null,
                'duration_ms' => $duration,
                'expires_at' => now()->addDays((int) config('insights.trace_retention_days', 14)),
            ],
        );
    }

    /**
     * @param  list<array<string, mixed>>  $exchanges
     */
    private function model(string $interpreter, array $exchanges): ?string
    {
        foreach ($exchanges as $exchange) {
            if (is_string($exchange['model'] ?? null) && $exchange['model'] !== '') {
                return mb_substr($exchange['model'], 0, 80);
            }
        }

        if ($interpreter !== 'model') {
            return null;
        }

        $configured = (string) config('insights.model.name', '');

        return $configured !== '' ? mb_substr($configured, 0, 80) : 'http';
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function intent(array $result): ?string
    {
        $components = $result['plan']['components'] ?? $result['layout']['components'] ?? null;
        if (is_array($components)) {
            $types = [];
            foreach ($components as $component) {
                if (is_array($component) && is_string($component['type'] ?? null)) {
                    $types[] = $component['type'];
                }
            }
            if ($types !== []) {
                return mb_substr(implode('+', $types), 0, 120);
            }
        }

        $operation = $result['context']['operation'] ?? null;
        if (is_string($operation) && $operation !== '') {
            return mb_substr($operation, 0, 120);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    /**
     * @param  array<string, mixed>  $result
     * @return list<string>|null
     */
    private function validationErrors(array $result): ?array
    {
        $errors = $result['meta']['validationErrors'] ?? null;
        if (! is_array($errors) || $errors === []) {
            return null;
        }
        $clean = [];
        foreach ($errors as $error) {
            if (is_string($error) && $error !== '') {
                $clean[] = mb_substr($error, 0, 80);
            }
        }

        return $clean === [] ? null : array_slice($clean, 0, 20);
    }

    private function message(array $result, ?string $code): ?string
    {
        $message = $result['errorMessage'] ?? null;
        if (! is_string($message) || $message === '' || $message === $code) {
            return null;
        }

        return InsightRedactor::text($message, 200);
    }

    private function parent(User $user, ?string $parentRunId, string $id): ?string
    {
        if ($parentRunId === null || $parentRunId === $id || ! Str::isUuid($parentRunId)) {
            return null;
        }

        $owned = DashboardRun::query()
            ->whereKey($parentRunId)
            ->where('user_id', $user->id)
            ->exists();

        return $owned ? $parentRunId : null;
    }

    private function session(?string $sessionId): string
    {
        return is_string($sessionId) && Str::isUuid($sessionId) ? $sessionId : (string) Str::uuid();
    }

    private function status(string $status): string
    {
        return match ($status) {
            'ok' => 'completed',
            'invalid' => 'validation_failed',
            'error' => 'execution_failed',
            default => 'unrecognized',
        };
    }

    private function pruneTraces(): void
    {
        try {
            DashboardAiTrace::query()->where('expires_at', '<', now())->delete();
        } catch (Throwable) {
            // Retention can wait for the next successful write.
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function flush(): array
    {
        if (! app()->bound(ModelTraceBuffer::class)) {
            return [];
        }

        return app(ModelTraceBuffer::class)->flush();
    }
}
