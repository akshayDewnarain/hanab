<?php

namespace Domain\Insights\Observability;

/**
 * Request-scoped outcome of the single plan-repair attempt.
 * Authorization and execution failures never pass through this report.
 */
final class PlanRepairReport
{
    public bool $attempted = false;

    public bool $succeeded = false;

    public ?int $durationMs = null;

    /** @var list<string> */
    public array $errors = [];

    public function reset(): void
    {
        $this->attempted = false;
        $this->succeeded = false;
        $this->durationMs = null;
        $this->errors = [];
    }

    /**
     * @param  list<string>  $errors
     */
    public function finish(bool $attempted, bool $succeeded, array $errors, ?int $durationMs = null): void
    {
        $this->attempted = $attempted;
        $this->succeeded = $succeeded;
        $this->durationMs = $durationMs;
        $clean = [];
        foreach ($errors as $error) {
            if (is_string($error) && $error !== '') {
                $clean[] = mb_substr($error, 0, 80);
            }
        }
        $this->errors = array_slice($clean, 0, 20);
    }
}
