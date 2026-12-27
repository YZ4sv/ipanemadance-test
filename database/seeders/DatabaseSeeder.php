<?php

namespace Database\Seeders;

use App\Models\MasterProfile;
use App\Models\Service;
use App\Models\User;
use App\Models\WebhookEndpoint;
use App\Models\WorkSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Src\Catalog\Domain\Enum\ServiceFormat;
use Src\Identity\Domain\Enum\UserRole;
use Src\Schedule\Domain\Enum\ScheduleMode;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['phone' => '+79990000000'],
            [
                'uuid' => (string) Str::uuid(),
                'role' => UserRole::Admin,
                'first_name' => 'Системный',
                'last_name' => 'Администратор',
            ],
        );

        $anna = $this->master('+79991111111', 'Анна', 'Иванова', 'anna', 'Студия Анны', ScheduleMode::Weekly);
        Service::query()->updateOrCreate(
            ['master_id' => $anna->id, 'name' => 'Групповое занятие'],
            [
                'uuid' => (string) Str::uuid(),
                'duration_minutes' => 90,
                'format' => ServiceFormat::Group,
                'max_participants' => 8,
                'is_active' => true,
            ],
        );

        $this->master('+79992222222', 'Игорь', 'Смирнов', 'igor', 'Барбершоп Игоря', ScheduleMode::Shift);

        User::query()->updateOrCreate(
            ['phone' => '+79993333333'],
            [
                'uuid' => (string) Str::uuid(),
                'role' => UserRole::Client,
                'first_name' => 'Мария',
                'last_name' => 'Клиентова',
            ],
        );
    }

    private function master(string $phone, string $first, string $last, string $slug, string $business, ScheduleMode $mode): User
    {
        $user = User::query()->updateOrCreate(
            ['phone' => $phone],
            [
                'uuid' => (string) Str::uuid(),
                'role' => UserRole::Master,
                'first_name' => $first,
                'last_name' => $last,
            ],
        );

        MasterProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'slug' => $slug,
                'business_name' => $business,
                'timezone' => 'Europe/Moscow',
                'slot_step_minutes' => 30,
            ],
        );

        Service::query()->updateOrCreate(
            ['master_id' => $user->id, 'name' => 'Консультация'],
            [
                'uuid' => (string) Str::uuid(),
                'duration_minutes' => 60,
                'format' => ServiceFormat::Individual,
                'max_participants' => 1,
                'is_active' => true,
            ],
        );

        $weekly = [];
        for ($day = 1; $day <= 7; $day++) {
            $weekly[] = [
                'day' => $day,
                'is_working' => $day <= 5,
                'start' => '10:00',
                'end' => '19:00',
                'break_start' => '14:00',
                'break_end' => '15:00',
            ];
        }

        WorkSchedule::query()->updateOrCreate(
            ['master_id' => $user->id],
            $mode === ScheduleMode::Shift
                ? [
                    'mode' => ScheduleMode::Shift,
                    'weekly_rules' => $weekly,
                    'work_days' => 2,
                    'off_days' => 2,
                    'cycle_start_date' => now()->startOfMonth()->toDateString(),
                    'shift_start' => '09:00',
                    'shift_end' => '18:00',
                    'shift_break_start' => '13:00',
                    'shift_break_end' => '14:00',
                ]
                : [
                    'mode' => ScheduleMode::Weekly,
                    'weekly_rules' => $weekly,
                ],
        );

        WebhookEndpoint::query()->updateOrCreate(
            ['master_id' => $user->id],
            [
                'url' => rtrim((string) env('WEBHOOK_MOCK_URL', config('app.url')), '/').'/api/v1/webhook-receiver/mock',
                'secret' => 'demo-secret-'.$slug,
                'is_active' => true,
            ],
        );

        return $user;
    }
}
