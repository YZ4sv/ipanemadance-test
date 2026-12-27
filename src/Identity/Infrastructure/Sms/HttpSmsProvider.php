<?php

namespace Src\Identity\Infrastructure\Sms;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Src\Identity\Domain\Contract\SmsProviderInterface;

final class HttpSmsProvider implements SmsProviderInterface
{
    public function name(): string
    {
        return 'http';
    }

    public function send(string $phone, string $message): array
    {
        $url = config('booking.sms.http_url');
        if (! $url) {
            throw new RuntimeException('SMS_PROVIDER_URL is not configured.');
        }

        $response = Http::timeout(10)
            ->withToken((string) config('booking.sms.http_token'))
            ->post($url, [
                'phone' => $phone,
                'message' => $message,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('SMS provider returned HTTP '.$response->status());
        }

        return [
            'http_status' => $response->status(),
            'payload' => $response->json() ?? ['body' => $response->body()],
        ];
    }
}
