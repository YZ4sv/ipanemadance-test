<?php

namespace Src\Identity\Application;

use App\Models\MasterProfile;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Support\Str;
use Src\Catalog\Domain\Enum\ServiceFormat;
use Src\Identity\Domain\Enum\UserRole;
use Src\Schedule\Domain\Enum\ScheduleMode;
use Src\Shared\Domain\ValueObject\PhoneNumber;
use Src\Telemetry\Application\AuditLogger;

final class RegisterMasterAction
{
    public function __construct(
        private VerifyOtpAction $verifyOtp,
        private AuditLogger $audit,
    ) {}

    public function execute(
        string $firstName,
        string $lastName,
        string $phone,
        string $code,
        ?string $businessName = null,
    ): User {
        $normalized = PhoneNumber::fromString($phone)->value;
        $this->verifyOtp->execute($normalized, $code, 'master_register');

        $existing = User::query()->where('phone', $normalized)->first();
        if ($existing) {
            if ($existing->role === UserRole::Master) {
                return $existing;
            }

            throw new \RuntimeException('Этот номер уже используется другой ролью.');
        }

        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'role' => UserRole::Master,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => $normalized,
        ]);

        $slugBase = Str::slug(($businessName ?: $firstName.'-'.$lastName) ?: 'master');
        $slug = $slugBase !== '' ? $slugBase : 'master';
        $i = 1;
        while (MasterProfile::query()->where('slug', $slug)->exists()) {
            $slug = $slugBase.'-'.$i;
            $i++;
        }

        MasterProfile::query()->create([
            'user_id' => $user->id,
            'slug' => $slug,
            'business_name' => $businessName,
            'timezone' => 'Europe/Moscow',
            'slot_step_minutes' => 30,
        ]);

        Service::query()->create([
            'uuid' => (string) Str::uuid(),
            'master_id' => $user->id,
            'name' => 'Консультация',
            'duration_minutes' => 60,
            'format' => ServiceFormat::Individual,
            'max_participants' => 1,
            'is_active' => true,
        ]);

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

        WorkSchedule::query()->create([
            'master_id' => $user->id,
            'mode' => ScheduleMode::Weekly,
            'weekly_rules' => $weekly,
        ]);

        $this->audit->log('master.registered', $user, User::class, $user->id, [
            'phone' => $normalized,
            'slug' => $slug,
        ]);

        return $user->fresh(['masterProfile']);
    }
}
