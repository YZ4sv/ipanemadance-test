<?php

namespace Src\Booking\Application;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Src\Booking\Domain\Enum\BookingStatus;
use Src\Booking\Domain\Exception\BookingException;
use Src\Booking\Domain\Service\SlotAvailabilityService;
use Src\Identity\Application\EnsureClientAction;
use Src\Identity\Application\VerifyOtpAction;
use Src\Identity\Domain\Enum\UserRole;
use Src\Telemetry\Application\AuditLogger;
use Src\Webhook\Application\QueueBookingWebhookAction;

final class CreateBookingAction
{
    public function __construct(
        private VerifyOtpAction $verifyOtp,
        private EnsureClientAction $ensureClient,
        private SlotAvailabilityService $slots,
        private QueueBookingWebhookAction $webhook,
        private AuditLogger $audit,
    ) {}

    public function execute(
        User $master,
        int $serviceId,
        string $startsAt,
        string $firstName,
        string $lastName,
        string $phone,
        ?string $code = null,
        ?User $authenticated = null,
    ): Booking {
        $service = Service::query()
            ->where('master_id', $master->id)
            ->where('id', $serviceId)
            ->where('is_active', true)
            ->first();

        if (! $service) {
            throw new BookingException('Услуга не найдена.', 404);
        }

        if ($authenticated && $authenticated->role === UserRole::Client) {
            $client = $authenticated;
        } else {
            if (! $code) {
                throw new BookingException('Для записи нужен код подтверждения.');
            }
            $this->verifyOtp->execute($phone, $code, 'booking');
            $client = $this->ensureClient->execute($phone, $firstName, $lastName);
        }

        $start = new DateTimeImmutable($startsAt);
        $date = $start->setTimezone(new \DateTimeZone($master->masterProfile?->timezone ?: 'Europe/Moscow'))->format('Y-m-d');

        $booking = DB::transaction(function () use ($master, $service, $client, $start, $date, $firstName, $lastName) {
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', [
                'master_booking:'.$master->id.':'.$date,
            ]);

            $endsAt = $this->slots->assertSlotAvailable($master, $service, $start);

            $utc = new \DateTimeZone('UTC');
            $startUtc = $start->setTimezone($utc);

            $duplicate = Booking::query()
                ->where('master_id', $master->id)
                ->where('client_id', $client->id)
                ->where('service_id', $service->id)
                ->where('starts_at', $startUtc)
                ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])
                ->exists();

            if ($duplicate) {
                throw new BookingException('Вы уже записаны на это время.');
            }

            return Booking::query()->create([
                'uuid' => (string) Str::uuid(),
                'master_id' => $master->id,
                'client_id' => $client->id,
                'service_id' => $service->id,
                'starts_at' => $startUtc,
                'ends_at' => $endsAt->setTimezone($utc),
                'status' => BookingStatus::Pending,
                'client_first_name' => $firstName,
                'client_last_name' => $lastName,
                'client_phone' => $client->phone,
            ]);
        });

        $this->audit->log('booking.created', $client, Booking::class, $booking->uuid, [
            'master_id' => $master->id,
            'service_id' => $service->id,
            'starts_at' => $booking->starts_at?->toIso8601String(),
            'phone' => $client->phone,
        ]);

        $this->webhook->execute($booking, 'booking.created');
        event(new \Src\Booking\Domain\Event\BookingCreated($booking->id));

        return $booking->fresh(['service', 'master.masterProfile', 'client']);
    }
}
