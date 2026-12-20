<?php

namespace App\Console\Commands;

use App\Services\Deals\DealService;
use Illuminate\Console\Command;

class ProcessDealDeadlines extends Command
{
    protected $signature = 'safedeal:process-deadlines';

    protected $description = 'Cancel deals whose payment or invitation time ran out and remind the admin about late verifications';

    public function handle(DealService $deals): int
    {
        $r = $deals->processDeadlines();
        $this->info("Cancelled: {$r['cancelled']}, reminded: {$r['reminded']}");

        return self::SUCCESS;
    }
}
