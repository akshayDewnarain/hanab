<?php

namespace Domain\Insights\Intelligence;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Optional chat endpoint. The body is the instruction, the registry, and the question.
 */
final class HttpLanguageModel implements LanguageModel
{
    public function __construct(
        private string $url,
        private string $key,
        private int $timeout,
    ) {}

    public function complete(array $request): ?string
    {
        try {
            $pending = Http::timeout(max(1, $this->timeout))
                ->acceptJson()
                ->asJson();
            if ($this->key !== '') {
                $pending = $pending->withToken($this->key);
            }

            $response = $pending->post($this->url, [
                'messages' => [
                    ['role' => 'system', 'content' => $request['instruction']],
                    ['role' => 'user', 'content' => json_encode([
                        'registry' => $request['registry'],
                        'question' => $request['question'],
                        'errors' => $request['errors'],
                        'previous' => $request['previous'],
                    ], JSON_UNESCAPED_UNICODE)],
                ],
            ]);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $content = $response->json('content') ?? $response->json('choices.0.message.content');

        return is_string($content) ? $content : null;
    }
}
