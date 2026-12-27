<?php

namespace Src\Booking\Domain\Enum;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BookingStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function isActive(): bool
    {
        return $this !== self::Cancelled;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Ожидает',
            self::Confirmed => 'Подтверждена',
            self::Cancelled => 'Отменена',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'success',
            self::Cancelled => 'danger',
        };
    }
}
