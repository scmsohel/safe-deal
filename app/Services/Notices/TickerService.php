<?php

namespace App\Services\Notices;

use App\Enums\DealState;
use App\Models\Deal;
use App\Models\TickerItem;
use App\Services\Settings\Maintenance;
use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Cache;

/**
 * The lines of the news bar at the top of every page, in the visitor's language.
 * The admin chooses what may appear (admin: Settings, News bar). Numbers are real; a count that is still 0 is left out.
 */
class TickerService
{
    public function __construct(private SettingsService $settings, private Maintenance $maintenance) {}

    /** @return list<string> */
    public function lines(?string $locale = null): array
    {
        if ((int) $this->settings->get('ticker_on') !== 1) {
            return [];
        }
        $locale ??= app()->getLocale();
        $lines = [];

        if ((int) $this->settings->get('ticker_show_maintenance') === 1 && ($notice = $this->maintenance->notice())) {
            $lines[] = '🛠 '.$notice['message'];
        }
        if ((int) $this->settings->get('ticker_show_custom') === 1) {
            foreach (TickerItem::live()->orderBy('sort')->orderBy('id')->get() as $item) {
                if (($text = $item->textFor($locale)) !== '') {
                    $lines[] = $text;
                }
            }
        }
        $stats = $this->stats();
        if ((int) $this->settings->get('ticker_show_total') === 1 && $stats['total_count'] > 0) {
            $lines[] = __('ticker.total', ['count' => number_format($stats['total_count']), 'amount' => number_format($stats['total_amount'])], $locale);
        }
        if ((int) $this->settings->get('ticker_show_today') === 1 && $stats['today_count'] > 0) {
            $lines[] = __('ticker.today', ['count' => number_format($stats['today_count']), 'amount' => number_format($stats['today_amount'])], $locale);
        }

        return $lines;
    }

    /** @return array{total_count: int, total_amount: int, today_count: int, today_amount: int} */
    private function stats(): array
    {
        return Cache::remember('ticker.stats.'.now()->format('Ymd'), 60, function () {
            $done = fn () => Deal::where('state', DealState::Done->value);
            $today = fn () => $done()->where('completed_at', '>=', now()->startOfDay());

            return [
                'total_count' => $done()->count(), 'total_amount' => (int) $done()->sum('amount'),
                'today_count' => $today()->count(), 'today_amount' => (int) $today()->sum('amount'),
            ];
        });
    }
}
