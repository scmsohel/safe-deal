<?php

namespace App\Console\Commands;

use App\Services\Kyc\KycService;
use Illuminate\Console\Command;

class PurgeKycImages extends Command
{
    protected $signature = 'safedeal:purge-kyc-images';

    protected $description = 'Delete identity check images some days after the admin decided (SAFEDEAL_KYC_KEEP_DAYS)';

    public function handle(KycService $kyc): int
    {
        $n = $kyc->purge((int) config('safedeal.kyc_keep_days'));
        $this->info("Cleaned images of {$n} decided request(s).");

        return self::SUCCESS;
    }
}
