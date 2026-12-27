<?php

namespace Src\Webhook\Application;

use App\Models\Booking;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use Src\Webhook\Infrastructure\Jobs\DispatchWebhookJob;

final class QueueBookingWebhookAction
{
    public function execute(Booking $booking, string $event): void
    {
        $endpoint = WebhookEndpoint::query()
            ->where('master_id', $booking->master_id)
            ->where('is_active', true)
            ->first();

        if (! $endpoint) {
            return;
        }

        $booking->loadMissing(['service', 'master.masterProfile', 'client']);

        $payload = [
            'event' => $event,
            'booking' => [
                'uuid' => $booking->uuid,
                'status' => $booking->status->value,
                'starts_at' => $booking->starts_at?->toIso8601String(),
                'ends_at' => $booking->ends_at?->toIso8601String(),
                'service' => $booking->service?->name,
                'master_slug' => $booking->master?->masterProfile?->slug,
                'client' => [
                    'first_name' => $booking->client_first_name,
                    'last_name' => $booking->client_last_name,
                    'phone' => $booking->client_phone,
                ],
            ],
        ];

        $delivery = WebhookDelivery::query()->create([
            'webhook_endpoint_id' => $endpoint->id,
            'booking_id' => $booking->id,
            'event' => $event,
            'payload' => $payload,
            'status' => 'pending',
        ]);

        DispatchWebhookJob::dispatch($delivery->id);
    }
}
