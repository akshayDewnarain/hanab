<?php

namespace Domain\Insights\Intelligence;

use Domain\Insights\Observability\ModelTraceBuffer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Chat Completions client. The body carries the instruction, the registry, and the question.
 * A configured model name sends the OpenAI shape: model, messages, and JSON response format.
 */
final class HttpLanguageModel implements LanguageModel
{
    public function __construct(
        private string $url,
        private string $key,
        private int $timeout,
        private string $model = '',
    ) {}

    public function complete(array $request): ?string
    {
        $payload = [
            'messages' => [
                ['role' => 'system', 'content' => $request['instruction']],
                ['role' => 'user', 'content' => json_encode([
                    'registry' => $request['registry'],
                    'catalog' => $request['catalog'] ?? null,
                    'question' => $request['question'],
                    'plan' => $request['plan'] ?? null,
                    'errors' => $request['errors'],
                    'previous' => $request['previous'],
                ], JSON_UNESCAPED_UNICODE)],
            ],
        ];
        if ($this->model !== '') {
            $payload['model'] = $this->model;
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $started = hrtime(true);
        try {
            $pending = Http::timeout(max(1, $this->timeout))
                ->acceptJson()
                ->asJson();
            if ($this->key !== '') {
                $pending = $pending->withToken($this->key);
            }

            $response = $pending->post($this->url, $payload);
        } catch (ConnectionException) {
            $this->remember($started, $request, null, null, null);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('insights.model.provider', [
                'http_status' => $response->status(),
            ]);
            $this->remember($started, $request, null, null, $response->status());

            throw new ModelProviderException($response->status());
        }

        $content = $response->json('choices.0.message.content');
        if ($content === null) {
            $content = $response->json('content');
        }
        $text = $this->text($content);
        $this->remember($started, $request, $text, $this->usage($response->json('usage')), null);

        return $text;
    }

    /**
     * @param  array<string, mixed>  $request
     * @param  array<string, int>|null  $usage
     */
    private function remember(int $started, array $request, ?string $response, ?array $usage, ?int $httpStatus): void
    {
        if (! app()->bound(ModelTraceBuffer::class)) {
            return;
        }

        app(ModelTraceBuffer::class)->record(
            $this->model !== '' ? $this->model : null,
            (int) ((hrtime(true) - $started) / 1_000_000),
            $usage,
            $httpStatus,
            [
                'question' => $request['question'] ?? null,
                'plan' => $request['plan'] ?? null,
                'errors' => $request['errors'] ?? [],
                'previous' => $request['previous'] ?? null,
            ],
            $response,
        );
    }

    /**
     * @return array<string, int>|null
     */
    private function usage(mixed $usage): ?array
    {
        if (! is_array($usage)) {
            return null;
        }

        $counts = [];
        foreach (['prompt_tokens', 'completion_tokens', 'total_tokens'] as $key) {
            if (is_numeric($usage[$key] ?? null)) {
                $counts[$key] = (int) $usage[$key];
            }
        }

        return $counts === [] ? null : $counts;
    }

    private function text(mixed $content): ?string
    {
        if (is_string($content)) {
            return $content;
        }
        if (! is_array($content)) {
            return null;
        }

        $parts = [];
        foreach ($content as $part) {
            if (is_string($part)) {
                $parts[] = $part;
            } elseif (is_array($part) && is_string($part['text'] ?? null)) {
                $parts[] = $part['text'];
            }
        }
        $text = implode('', $parts);

        return $text === '' ? null : $text;
    }
}
