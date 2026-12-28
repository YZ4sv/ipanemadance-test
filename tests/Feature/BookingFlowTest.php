<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\MasterProfile;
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

    public function test_client_can_create_multiple_non_overlapping_bookings_on_same_day(): void
    {
        $anna = MasterProfile::query()->where('slug', 'anna')->firstOrFail()->user;
        $service = Service::query()
            ->where('master_id', $anna->id)
            ->where('name', 'Консультация')
            ->firstOrFail();
        $date = now('Europe/Moscow')->next('Monday')->format('Y-m-d');

        $this->postJson('/api/v1/auth/otp/send', [
            'phone' => '+79994440011',
            'purpose' => 'booking',
        ])->assertOk();

        // Book 10:00-11:00 (60 min)
        $firstResponse = $this->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $service->id,
            'starts_at' => $date.'T10:00:00+03:00',
            'first_name' => 'Иван',
            'last_name' => 'Петров',
            'phone' => '+79994440011',
            'code' => '0000',
        ])->assertCreated();

        $token = $firstResponse->json('token');
        $this->assertNotEmpty($token);
        $this->assertSame('client', $firstResponse->json('user.role'));

        // After booking 10:00 for 1 hour, 10:00 and 10:30 are unavailable, 11:00+ are available
        $slotsAfterFirst = collect(
            $this->getJson('/api/v1/masters/anna/slots?service_id='.$service->id.'&date='.$date)
                ->assertOk()
                ->json('slots'),
        )->pluck('starts_at')->all();

        $this->assertNotContains($date.'T10:00:00+03:00', $slotsAfterFirst);
        $this->assertNotContains($date.'T10:30:00+03:00', $slotsAfterFirst);
        $this->assertContains($date.'T11:00:00+03:00', $slotsAfterFirst);

        // Attempting to book overlapping 10:00 or 10:30 fails with 422
        $this->withToken($token)->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $service->id,
            'starts_at' => $date.'T10:00:00+03:00',
            'first_name' => 'Иван',
            'last_name' => 'Петров',
            'phone' => '+79994440011',
        ])->assertStatus(422);

        $this->withToken($token)->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $service->id,
            'starts_at' => $date.'T10:30:00+03:00',
            'first_name' => 'Иван',
            'last_name' => 'Петров',
            'phone' => '+79994440011',
        ])->assertStatus(422);

        // Immediately booking non-overlapping 12:00-13:00 on the same day succeeds without another SMS
        $this->withToken($token)->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $service->id,
            'starts_at' => $date.'T12:00:00+03:00',
            'first_name' => 'Иван',
            'last_name' => 'Петров',
            'phone' => '+79994440011',
        ])->assertCreated();

        // With 10:00-11:00 and 12:00-13:00 booked, 11:00 is still available while 11:30, 12:00, 12:30 are unavailable
        $slotsAfterSecond = collect(
            $this->getJson('/api/v1/masters/anna/slots?service_id='.$service->id.'&date='.$date)
                ->assertOk()
                ->json('slots'),
        )->pluck('starts_at')->all();

        $this->assertContains($date.'T11:00:00+03:00', $slotsAfterSecond);
        $this->assertNotContains($date.'T11:30:00+03:00', $slotsAfterSecond);
        $this->assertNotContains($date.'T12:00:00+03:00', $slotsAfterSecond);
        $this->assertNotContains($date.'T12:30:00+03:00', $slotsAfterSecond);
        $this->assertContains($date.'T13:00:00+03:00', $slotsAfterSecond);

        // Booking 11:00-12:00 between the two bookings succeeds
        $this->withToken($token)->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $service->id,
            'starts_at' => $date.'T11:00:00+03:00',
            'first_name' => 'Иван',
            'last_name' => 'Петров',
            'phone' => '+79994440011',
        ])->assertCreated();

        $this->assertSame(3, Booking::query()->where('master_id', $anna->id)->count());
    }

    public function test_same_day_overlap_respects_master_timezone_across_utc_date_boundary(): void
    {
        $profile = MasterProfile::query()->where('slug', 'anna')->firstOrFail();
        $profile->update(['timezone' => 'Asia/Vladivostok']);
        $anna = $profile->user->fresh(['masterProfile', 'workSchedule']);

        $rules = $anna->workSchedule->weekly_rules;
        foreach ($rules as &$rule) {
            $rule['start'] = '09:00';
        }
        unset($rule);
        $anna->workSchedule->update(['weekly_rules' => $rules]);

        $service = Service::query()
            ->where('master_id', $anna->id)
            ->where('name', 'Консультация')
            ->firstOrFail();

        $date = now('Asia/Vladivostok')->next('Monday')->format('Y-m-d');

        $this->postJson('/api/v1/auth/otp/send', [
            'phone' => '+79994440022',
            'purpose' => 'booking',
        ])->assertOk();

        // 09:00+10:00 is 23:00 previous day in UTC
        $res = $this->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $service->id,
            'starts_at' => $date.'T09:00:00+10:00',
            'first_name' => 'Антон',
            'last_name' => 'Восточный',
            'phone' => '+79994440022',
            'code' => '0000',
        ])->assertCreated();

        $token = $res->json('token');

        $slots = collect(
            $this->getJson('/api/v1/masters/anna/slots?service_id='.$service->id.'&date='.$date)
                ->assertOk()
                ->json('slots'),
        )->pluck('starts_at')->all();

        $this->assertNotContains($date.'T09:00:00+10:00', $slots);
        $this->assertNotContains($date.'T09:30:00+10:00', $slots);
        $this->assertContains($date.'T10:00:00+10:00', $slots);

        // Booking 10:00+10:00 on the same day succeeds, 09:30+10:00 is rejected
        $this->withToken($token)->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $service->id,
            'starts_at' => $date.'T09:30:00+10:00',
            'first_name' => 'Антон',
            'last_name' => 'Восточный',
            'phone' => '+79994440022',
        ])->assertStatus(422);

        $this->withToken($token)->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $service->id,
            'starts_at' => $date.'T10:00:00+10:00',
            'first_name' => 'Антон',
            'last_name' => 'Восточный',
            'phone' => '+79994440022',
        ])->assertCreated();
    }

    public function test_group_service_prevents_duplicate_same_slot_but_allows_another_slot_same_day(): void
    {
        $anna = MasterProfile::query()->where('slug', 'anna')->firstOrFail()->user;
        $group = Service::query()
            ->where('master_id', $anna->id)
            ->where('name', 'Групповое занятие')
            ->firstOrFail();
        $date = now('Europe/Moscow')->next('Monday')->format('Y-m-d');

        $this->postJson('/api/v1/auth/otp/send', [
            'phone' => '+79994440033',
            'purpose' => 'booking',
        ])->assertOk();

        $res = $this->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $group->id,
            'starts_at' => $date.'T10:00:00+03:00',
            'first_name' => 'Елена',
            'last_name' => 'Группова',
            'phone' => '+79994440033',
            'code' => '0000',
        ])->assertCreated();

        $token = $res->json('token');

        // Same client cannot double-book the exact same group slot
        $this->withToken($token)->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $group->id,
            'starts_at' => $date.'T10:00:00+03:00',
            'first_name' => 'Елена',
            'last_name' => 'Группова',
            'phone' => '+79994440033',
        ])->assertStatus(422);

        // Same client CAN book a non-overlapping group slot on the same day (11:30 after 90-min 10:00)
        $this->withToken($token)->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $group->id,
            'starts_at' => $date.'T11:30:00+03:00',
            'first_name' => 'Елена',
            'last_name' => 'Группова',
            'phone' => '+79994440033',
        ])->assertCreated();
    }

    public function test_stale_bearer_token_without_otp_returns_401_and_allows_booking_with_otp(): void
    {
        $service = Service::query()->where('name', 'Консультация')->firstOrFail();
        $date = now('Europe/Moscow')->next('Monday')->format('Y-m-d');
        $startsAt = $date.'T10:00:00+03:00';

        // Invalid/revoked token without OTP code returns 401 session_expired
        $this->withToken('999999|stale-invalid-token')
            ->postJson('/api/v1/masters/anna/bookings', [
                'service_id' => $service->id,
                'starts_at' => $startsAt,
                'first_name' => 'Клиент',
                'last_name' => 'Тестовый',
                'phone' => '+79994440044',
                'code' => null,
            ])
            ->assertUnauthorized()
            ->assertJsonPath('reason', 'session_expired');

        // Providing a valid OTP code still succeeds even if a stale token header was sent
        $this->postJson('/api/v1/auth/otp/send', [
            'phone' => '+79994440044',
            'purpose' => 'booking',
        ])->assertOk();

        $this->withToken('999999|stale-invalid-token')
            ->postJson('/api/v1/masters/anna/bookings', [
                'service_id' => $service->id,
                'starts_at' => $startsAt,
                'first_name' => 'Клиент',
                'last_name' => 'Тестовый',
                'phone' => '+79994440044',
                'code' => '0000',
            ])
            ->assertCreated()
            ->assertJsonStructure(['booking', 'token', 'user']);
    }
}
