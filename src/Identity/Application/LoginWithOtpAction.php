<?php

namespace Src\Identity\Application;

use App\Models\User;
use Src\Identity\Domain\Enum\UserRole;
use Src\Identity\Domain\Exception\OtpException;
use Src\Shared\Domain\ValueObject\PhoneNumber;
use Src\Telemetry\Application\AuditLogger;

final class LoginWithOtpAction
{
    public function __construct(
        private VerifyOtpAction $verifyOtp,
        private AuditLogger $audit,
    ) {}

    public function execute(string $phone, string $code, ?UserRole $expectedRole = null, string $purpose = 'login'): User
    {
        $normalized = PhoneNumber::fromString($phone)->value;
        $this->verifyOtp->execute($normalized, $code, $purpose);

        $user = User::query()->where('phone', $normalized)->first();
        if (! $user && in_array($purpose, ['login', 'client_login'], true)) {
            $user = User::query()->create([
                'uuid' => (string) \Illuminate\Support\Str::uuid(),
                'role' => UserRole::Client,
                'first_name' => 'Клиент',
                'last_name' => '',
                'phone' => $normalized,
            ]);
        }
        if (! $user) {
            throw new OtpException('Пользователь с этим номером не найден.', 'user_missing', 404);
        }

        if ($expectedRole && $user->role !== $expectedRole) {
            throw new OtpException('Недостаточно прав для входа.', 'forbidden_role', 403);
        }

        $this->audit->log('auth.login', $user, User::class, $user->id, ['phone' => $normalized]);

        return $user;
    }
}
