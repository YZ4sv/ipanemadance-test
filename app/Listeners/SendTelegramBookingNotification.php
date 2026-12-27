<?php

namespace App\Listeners;

use App\Models\Booking;
use Src\Booking\Domain\Event\BookingCreated;
use Src\Telegram\Application\SendBookingNotificationAction;

class SendTelegramBookingNotification
{
    public function __construct(private SendBookingNotificationAction $action) {}

    public function handle(BookingCreated $event): void
    {
        $booking = Booking::query()->find($event->bookingId);
        if ($booking) {
            $this->action->execute($booking);
        }
    }
}
