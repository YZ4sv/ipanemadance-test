<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Src\Identity\Application\SendOtpAction;
use Src\Identity\Application\VerifyOtpAction;
use Src\Identity\Domain\Exception\OtpException;
use Src\Identity\Domain\Exception\SmsRateLimitException;
use Tests\TestCase;

class OtpAndSmsLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_is_invalidated_after_five_wrong_attempts(): void
    {
        app(SendOtpAction::class)->execute('+79991112233', 'login', '127.0.0.1', 'phpunit');

        $verify = app(VerifyOtpAction::class);
        for ($i = 0; $i < 4; $i++) {
            try {
                $verify->execute('+79991112233', '1111', 'login');
                $this->fail('Expected invalid code');
            } catch (OtpException $e) {
                $this->assertSame('invalid_code', $e->reason);
            }
        }

        try {
            $verify->execute('+79991112233', '1111', 'login');
            $this->fail('Expected fifth invalid code to invalidate OTP');
        } catch (OtpException $e) {
            $this->assertSame('attempts_exceeded', $e->reason);
        }

        $otp = OtpCode::query()->first();
        $this->assertSame(5, $otp->attempts_count);
        $this->assertNotNull($otp->invalidated_at);

        $this->expectException(OtpException::class);
        $verify->execute('+79991112233', '0000', 'login');
    }

    public function test_second_sms_for_same_phone_is_rate_limited(): void
    {
        $send = app(SendOtpAction::class);
        $send->execute('+79991112233', 'login', '10.0.0.1', 'phpunit');

        $this->expectException(SmsRateLimitException::class);
        $send->execute('+79991112233', 'login', '10.0.0.2', 'phpunit');
    }

    public function test_ip_limit_allows_five_sms_per_hour(): void
    {
        $send = app(SendOtpAction::class);
        for ($i = 0; $i < 5; $i++) {
            $send->execute('+7999000000'.$i, 'login', '10.0.0.9', 'phpunit');
        }

        $this->expectException(SmsRateLimitException::class);
        $send->execute('+79990000009', 'login', '10.0.0.9', 'phpunit');
    }
}
