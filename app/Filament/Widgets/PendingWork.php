<?php

namespace App\Filament\Widgets;

use App\Enums\DealState;
use App\Filament\Resources\DealResource;
use App\Filament\Support\SoftStat;
use App\Models\Deal;
use App\Models\KycSubmission;
use App\Models\PhoneRequest;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Dashboard, top: what is waiting for the admin. Each box opens the list where the work is done. */
class PendingWork extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '30s';

    protected function getHeading(): ?string
    {
        return __('admin.work_heading');
    }

    protected function getStats(): array
    {
        $deals = Deal::query()->toBase()->selectRaw('state, count(*) as n')->groupBy('state')->pluck('n', 'state');
        // Each kind of work has its own colour; one with nothing waiting is paler, so the busy ones stand out.
        $box = fn (string $label, int $n, string $url, string $colour, string $icon) => SoftStat::paint(
            Stat::make(__('admin.'.$label), number_format($n))
                ->color($n > 0 ? 'warning' : 'success')
                ->description(__($n > 0 ? 'admin.work_waiting' : 'admin.work_none'))
                ->url($url),
            $colour, $icon, quiet: $n === 0);
        $of = fn (string $label, DealState $state, string $colour, string $icon) => $box($label, (int) ($deals[$state->value] ?? 0),
            DealResource::getUrl('index', ['filters' => ['state' => ['value' => $state->value]]]), $colour, $icon);

        return [
            $of('work_payments', DealState::Verify, 'amber', 'heroicon-o-banknotes'),
            $of('work_payouts', DealState::Payout, 'blue', 'heroicon-o-paper-airplane'),
            $of('work_refunds', DealState::Refund, 'violet', 'heroicon-o-arrow-uturn-left'),
            $of('work_disputes', DealState::Dispute, 'rose', 'heroicon-o-scale'),
            $box('work_kyc', KycSubmission::where('status', 'pending')->count(), route('kyc.review'), 'teal', 'heroicon-o-identification'),
            $box('work_phone', PhoneRequest::where('status', 'pending')->count(), route('phone.review'), 'sky', 'heroicon-o-device-phone-mobile'),
        ];
    }
}
