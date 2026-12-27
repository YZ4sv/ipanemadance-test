<?php

namespace Src\Identity\Application;

use App\Models\OtpCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Src\Identity\Domain\Exception\OtpException;
use Src\Shared\Domain\Clock\ClockInterface;
use Src\Shared\Domain\ValueObject\PhoneNumber;

final class VerifyOtpAction
{
    public function __construct(private ClockInterface $clock) {}

    public function execute(string $phone, string $code, ?string $purpose = null): OtpCode
    {
        $normalized = PhoneNumber::fromString($phone)->value;

        $result = DB::transaction(function () use ($normalized, $code, $purpose) {
            $query = OtpCode::query()
                ->where('phone', $normalized)
                ->whereNull('verified_at')
                ->orderByDesc('id')
                ->lockForUpdate();

            if ($purpose) {
                $query->where('purpose', $purpose);
            }

            /** @var OtpCode|null $otp */
            $otp = $query->first();

            if (! $otp) {
                return ['error' => new OtpException('Код подтверждения не найден. Запросите новый код.', 'missing')];
            }

            if ($otp->invalidated_at !== null) {
                return ['error' => new OtpException('Код подтверждения больше не действителен. Запросите новый код.', 'invalidated')];
            }

            if ($otp->expires_at->lt($this->clock->now())) {
                $otp->update(['invalidated_at' => $this->clock->now()]);

                return ['error' => new OtpException('Срок действия кода истёк. Запросите новый код.', 'expired')];
            }

            if ($otp->attempts_count >= $otp->max_attempts) {
                $otp->update(['invalidated_at' => $this->clock->now()]);

                return ['error' => new OtpException('Превышено число попыток. Запросите новый код.', 'attempts_exceeded')];
            }

            if (! Hash::check($code, $otp->code_hash)) {
                $attempts = $otp->attempts_count + 1;
                $payload = ['attempts_count' => $attempts];
                if ($attempts >= $otp->max_attempts) {
                    $payload['invalidated_at'] = $this->clock->now();
                }
                $otp->update($payload);

                if ($attempts >= $otp->max_attempts) {
                    return ['error' => new OtpException('Превышено число попыток. Код аннулирован.', 'attempts_exceeded')];
                }

                return ['error' => new OtpException('Неверный код подтверждения.', 'invalid_code')];
            }

            $otp->update(['verified_at' => $this->clock->now()]);

            return ['otp' => $otp->fresh()];
        });

        if (isset($result['error'])) {
            throw $result['error'];
        }

        return $result['otp'];
    }
}
