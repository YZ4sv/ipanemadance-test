<?php

namespace Src\Booking\Domain\Exception;

use RuntimeException;

class BookingException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 422)
    {
        parent::__construct($message);
    }
}
