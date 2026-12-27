<?php

namespace Src\Booking\Application;

use App\Models\Booking;
use App\Models\User;
use Src\Booking\Domain\Enum\BookingStatus;
use Src\Booking\Domain\Exception\BookingException;
use Src\Identity\Domain\Enum\UserRole;
use Src\Telemetry\Application\AuditLogger;
use Src\Webhook\Application\QueueBookingWebhookAction;

final class ConfirmBookingAction
{
    public function __construct(
        private QueueBookingWebhookAction $webhook,
        private AuditLogger $audit,
    ) {}

    public function execute(Booking $booking, ?User $actor = null): Booking
    {
        if ($booking->status === BookingStatus::Cancelled) {
            throw new BookingException('Нельзя подтвердить отменённую запись.');
        }

        if ($actor) {
            $allowed = $actor->role === UserRole::Admin
                || ($actor->role === UserRole::Master && $actor->id === $booking->master_id)
                || ($actor->role === UserRole::Client && $actor->id === $booking->client_id);
            if (! $allowed) {
                throw new BookingException('Недостаточно прав.', 403);
            }
        }

        $booking->update([
            'status' => BookingStatus::Confirmed,
            'confirmed_at' => now(),
        ]);

        $this->audit->log('booking.confirmed', $actor, Booking::class, $booking->uuid);
        $this->webhook->execute($booking->fresh(), 'booking.confirmed');

        return $booking->fresh(['service', 'master.masterProfile', 'client']);
    }
}
