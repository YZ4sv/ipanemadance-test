<?php

namespace Src\Telegram\Application;

use App\Models\Booking;
use Src\Telegram\Infrastructure\TelegramBotClient;

final class SendBookingNotificationAction
{
    public function __construct(private TelegramBotClient $bot) {}

    public function execute(Booking $booking): void
    {
        $booking->loadMissing(['master', 'client', 'service']);

        $text = sprintf(
            "Новая запись\nМастер: %s\nУслуга: %s\nВремя: %s\nКлиент: %s %s\nСтатус: %s",
            $booking->master?->fullName(),
            $booking->service?->name,
            $booking->starts_at?->timezone($booking->master?->masterProfile?->timezone ?: 'Europe/Moscow')->format('d.m.Y H:i'),
            $booking->client_first_name,
            $booking->client_last_name,
            $booking->status->value,
        );

        $keyboard = [
            'inline_keyboard' => [[
                ['text' => 'Подтвердить', 'callback_data' => 'confirm:'.$booking->uuid],
                ['text' => 'Отменить', 'callback_data' => 'cancel:'.$booking->uuid],
            ]],
        ];

        if ($booking->master?->telegram_id) {
            $this->bot->sendMessage($booking->master->telegram_id, $text, $keyboard);
        }

        if ($booking->client?->telegram_id) {
            $this->bot->sendMessage(
                $booking->client->telegram_id,
                "Вы записаны.\n".$text,
                [
                    'inline_keyboard' => [[
                        ['text' => 'Отменить', 'callback_data' => 'cancel:'.$booking->uuid],
                    ]],
                ],
            );
        }
    }
}
