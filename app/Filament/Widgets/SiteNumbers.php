<?php

namespace App\Filament\Widgets;

use App\Enums\DealState;
use App\Filament\Support\SoftStat;
use App\Models\Deal;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Dashboard: income (fee of completed deals), deals and members. */
class SiteNumbers extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '30s';

    protected function getHeading(): ?string
    {
        return __('admin.numbers_heading');
    }

    protected function getStats(): array
    {
        $done = fn () => Deal::where('state', DealState::Done->value);
        // "This month" by the clock people here see, not the server's.
        $month = now()->timezone(config('safedeal.display_timezone'))->startOfMonth()->timezone(config('app.timezone'));
        $running = Deal::whereNotIn('state', [DealState::Done->value, DealState::Refunded->value, DealState::Cancelled->value]);
        $members = fn () => User::where('is_admin', false);
        $taka = fn (int|string $n) => '৳'.number_format((int) $n);

        return [
            SoftStat::paint(Stat::make(__('admin.income_total'), $taka($done()->sum('fee_amount')))
                ->description(__('admin.income_help'))->color('success'), 'green', 'heroicon-o-currency-bangladeshi'),
            SoftStat::paint(Stat::make(__('admin.income_month'), $taka($done()->where('completed_at', '>=', $month)->sum('fee_amount')))
                ->color('success'), 'teal', 'heroicon-o-calendar-days'),
            SoftStat::paint(Stat::make(__('admin.deals_done'), number_format($done()->count()))
                ->description(__('admin.deals_done_amount', ['amount' => number_format((int) $done()->sum('amount'))])), 'blue', 'heroicon-o-check-badge'),
            SoftStat::paint(Stat::make(__('admin.deals_running'), number_format((clone $running)->count()))
                ->description(__('admin.deals_invited', ['n' => number_format((clone $running)->where('state', DealState::Invite->value)->count())])), 'amber', 'heroicon-o-arrow-path'),
            SoftStat::paint(Stat::make(__('admin.accounts_total'), number_format($members()->count())), 'violet', 'heroicon-o-users'),
            // Counted the same way as on the home page.
            SoftStat::paint(Stat::make(__('admin.users_registered'), number_format($members()->whereNotNull('profile_completed_at')->count()))
                ->description(__('admin.users_registered_help')), 'sky', 'heroicon-o-user-plus'),
            SoftStat::paint(Stat::make(__('admin.users_verified'), number_format($members()->where('kyc_status', 'verified')->whereNotNull('phone')->whereNotNull('whatsapp')->count())), 'green', 'heroicon-o-shield-check'),
        ];
    }
}
