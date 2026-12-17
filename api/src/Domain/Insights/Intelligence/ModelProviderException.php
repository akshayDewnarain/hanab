<?php

namespace Domain\Insights\Intelligence;

use RuntimeException;

/**
 * The chat endpoint responded with an HTTP error. The message stays generic so a provider
 * body, which can echo part of an API key, never reaches the log.
 */
final class ModelProviderException extends RuntimeException
{
    public function __construct(public readonly int $status)
    {
        parent::__construct('The language model provider returned an error.');
    }
}
