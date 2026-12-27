<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Src\Telemetry\Domain\Service\SensitiveDataMasker;

class SensitiveDataMaskerTest extends TestCase
{
    public function test_it_masks_phones_emails_and_secrets(): void
    {
        $masker = new SensitiveDataMasker;

        $masked = $masker->mask([
            'phone' => '+79991234567',
            'email' => 'user@example.com',
            'code' => '0000',
            'nested' => ['token' => 'abc'],
            'note' => 'call +79991234567 please',
        ]);

        $this->assertSame('+7999***4567', $masked['phone']);
        $this->assertSame('u***@example.com', $masked['email']);
        $this->assertSame('[REDACTED]', $masked['code']);
        $this->assertSame('[REDACTED]', $masked['nested']['token']);
        $this->assertStringContainsString('***', $masked['note']);
        $this->assertSame('[REDACTED]', $masker->mask('Bearer xyz', 'authorization'));
    }
}
