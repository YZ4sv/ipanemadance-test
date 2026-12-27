<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Src\Telegram\Application\HandleTelegramUpdateAction;
use Src\Telegram\Infrastructure\TelegramBotClient;

class TelegramPollCommand extends Command
{
    protected $signature = 'telegram:poll';

    protected $description = 'Poll Telegram Bot API updates (for local demo without webhook)';

    public function handle(TelegramBotClient $bot, HandleTelegramUpdateAction $handler): int
    {
        $this->info('Polling Telegram updates...');
        $offset = 0;

        while (true) {
            $updates = $bot->getUpdates($offset);
            foreach ($updates as $update) {
                $handler->execute($update);
                $offset = ((int) ($update['update_id'] ?? 0)) + 1;
            }
            if ($updates === []) {
                usleep(300000);
            }
        }
    }
}
