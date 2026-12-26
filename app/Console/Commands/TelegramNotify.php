<?php

namespace App\Console\Commands;

use App\Services\Telegram\AdminAlerts;
use Illuminate\Console\Command;

class TelegramNotify extends Command
{
    protected $signature = 'safedeal:telegram-notify {message : Text to send to the admin}';

    protected $description = 'Send a short message to the admin on Telegram (for scripts, e.g. a failed backup)';

    public function handle(AdminAlerts $alerts): int
    {
        $alerts->custom((string) $this->argument('message'));

        return self::SUCCESS;
    }
}
