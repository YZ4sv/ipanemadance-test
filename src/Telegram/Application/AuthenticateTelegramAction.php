<?php

namespace Src\Telegram\Application;

use App\Models\User;
use Illuminate\Support\Str;
use Src\Identity\Domain\Enum\UserRole;
use Src\Telegram\Domain\Service\TelegramInitDataValidator;

final class AuthenticateTelegramAction
{
    public function __construct(private TelegramInitDataValidator $validator) {}

    /**
     * @return array{user: User, start_param: string|null}
     */
    public function execute(string $initData): array
    {
        $parsed = $this->validator->validate($initData);
        $tgUser = $parsed['user'] ?? [];
        $telegramId = $tgUser['id'] ?? null;
        if (! $telegramId) {
            throw new \RuntimeException('Telegram user is missing in initData.');
        }

        $user = User::query()->where('telegram_id', $telegramId)->first();
        if (! $user) {
            $user = User::query()->create([
                'uuid' => (string) Str::uuid(),
                'role' => UserRole::Client,
                'first_name' => $tgUser['first_name'] ?? 'Telegram',
                'last_name' => $tgUser['last_name'] ?? 'User',
                'phone' => '+7000'.str_pad((string) ($telegramId % 10000000), 7, '0', STR_PAD_LEFT),
                'telegram_id' => $telegramId,
                'telegram_username' => $tgUser['username'] ?? null,
            ]);
        } else {
            $user->update([
                'telegram_username' => $tgUser['username'] ?? $user->telegram_username,
            ]);
        }

        return [
            'user' => $user->fresh(),
            'start_param' => $parsed['start_param'] ?? null,
        ];
    }
}
