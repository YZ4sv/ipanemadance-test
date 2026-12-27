<?php

namespace Src\Shared\Domain\ValueObject;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class TimeRange
{
    public function __construct(
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
    ) {
        if ($end <= $start) {
            throw new InvalidArgumentException('Конец интервала должен быть позже начала.');
        }
    }

    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    public function contains(self $other): bool
    {
        return $this->start <= $other->start && $this->end >= $other->end;
    }
}
