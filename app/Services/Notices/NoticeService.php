<?php

namespace App\Services\Notices;

use App\Enums\DealState;
use App\Models\Deal;
use App\Models\DealEvent;
use App\Models\Notice;
use App\Models\User;
use App\Services\Settings\Maintenance;

/**
 * What the bell icon shows. Three kinds:
 * - for a signed-in member: invitations waiting for them, and what others did on their deals in the last 3 days;
 * - the maintenance notice: built from the maintenance switch while it is ON, so it disappears by itself when the switch goes OFF;
 * - messages the admin wrote in the admin panel (table `notices`).
 */
class NoticeService
{
    public function __construct(private Maintenance $maintenance) {}

    /** @return list<array{key: string, kind: string, title: string, body: string, date: ?string, url?: string}> */
    public function items(?User $user = null): array
    {
        $items = $user ? $this->personal($user) : [];

        if ($notice = $this->maintenance->notice()) {
            $lines = [$notice['message']];
            if ($notice['stopped']) {
                $lines[] = __('deal.maint_paused').' '.collect($notice['stopped'])->map(fn ($s) => __('deal.maint_services.'.$s))->implode(', ').'.';
            }
            $lines[] = __('deal.maint_banner');
            $body = implode("\n\n", $lines);
            $items[] = ['key' => 'm-'.substr(md5($body), 0, 8), 'kind' => 'maintenance', 'title' => __('notice.maint_title'), 'body' => $body, 'date' => null];
        }

        foreach (Notice::query()->latest('id')->limit(20)->get() as $n) {
            $items[] = ['key' => 'n-'.$n->id.'-'.$n->updated_at?->timestamp, 'kind' => 'manual', 'title' => $n->title, 'body' => $n->body, 'date' => $n->created_at?->format('d M Y')];
        }

        return $items;
    }

    /** @return list<array{key: string, kind: string, title: string, body: string, date: ?string, url: string}> */
    private function personal(User $user): array
    {
        $date = fn ($at) => $at?->timezone(config('safedeal.display_timezone'))->format('d M, h:i A');
        $items = [];
        $cleared = $user->notices_cleared_at;

        $invites = Deal::query()->with('creator')->where('invitee_id', $user->id)->where('creator_id', '!=', $user->id)
            ->where('state', DealState::Invite)
            ->when($cleared, fn ($q) => $q->where('created_at', '>', $cleared))->latest('id')->limit(10)->get();
        foreach ($invites as $deal) {
            $items[] = ['key' => 'i-'.$deal->id, 'kind' => 'invite', 'title' => __('notice.invite_title'),
                'body' => __('notice.invite_body', ['name' => $deal->creator?->name ?? '', 'title' => $deal->title, 'amount' => number_format((float) $deal->amount)]),
                'date' => $date($deal->created_at), 'url' => route('deals.show', $deal)];
        }

        // Notes meant only for the admin stay out, the same as in the deal history.
        $events = DealEvent::query()->with('deal')
            ->whereHas('deal', fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))
            ->where(fn ($q) => $q->whereNull('actor_id')->orWhere('actor_id', '!=', $user->id))
            ->whereNotIn('event', ['created', 'reported', 'verify_overdue', 'rated'])
            ->where('created_at', '>=', now()->subDays(3))
            ->when($cleared, fn ($q) => $q->where('created_at', '>', $cleared))->latest('id')->limit(10)->get();
        foreach ($events as $event) {
            $items[] = ['key' => 'e-'.$event->id, 'kind' => 'deal', 'title' => __('room.events.'.$event->event),
                'body' => $event->deal->title, 'date' => $date($event->created_at), 'url' => route('deals.show', $event->deal)];
        }

        return $items;
    }
}
