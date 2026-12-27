<?php

namespace App\Providers;

use App\Listeners\SendTelegramBookingNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Src\Booking\Domain\Event\BookingCreated;
use Src\Identity\Domain\Contract\SmsProviderInterface;
use Src\Identity\Infrastructure\Sms\HttpSmsProvider;
use Src\Identity\Infrastructure\Sms\MockSmsProvider;
use Src\Shared\Domain\Clock\ClockInterface;
use Src\Shared\Infrastructure\Clock\SystemClock;

class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ClockInterface::class, SystemClock::class);

        $this->app->bind(SmsProviderInterface::class, function () {
            return config('booking.sms.provider') === 'http'
                ? $this->app->make(HttpSmsProvider::class)
                : $this->app->make(MockSmsProvider::class);
        });
    }

    public function boot(): void
    {
        Event::listen(BookingCreated::class, SendTelegramBookingNotification::class);
    }
}
