<?php

namespace Src\Identity\Domain\Service;

use App\Models\SmsProviderLog;
use DateTimeImmutable;
use Src\Identity\Domain\Exception\SmsRateLimitException;
use Src\Shared\Domain\Clock\ClockInterface;

final class SmsRateLimiter
{
    public function __construct(private ClockInterface $clock) {}

    public function assertCanSend(string $phone, string $ip): void
    {
        $now = $this->clock->now();
        $this->assertPhoneLimit($phone, $now);
        $this->assertIpLimit($ip, $now);
    }

    private function assertPhoneLimit(string $phone, DateTimeImmutable $now): void
    {
        $resetHours = (int) config('booking.sms.phone_reset_hours', 24);
        $windowStart = $now->modify('-'.$resetHours.' hours');

        $sends = SmsProviderLog::query()
            ->where('phone', $phone)
            ->where('status', 'sent')
            ->where('created_at', '>=', $windowStart)
            ->orderBy('created_at')
            ->get(['created_at']);

        if ($sends->isEmpty()) {
            return;
        }

        $count = $sends->count();
        $cooldowns = config('booking.sms.phone_cooldowns');
        $index = min($count, count($cooldowns) - 1);
        $cooldown = (int) $cooldowns[$index];
        $lastSent = $sends->last()->created_at->toDateTimeImmutable();
        $elapsed = $now->getTimestamp() - $lastSent->getTimestamp();

        if ($elapsed < $cooldown) {
            $retryAfter = $cooldown - $elapsed;
            throw new SmsRateLimitException(
                'Повторная отправка SMS для этого номера будет доступна позже.',
                $retryAfter,
                'phone_cooldown',
            );
        }
    }

    private function assertIpLimit(string $ip, DateTimeImmutable $now): void
    {
        $limit = (int) config('booking.sms.ip_limit', 5);
        $window = (int) config('booking.sms.ip_window_minutes', 60);
        $windowStart = $now->modify('-'.$window.' minutes');

        $count = SmsProviderLog::query()
            ->where('ip_address', $ip)
            ->where('status', 'sent')
            ->where('created_at', '>=', $windowStart)
            ->count();

        if ($count >= $limit) {
            $oldest = SmsProviderLog::query()
                ->where('ip_address', $ip)
                ->where('status', 'sent')
                ->where('created_at', '>=', $windowStart)
                ->orderBy('created_at')
                ->first();

            $retryAfter = $window * 60;
            if ($oldest) {
                $retryAfter = max(1, ($oldest->created_at->getTimestamp() + $window * 60) - $now->getTimestamp());
            }

            throw new SmsRateLimitException(
                'Превышен лимит SMS с этого IP-адреса.',
                $retryAfter,
                'ip_limit',
            );
        }
    }
}
