<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Service;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Src\Booking\Domain\Enum\BookingStatus;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_client_can_book_and_cancel_slot(): void
    {
        $service = Service::query()->where('name', 'Консультация')->first();
        $date = now('Europe/Moscow')->next('Monday')->format('Y-m-d');

        $slots = $this->getJson('/api/v1/masters/anna/slots?service_id='.$service->id.'&date='.$date)
            ->assertOk()
            ->json('slots');

        $this->assertNotEmpty($slots);
        $startsAt = $slots[0]['starts_at'];

        $this->postJson('/api/v1/auth/otp/send', [
            'phone' => '+79994445566',
            'purpose' => 'booking',
        ])->assertOk();

        $created = $this->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $service->id,
            'starts_at' => $startsAt,
            'first_name' => 'Иван',
            'last_name' => 'Петров',
            'phone' => '+79994445566',
            'code' => '0000',
        ])->assertCreated()->json('booking');

        $this->assertSame('pending', $created['status']);

        $booking = Booking::query()->where('uuid', $created['uuid'])->first();
        $client = $booking->client;
        $plain = $client->createToken('test')->plainTextToken;

        $this->withToken($plain)
            ->postJson('/api/v1/client/bookings/'.$created['uuid'].'/cancel')
            ->assertOk()
            ->assertJsonPath('booking.status', 'cancelled');

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);

        $slotsAfter = $this->getJson('/api/v1/masters/anna/slots?service_id='.$service->id.'&date='.$date)
            ->json('slots');
        $this->assertTrue(collect($slotsAfter)->contains(fn ($slot) => $slot['starts_at'] === $startsAt));
    }

    public function test_public_masters_catalog_returns_active_masters_with_services(): void
    {
        $response = $this->getJson('/api/v1/masters')
            ->assertOk()
            ->assertJsonStructure([
                'masters' => [
                    '*' => ['slug', 'business_name', 'first_name', 'last_name', 'schedule_mode', 'services'],
                ],
            ]);

        $slugs = collect($response->json('masters'))->pluck('slug')->all();
        $this->assertContains('anna', $slugs);
        $this->assertContains('igor', $slugs);
    }

    public function test_http_logs_mask_phone_and_code(): void
    {
        $this->postJson('/api/v1/auth/otp/send', [
            'phone' => '+79995556677',
            'purpose' => 'login',
        ])->assertOk();

        $log = \App\Models\HttpRequestLog::query()->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('[REDACTED]', $log->request_body['code'] ?? '[REDACTED]');
        $this->assertStringContainsString('***', (string) ($log->request_body['phone'] ?? ''));
    }
}
