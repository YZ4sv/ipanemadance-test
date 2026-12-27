<?php

namespace Src\Identity\Domain\Exception;

use RuntimeException;

class SmsRateLimitException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $retryAfter,
        public readonly string $reason,
    ) {
        parent::__construct($message);
    }
}
