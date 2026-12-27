<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Src\Schedule\Domain\Service\ScheduleResolver;
use Tests\TestCase;

class ScheduleResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_and_shift_schedules_resolve_working_days(): void
    {
        $this->seed(DatabaseSeeder::class);
        $resolver = app(ScheduleResolver::class);

        $anna = User::query()->where('phone', '+79991111111')->first();
        $monday = now('Europe/Moscow')->next('Monday')->format('Y-m-d');
        $sunday = now('Europe/Moscow')->next('Sunday')->format('Y-m-d');

        $this->assertTrue($resolver->isWorkingDay($anna, $monday));
        $this->assertFalse($resolver->isWorkingDay($anna, $sunday));

        $igor = User::query()->where('phone', '+79992222222')->first();
        $start = $igor->workSchedule->cycle_start_date->format('Y-m-d');
        $this->assertTrue($resolver->isWorkingDay($igor, $start));
        $off = $igor->workSchedule->cycle_start_date->copy()->addDays(2)->format('Y-m-d');
        $this->assertFalse($resolver->isWorkingDay($igor, $off));
    }
}
