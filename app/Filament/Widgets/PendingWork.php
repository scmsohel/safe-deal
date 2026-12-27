<?php

namespace App\Filament\Widgets;

use App\Enums\DealState;
use App\Filament\Resources\DealResource;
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
        $box = fn (string $label, int $n, string $url) => Stat::make(__('admin.'.$label), number_format($n))
            ->color($n > 0 ? 'warning' : 'gray')
            ->description(__($n > 0 ? 'admin.work_waiting' : 'admin.work_none'))
            ->url($url);
        $of = fn (string $label, DealState $state) => $box($label, (int) ($deals[$state->value] ?? 0),
            DealResource::getUrl('index', ['filters' => ['state' => ['value' => $state->value]]]));

        return [
            $of('work_payments', DealState::Verify),
            $of('work_payouts', DealState::Payout),
            $of('work_refunds', DealState::Refund),
            $of('work_disputes', DealState::Dispute),
            $box('work_kyc', KycSubmission::where('status', 'pending')->count(), route('kyc.review')),
            $box('work_phone', PhoneRequest::where('status', 'pending')->count(), route('phone.review')),
        ];
    }
}
