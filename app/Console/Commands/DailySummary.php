<?php

namespace App\Console\Commands;

use App\Enums\DealState;
use App\Models\Deal;
use App\Models\User;
use App\Services\Telegram\AdminAlerts;
use Illuminate\Console\Command;

class DailySummary extends Command
{
    protected $signature = 'safedeal:daily-summary';

    protected $description = 'Send the admin one Telegram message with the day in numbers';

    public function handle(AdminAlerts $alerts): int
    {
        $since = now()->startOfDay();
        $alerts->dailySummary([
            'users' => User::where('created_at', '>=', $since)->count(),
            'deals' => Deal::where('created_at', '>=', $since)->count(),
            'done' => Deal::where('state', DealState::Done->value)->where('updated_at', '>=', $since)->count(),
            'verify' => Deal::where('state', DealState::Verify->value)->count(),
            'dispute' => Deal::where('state', DealState::Dispute->value)->count(),
            'kyc' => User::where('kyc_status', 'pending')->count(),
        ]);
        $this->info('Summary sent (if Telegram is set up).');

        return self::SUCCESS;
    }
}
