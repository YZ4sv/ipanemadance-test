<?php

namespace Src\Webhook\Infrastructure\Jobs;

use App\Models\WebhookDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Throwable;

class DispatchWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(public int $deliveryId) {}

    public function handle(): void
    {
        $delivery = WebhookDelivery::query()->with('endpoint')->find($this->deliveryId);
        if (! $delivery || ! $delivery->endpoint) {
            return;
        }

        $body = json_encode($delivery->payload, JSON_UNESCAPED_UNICODE);
        $signature = hash_hmac('sha256', (string) $body, $delivery->endpoint->secret);

        $delivery->increment('attempts');

        try {
            $response = Http::timeout((int) config('booking.webhook.timeout', 10))
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Webhook-Signature' => $signature,
                    'X-Webhook-Event' => $delivery->event,
                ])
                ->withBody((string) $body, 'application/json')
                ->post($delivery->endpoint->url);

            $delivery->update([
                'response_status' => $response->status(),
                'response_body' => mb_substr($response->body(), 0, 4000),
                'status' => $response->successful() ? 'success' : 'failed',
            ]);

            if (! $response->successful()) {
                $this->release(30);
            }
        } catch (Throwable $e) {
            $delivery->update([
                'status' => 'failed',
                'response_body' => $e->getMessage(),
            ]);
        }
    }
}
