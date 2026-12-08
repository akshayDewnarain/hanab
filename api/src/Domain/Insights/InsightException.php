<?php

namespace Domain\Insights;

use RuntimeException;

final class InsightException extends RuntimeException
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly array $errors = [],
        public readonly int $httpStatus = 422,
    ) {
        parent::__construct($message);
    }
}
