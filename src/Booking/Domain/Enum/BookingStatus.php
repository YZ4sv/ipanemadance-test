<?php

namespace Src\Booking\Domain\Enum;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function isActive(): bool
    {
        return $this !== self::Cancelled;
    }
}
