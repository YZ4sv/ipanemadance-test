<?php

namespace Src\Telemetry\Domain\Service;

final class SensitiveDataMasker
{
    private const REDACT_KEYS = [
        'code', 'otp', 'otp_code', 'password', 'password_confirmation', 'token',
        'access_token', 'refresh_token', 'secret', 'webhook_secret', 'init_data',
        'initdata', 'hash', 'api_key',
    ];

    private const PHONE_KEYS = ['phone', 'phone_number', 'mobile', 'contact', 'client_phone'];

    private const EMAIL_KEYS = ['email'];

    private const REDACT_HEADERS = [
        'authorization', 'cookie', 'set-cookie', 'x-api-key',
        'x-telegram-bot-api-secret-token', 'x-webhook-signature',
    ];

    public function mask(mixed $value, ?string $key = null): mixed
    {
        if (is_array($value)) {
            $masked = [];
            foreach ($value as $childKey => $childValue) {
                $masked[$childKey] = $this->mask($childValue, is_string($childKey) ? $childKey : $key);
            }

            return $masked;
        }

        if (! is_string($value) && ! is_numeric($value)) {
            return $value;
        }

        $string = (string) $value;
        $normalizedKey = $key !== null ? strtolower($key) : null;

        if ($normalizedKey !== null && in_array($normalizedKey, self::REDACT_HEADERS, true)) {
            return '[REDACTED]';
        }

        if ($normalizedKey !== null && in_array($normalizedKey, self::REDACT_KEYS, true)) {
            return '[REDACTED]';
        }

        if ($normalizedKey !== null && in_array($normalizedKey, self::PHONE_KEYS, true)) {
            return $this->maskPhone($string);
        }

        if ($normalizedKey !== null && in_array($normalizedKey, self::EMAIL_KEYS, true)) {
            return $this->maskEmail($string);
        }

        return $this->maskInline($string);
    }

    public function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) < 6) {
            return '***';
        }

        $prefix = substr($digits, 0, 4);
        $suffix = substr($digits, -4);

        return '+'.$prefix.'***'.$suffix;
    }

    public function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '[REDACTED]';
        }

        [$local, $domain] = explode('@', $email, 2);
        $first = $local !== '' ? $local[0] : 'u';

        return $first.'***@'.$domain;
    }

    private function maskInline(string $value): string
    {
        $value = preg_replace_callback(
            '/(\+?7|8)?[\s\-]?\(?\d{3}\)?[\s\-]?\d{3}[\s\-]?\d{2}[\s\-]?\d{2}/',
            fn (array $m) => $this->maskPhone($m[0]),
            $value,
        ) ?? $value;

        $value = preg_replace_callback(
            '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
            fn (array $m) => $this->maskEmail($m[0]),
            $value,
        ) ?? $value;

        return $value;
    }
}
