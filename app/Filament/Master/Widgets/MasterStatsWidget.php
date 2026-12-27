<?php

namespace App\Filament\Master\Widgets;

use App\Models\Booking;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Src\Booking\Domain\Enum\BookingStatus;

class MasterStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $masterId = auth()->id();

        return [
            Stat::make('Ожидают', Booking::query()->where('master_id', $masterId)->where('status', BookingStatus::Pending)->count()),
            Stat::make('Подтверждены', Booking::query()->where('master_id', $masterId)->where('status', BookingStatus::Confirmed)->count()),
            Stat::make('Отменены', Booking::query()->where('master_id', $masterId)->where('status', BookingStatus::Cancelled)->count()),
        ];
    }
}
