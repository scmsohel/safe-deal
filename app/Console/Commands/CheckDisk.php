<?php

namespace App\Console\Commands;

use App\Services\Telegram\AdminAlerts;
use Illuminate\Console\Command;

class CheckDisk extends Command
{
    protected $signature = 'safedeal:check-disk';

    protected $description = 'Tell the admin on Telegram when the server disk is almost full (SAFEDEAL_ALERT_DISK_PERCENT)';

    public function handle(AdminAlerts $alerts): int
    {
        $total = @disk_total_space(base_path());
        $free = @disk_free_space(base_path());
        if (! $total || $free === false) {
            return self::SUCCESS;
        }
        $percent = (int) round(100 - ($free / $total * 100));
        $this->info("Disk used: {$percent}%");
        if ($percent >= (int) config('safedeal.alert_disk_percent')) {
            $alerts->diskFull($percent, number_format($free / 1073741824, 1).' GB');
        }

        return self::SUCCESS;
    }
}
