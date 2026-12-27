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
 * - for a signed-in member: one box per deal (an invitation waiting for them, or news from others in the last 3 days);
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

    /**
     * One box per deal, with all its updates inside, the deal with the newest update first.
     * A box shows when the deal is waiting for this member's answer, or someone else did something
     * on it in the last 3 days. The key changes with each such update, so the red dot comes back.
     *
     * @return list<array{key: string, kind: string, title: string, body: string, date: ?string, url: string, updates: list<array{title: string, date: ?string}>, popped: bool}>
     */
    private function personal(User $user): array
    {
        $date = fn ($at) => $at?->timezone(config('safedeal.display_timezone'))->format('d M, h:i A');
        $cleared = $user->notices_cleared_at;
        // Notes meant only for the admin stay out, the same as in the deal history.
        $hidden = ['created', 'reported', 'verify_overdue', 'rated', 'rated_service'];
        $boxes = []; // deal id => what makes this box show

        $invites = Deal::query()->with('creator')->where('invitee_id', $user->id)->where('creator_id', '!=', $user->id)
            ->where('state', DealState::Invite)
            ->when($cleared, fn ($q) => $q->where('created_at', '>', $cleared))->latest('id')->limit(10)->get();
        foreach ($invites as $deal) {
            $boxes[$deal->id] = ['deal' => $deal, 'at' => $deal->created_at, 'key' => 'd-'.$deal->id.'-i', 'kind' => 'invite',
                'body' => __('notice.invite_body', ['name' => $deal->creator?->name ?? '', 'amount' => number_format((float) $deal->amount)])];
        }

        $news = DealEvent::query()->with('deal')
            ->whereHas('deal', fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))
            ->where(fn ($q) => $q->whereNull('actor_id')->orWhere('actor_id', '!=', $user->id))
            ->whereNotIn('event', $hidden)
            ->where('created_at', '>=', now()->subDays(3))
            ->when($cleared, fn ($q) => $q->where('created_at', '>', $cleared))->latest('id')->limit(50)->get();
        foreach ($news->unique('deal_id')->take(10) as $event) {
            $boxes[$event->deal_id] = ['deal' => $event->deal, 'at' => $event->created_at, 'key' => 'd-'.$event->deal_id.'-'.$event->id,
                'kind' => 'deal', 'body' => null];
        }

        // Every update of those deals, the member's own steps too, newest first.
        $history = DealEvent::query()->whereIn('deal_id', array_keys($boxes))->whereNotIn('event', $hidden)
            ->latest('id')->get()->groupBy('deal_id');

        $popped = $user->popped_notices ?? [];

        return collect($boxes)->sortByDesc(fn ($box) => $box['at']?->timestamp)->map(function ($box) use ($history, $date, $popped) {
            $deal = $box['deal'];
            $events = $history->get($deal->id, collect());
            $updates = $events->map(fn ($e) => ['title' => __('room.events.'.$e->event), 'date' => $date($e->created_at)])->values()->all();
            if ($box['kind'] === 'invite') {
                $updates[] = ['title' => __('notice.invite_title'), 'date' => $date($deal->created_at)];
            }
            // The newest step may be the member's own: show it, it is where the deal stands now.
            $latest = $events->first();

            return ['key' => $box['key'], 'kind' => $box['kind'], 'title' => $deal->title,
                'body' => $box['body'] ?? __('room.events.'.$latest->event),
                'date' => $date($latest?->created_at ?? $box['at']), 'url' => route('deals.show', $deal), 'updates' => $updates, 'popped' => in_array($box['key'], $popped, true)];
        })->values()->all();
    }
}
