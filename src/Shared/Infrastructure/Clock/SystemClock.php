<?php

namespace Src\Shared\Infrastructure\Clock;

use DateTimeImmutable;
use Src\Shared\Domain\Clock\ClockInterface;

final class SystemClock implements ClockInterface
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now');
    }
}
