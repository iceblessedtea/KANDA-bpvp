<?php

namespace App\Services\Ai;

use RuntimeException;

class GroqException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly ?int $retryAfterSeconds = null,
    ) {
        parent::__construct($message, $statusCode);
    }

    public function isRateLimited(): bool
    {
        return $this->statusCode === 429;
    }
}
