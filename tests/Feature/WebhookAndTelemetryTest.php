<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\HttpRequestLog;
use App\Models\MockWebhookReceipt;
use App\Models\Service;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Src\Telemetry\Application\ExportHttpLogsToClickHouseAction;
use Tests\TestCase;

class WebhookAndTelemetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_dispatches_webhook_to_mock_receiver(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true], 200),
        ]);

        $this->seed(DatabaseSeeder::class);
        $service = Service::query()->where('name', 'Консультация')->first();
        $date = now('Europe/Moscow')->next('Tuesday')->format('Y-m-d');
        $slot = $this->getJson('/api/v1/masters/anna/slots?service_id='.$service->id.'&date='.$date)->json('slots.0.starts_at');

        $this->postJson('/api/v1/auth/otp/send', ['phone' => '+79996667788', 'purpose' => 'booking'])->assertOk();
        $this->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $service->id,
            'starts_at' => $slot,
            'first_name' => 'Олег',
            'last_name' => 'Тестов',
            'phone' => '+79996667788',
            'code' => '0000',
        ])->assertCreated();

        $this->assertTrue(Booking::query()->exists());
        $this->assertDatabaseHas('webhook_deliveries', ['event' => 'booking.created']);
    }

    public function test_http_logs_can_be_exported_to_clickhouse(): void
    {
        Http::fake([
            'http://clickhouse:8123/*' => Http::response('Ok', 200),
        ]);

        HttpRequestLog::query()->delete();

        HttpRequestLog::query()->create([
            'request_id' => (string) \Illuminate\Support\Str::uuid(),
            'method' => 'GET',
            'path' => '/api/v1/masters/anna',
            'query_params' => [],
            'request_headers' => [],
            'request_body' => [],
            'status_code' => 200,
            'duration_ms' => 12,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'created_at' => now(),
        ]);

        $count = app(ExportHttpLogsToClickHouseAction::class)->execute();
        $this->assertSame(1, $count);
        $this->assertSame(0, HttpRequestLog::query()->count());
    }
}
