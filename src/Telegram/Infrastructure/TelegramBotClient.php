<?php

namespace Src\Telegram\Infrastructure;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class TelegramBotClient
{
    public function sendMessage(int|string $chatId, string $text, ?array $replyMarkup = null): void
    {
        $token = config('booking.telegram.bot_token');
        if (! $token) {
            Log::info('Telegram bot token is empty, skip sendMessage', ['chat_id' => $chatId, 'text' => $text]);

            return;
        }

        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ];
        if ($replyMarkup) {
            $payload['reply_markup'] = $replyMarkup;
        }

        Http::timeout(10)->post($this->api('sendMessage'), $payload);
    }

    public function answerCallbackQuery(string $id, string $text = ''): void
    {
        $token = config('booking.telegram.bot_token');
        if (! $token) {
            return;
        }

        Http::timeout(10)->post($this->api('answerCallbackQuery'), [
            'callback_query_id' => $id,
            'text' => $text,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getUpdates(int $offset = 0, int $timeout = 25): array
    {
        $token = config('booking.telegram.bot_token');
        if (! $token) {
            return [];
        }

        $response = Http::timeout($timeout + 5)->get($this->api('getUpdates'), [
            'offset' => $offset,
            'timeout' => $timeout,
        ]);

        return $response->json('result') ?? [];
    }

    private function api(string $method): string
    {
        return 'https://api.telegram.org/bot'.config('booking.telegram.bot_token').'/'.$method;
    }
}
