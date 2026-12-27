<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Src\Booking\Domain\Enum\BookingStatus;
use Src\Telegram\Application\HandleTelegramUpdateAction;
use Tests\TestCase;

class TelegramCallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_callback_confirms_booking(): void
    {
        $this->seed(DatabaseSeeder::class);
        $service = Service::query()->where('name', 'Консультация')->first();
        $date = now('Europe/Moscow')->next('Wednesday')->format('Y-m-d');
        $slot = $this->getJson('/api/v1/masters/anna/slots?service_id='.$service->id.'&date='.$date)->json('slots.0.starts_at');

        $this->postJson('/api/v1/auth/otp/send', ['phone' => '+79997778899', 'purpose' => 'booking'])->assertOk();
        $uuid = $this->postJson('/api/v1/masters/anna/bookings', [
            'service_id' => $service->id,
            'starts_at' => $slot,
            'first_name' => 'Павел',
            'last_name' => 'Ботов',
            'phone' => '+79997778899',
            'code' => '0000',
        ])->json('booking.uuid');

        $master = User::query()->where('phone', '+79991111111')->first();
        $master->update(['telegram_id' => 111]);

        app(HandleTelegramUpdateAction::class)->execute([
            'callback_query' => [
                'id' => 'cb1',
                'data' => 'confirm:'.$uuid,
                'from' => ['id' => 111],
            ],
        ]);

        $this->assertSame(BookingStatus::Confirmed, Booking::query()->where('uuid', $uuid)->first()->status);
    }
}
