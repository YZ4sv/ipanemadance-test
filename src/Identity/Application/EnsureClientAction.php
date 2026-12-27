<?php

namespace Src\Identity\Application;

use App\Models\User;
use Illuminate\Support\Str;
use Src\Identity\Domain\Enum\UserRole;
use Src\Shared\Domain\ValueObject\PhoneNumber;

final class EnsureClientAction
{
    public function execute(string $phone, string $firstName, string $lastName): User
    {
        $normalized = PhoneNumber::fromString($phone)->value;
        $user = User::query()->where('phone', $normalized)->first();

        if ($user) {
            if ($user->role === UserRole::Client) {
                $user->fill([
                    'first_name' => $firstName ?: $user->first_name,
                    'last_name' => $lastName ?: $user->last_name,
                ])->save();
            }

            return $user;
        }

        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'role' => UserRole::Client,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => $normalized,
        ]);
    }
}
