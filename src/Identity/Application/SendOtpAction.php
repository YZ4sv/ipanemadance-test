<?php

namespace Src\Identity\Application;

use App\Models\OtpCode;
use App\Models\SmsProviderLog;
use Illuminate\Support\Facades\Hash;
use Src\Identity\Domain\Contract\SmsProviderInterface;
use Src\Identity\Domain\Exception\SmsRateLimitException;
use Src\Identity\Domain\Service\SmsRateLimiter;
use Src\Shared\Domain\Clock\ClockInterface;
use Src\Shared\Domain\ValueObject\PhoneNumber;
use Src\Telemetry\Application\AuditLogger;
use Src\Telemetry\Domain\Service\SensitiveDataMasker;
use Throwable;

final class SendOtpAction
{
    public function __construct(
        private SmsRateLimiter $rateLimiter,
        private SmsProviderInterface $smsProvider,
        private ClockInterface $clock,
        private SensitiveDataMasker $masker,
        private AuditLogger $audit,
    ) {}

    /**
     * @return array{expires_in: int, retry_after: int}
     */
    public function execute(string $phone, string $purpose, string $ip, ?string $userAgent): array
    {
        $normalized = PhoneNumber::fromString($phone)->value;
        $started = microtime(true);

        try {
            $this->rateLimiter->assertCanSend($normalized, $ip);
        } catch (SmsRateLimitException $e) {
            SmsProviderLog::query()->create([
                'phone' => $normalized,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
                'provider' => $this->smsProvider->name(),
                'request_payload' => $this->masker->mask(['phone' => $normalized, 'purpose' => $purpose]),
                'response_payload' => null,
                'http_status' => 429,
                'status' => 'rate_limited',
                'error_message' => $e->getMessage(),
                'duration_ms' => (int) ((microtime(true) - $started) * 1000),
                'created_at' => $this->clock->now(),
            ]);

            throw $e;
        }

        OtpCode::query()
            ->where('phone', $normalized)
            ->whereNull('verified_at')
            ->whereNull('invalidated_at')
            ->update(['invalidated_at' => $this->clock->now()]);

        $code = config('booking.otp.use_test_code')
            ? (string) config('booking.otp.test_code')
            : (string) random_int(1000, 9999);

        $ttl = (int) config('booking.otp.ttl_minutes', 10);

        OtpCode::query()->create([
            'phone' => $normalized,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'attempts_count' => 0,
            'max_attempts' => (int) config('booking.otp.max_attempts', 5),
            'expires_at' => $this->clock->now()->modify('+'.$ttl.' minutes'),
            'ip_address' => $ip,
        ]);

        $message = 'Код подтверждения: '.$code;

        try {
            $result = $this->smsProvider->send($normalized, $message);
            SmsProviderLog::query()->create([
                'phone' => $normalized,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
                'provider' => $this->smsProvider->name(),
                'request_payload' => $this->masker->mask(['phone' => $normalized, 'message' => $message]),
                'response_payload' => $this->masker->mask($result['payload']),
                'http_status' => $result['http_status'],
                'status' => 'sent',
                'error_message' => null,
                'duration_ms' => (int) ((microtime(true) - $started) * 1000),
                'created_at' => $this->clock->now(),
            ]);
        } catch (Throwable $e) {
            SmsProviderLog::query()->create([
                'phone' => $normalized,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
                'provider' => $this->smsProvider->name(),
                'request_payload' => $this->masker->mask(['phone' => $normalized, 'message' => $message]),
                'response_payload' => null,
                'http_status' => null,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'duration_ms' => (int) ((microtime(true) - $started) * 1000),
                'created_at' => $this->clock->now(),
            ]);

            throw $e;
        }

        $this->audit->log('otp.sent', metadata: ['phone' => $normalized, 'purpose' => $purpose], ip: $ip);

        return [
            'expires_in' => $ttl * 60,
            'retry_after' => 0,
        ];
    }
}
