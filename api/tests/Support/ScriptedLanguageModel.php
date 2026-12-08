<?php

namespace Tests\Support;

use Domain\Insights\Intelligence\LanguageModel;
use Throwable;

final class ScriptedLanguageModel implements LanguageModel
{
    /** @var list<array<string, mixed>> */
    public array $requests = [];

    /**
     * @param  list<string|null|Throwable>  $replies
     */
    public function __construct(private array $replies) {}

    public function complete(array $request): ?string
    {
        $this->requests[] = $request;
        $reply = array_shift($this->replies);
        if ($reply instanceof Throwable) {
            throw $reply;
        }

        return $reply;
    }
}
