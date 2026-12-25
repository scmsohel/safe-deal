<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramNotifier;
use Illuminate\Console\Command;

class TelegramTest extends Command
{
    protected $signature = 'safedeal:telegram-test';

    protected $description = 'Send one test message to the admin Telegram chat (used by scripts/setup-telegram.sh)';

    public function handle(TelegramNotifier $telegram): int
    {
        if (! $telegram->configured()) {
            $this->error('TELEGRAM_BOT_TOKEN or TELEGRAM_ADMIN_CHAT_ID is empty. Run: bash scripts/setup-telegram.sh');

            return self::FAILURE;
        }
        if (! $telegram->sendNow(__('telegram.test', [], 'bn'))) {
            $this->error('Telegram did not accept the message. Check the token and press Start in the bot chat. Details: bash scripts/last-error.sh');

            return self::FAILURE;
        }
        $this->info('Test message sent. Look at your Telegram.');

        return self::SUCCESS;
    }
}
