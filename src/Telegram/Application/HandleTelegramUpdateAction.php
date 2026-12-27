<?php

namespace Src\Telegram\Application;

use App\Models\Booking;
use App\Models\User;
use Src\Booking\Application\CancelBookingAction;
use Src\Booking\Application\ConfirmBookingAction;
use Src\Telegram\Infrastructure\TelegramBotClient;

final class HandleTelegramUpdateAction
{
    public function __construct(
        private TelegramBotClient $bot,
        private ConfirmBookingAction $confirm,
        private CancelBookingAction $cancel,
    ) {}

    public function execute(array $update): void
    {
        if (isset($update['callback_query'])) {
            $this->handleCallback($update['callback_query']);

            return;
        }

        $message = $update['message'] ?? null;
        if (! $message) {
            return;
        }

        $chatId = $message['chat']['id'] ?? null;
        $fromId = $message['from']['id'] ?? null;
        $text = trim((string) ($message['text'] ?? ''));
        $username = $message['from']['username'] ?? null;

        if ($fromId) {
            User::query()->where('telegram_id', $fromId)->update([
                'telegram_username' => $username,
            ]);
        }

        if (! $chatId) {
            return;
        }

        if (str_starts_with($text, '/start')) {
            $miniApp = config('booking.telegram.mini_app_url') ?: config('app.url');
            $this->bot->sendMessage(
                $chatId,
                "Здравствуйте! Это бот онлайн-записи.\nОткройте мини-приложение, чтобы выбрать мастера и записаться.",
                [
                    'inline_keyboard' => [[
                        ['text' => 'Открыть запись', 'web_app' => ['url' => $miniApp]],
                    ]],
                ],
            );

            return;
        }

        if (str_starts_with($text, '/link ')) {
            $phone = trim(substr($text, 6));
            $user = User::query()->where('phone', $phone)->orWhere('phone', '+'.preg_replace('/\D+/', '', $phone))->first();
            if ($user && $fromId) {
                $user->update([
                    'telegram_id' => $fromId,
                    'telegram_username' => $username,
                ]);
                $this->bot->sendMessage($chatId, 'Telegram привязан к номеру '.$user->phone);

                return;
            }

            $this->bot->sendMessage($chatId, 'Пользователь с таким номером не найден. Сначала войдите на сайте или в мини-приложении.');
        }
    }

    private function handleCallback(array $callback): void
    {
        $data = (string) ($callback['data'] ?? '');
        $fromId = $callback['from']['id'] ?? null;
        $callbackId = (string) ($callback['id'] ?? '');
        [$action, $uuid] = array_pad(explode(':', $data, 2), 2, null);

        $booking = Booking::query()->where('uuid', $uuid)->first();
        $actor = $fromId ? User::query()->where('telegram_id', $fromId)->first() : null;

        if (! $booking) {
            $this->bot->answerCallbackQuery($callbackId, 'Запись не найдена');

            return;
        }

        try {
            if ($action === 'confirm') {
                $this->confirm->execute($booking, $actor);
                $this->bot->answerCallbackQuery($callbackId, 'Запись подтверждена');
            } elseif ($action === 'cancel') {
                $this->cancel->execute($booking, $actor);
                $this->bot->answerCallbackQuery($callbackId, 'Запись отменена');
            } else {
                $this->bot->answerCallbackQuery($callbackId, 'Неизвестное действие');
            }
        } catch (\Throwable $e) {
            $this->bot->answerCallbackQuery($callbackId, $e->getMessage());
        }
    }
}
