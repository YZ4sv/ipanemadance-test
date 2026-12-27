<?php

namespace Src\Telegram\Domain\Service;

final class TelegramInitDataValidator
{
    /**
     * @return array<string, mixed>
     */
    public function validate(string $initData, ?string $botToken = null): array
    {
        $botToken ??= (string) config('booking.telegram.bot_token');
        if ($botToken === '') {
            throw new \RuntimeException('TELEGRAM_BOT_TOKEN is not configured.');
        }

        parse_str($initData, $parsed);
        $hash = $parsed['hash'] ?? null;
        if (! is_string($hash) || $hash === '') {
            throw new \RuntimeException('Telegram initData hash is missing.');
        }

        unset($parsed['hash']);
        ksort($parsed);
        $pairs = [];
        foreach ($parsed as $key => $value) {
            $pairs[] = $key.'='.$value;
        }
        $dataCheckString = implode("\n", $pairs);
        $secretKey = hash_hmac('sha256', $botToken, 'WebAppData', true);
        $calculated = hash_hmac('sha256', $dataCheckString, $secretKey);

        if (! hash_equals($calculated, $hash)) {
            throw new \RuntimeException('Telegram initData signature is invalid.');
        }

        if (isset($parsed['user']) && is_string($parsed['user'])) {
            $parsed['user'] = json_decode($parsed['user'], true);
        }

        return $parsed;
    }
}
