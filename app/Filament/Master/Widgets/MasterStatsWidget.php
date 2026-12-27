<?php

namespace App\Filament\Master\Widgets;

use App\Models\Booking;
use App\Models\Service;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Src\Booking\Domain\Enum\BookingStatus;

class MasterStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $masterId = auth()->id();

        $pending = Booking::query()
            ->where('master_id', $masterId)
            ->where('status', BookingStatus::Pending)
            ->count();

        $confirmed = Booking::query()
            ->where('master_id', $masterId)
            ->where('status', BookingStatus::Confirmed)
            ->count();

        $cancelled = Booking::query()
            ->where('master_id', $masterId)
            ->where('status', BookingStatus::Cancelled)
            ->count();

        $activeServices = Service::query()
            ->where('master_id', $masterId)
            ->where('is_active', true)
            ->count();

        return [
            Stat::make('Ожидают подтверждения', $pending)
                ->description('Новые заявки от клиентов')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($pending > 0 ? 'warning' : 'gray'),
            Stat::make('Подтверждённые записи', $confirmed)
                ->description('Активные визиты')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('success'),
            Stat::make('Отменённые', $cancelled)
                ->description('За всё время')
                ->descriptionIcon(Heroicon::OutlinedXCircle)
                ->color('danger'),
            Stat::make('Активные услуги', $activeServices)
                ->description('Доступны для записи')
                ->descriptionIcon(Heroicon::OutlinedSparkles)
                ->color('primary'),
        ];
    }
}
