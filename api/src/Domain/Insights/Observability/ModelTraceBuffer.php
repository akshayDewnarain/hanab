<?php

namespace Domain\Insights\Observability;

/**
 * Holds the model exchanges for the current request.
 * The buffer is memory only. Persistence is a separate, optional step.
 */
final class ModelTraceBuffer
{
    /** @var list<array<string, mixed>> */
    private array $exchanges = [];

    /**
     * @param  array<string, int>|null  $usage
     * @param  array<string, mixed>  $request
     */
    public function record(?string $model, int $durationMs, ?array $usage, ?int $httpStatus, array $request, ?string $response): void
    {
        $this->exchanges[] = [
            'model' => $model,
            'durationMs' => max(0, $durationMs),
            'usage' => $usage,
            'httpStatus' => $httpStatus,
            'request' => $request,
            'response' => $response,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function flush(): array
    {
        $exchanges = $this->exchanges;
        $this->exchanges = [];

        return $exchanges;
    }
}
