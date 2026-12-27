<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Booking;
use App\Models\SmsProviderLog;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Src\Booking\Domain\Enum\BookingStatus;
use Src\Identity\Domain\Enum\UserRole;

class AdminStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $masters = User::query()->where('role', UserRole::Master)->count();
        $clients = User::query()->where('role', UserRole::Client)->count();
        $activeBookings = Booking::query()
            ->whereIn('status', [BookingStatus::Pending, BookingStatus::Confirmed])
            ->count();
        $sms24h = SmsProviderLog::query()
            ->where('created_at', '>=', now()->subDay())
            ->count();

        return [
            Stat::make('Мастера', $masters)
                ->description('Зарегистрированные специалисты')
                ->descriptionIcon(Heroicon::OutlinedBriefcase)
                ->color('primary'),
            Stat::make('Клиенты', $clients)
                ->description('Пользователи с ролью клиента')
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->color('info'),
            Stat::make('Активные записи', $activeBookings)
                ->description('Ожидают и подтверждены')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('success'),
            Stat::make('SMS за 24 часа', $sms24h)
                ->description('Отправленные OTP-коды')
                ->descriptionIcon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                ->color('warning'),
        ];
    }
}
