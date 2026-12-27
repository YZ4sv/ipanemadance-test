<?php

namespace Src\Identity\Infrastructure\Sms;

use Src\Identity\Domain\Contract\SmsProviderInterface;

final class MockSmsProvider implements SmsProviderInterface
{
    public function name(): string
    {
        return 'mock';
    }

    public function send(string $phone, string $message): array
    {
        return [
            'http_status' => 200,
            'payload' => [
                'ok' => true,
                'provider' => 'mock',
                'phone' => $phone,
                'message' => $message,
            ],
        ];
    }
}
