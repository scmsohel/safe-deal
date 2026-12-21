<?php

namespace App\Services\Deals;

use App\Models\Deal;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Who is on the other side of a deal chat, are they online, and how far did they read.
 * No money here: this is display information only.
 */
class ChatPresence
{
    /** A person counts as online if they were active in the last two minutes. */
    public const ONLINE_SECONDS = 120;

    /**
     * The people the viewer talks to. A buyer or seller sees the other side; the admin sees both.
     *
     * @return list<User>
     */
    public function peers(Deal $deal, User $viewer): array
    {
        $deal->loadMissing(['buyer', 'seller']);

        $list = $viewer->is_admin && $viewer->id !== $deal->buyer_id && $viewer->id !== $deal->seller_id
            ? [$deal->buyer, $deal->seller]
            : [$viewer->id === $deal->buyer_id ? $deal->seller : $deal->buyer];

        return array_values(array_filter($list));
    }

    /** @return array{name: string, username: string, initial: string, role: string, online: bool, status: string} */
    public function card(Deal $deal, User $person): array
    {
        $online = $this->isOnline($person);
        $name = trim((string) $person->name) !== '' ? $person->name : (string) $person->username;

        return [
            'name' => $name,
            'username' => (string) $person->username,
            'initial' => mb_strtoupper(mb_substr($name, 0, 1)),
            'role' => $person->id === $deal->buyer_id ? 'buyer' : 'seller',
            'online' => $online,
            'status' => $online ? __('room.online') : $this->lastSeenText($person->last_seen_at),
        ];
    }

    public function isOnline(User $person): bool
    {
        return $person->last_seen_at !== null && $person->last_seen_at->gte(now()->subSeconds(self::ONLINE_SECONDS));
    }

    /** Short "last seen" text. Digits stay English, as everywhere on the site. */
    public function lastSeenText(?CarbonInterface $at): string
    {
        if ($at === null) {
            return __('room.seen_never');
        }

        $minutes = (int) $at->diffInMinutes(now(), true);

        return match (true) {
            $minutes < 1 => __('room.seen_just_now'),
            $minutes < 60 => __('room.seen_min', ['n' => $minutes]),
            $minutes < 1440 => __('room.seen_hour', ['n' => intdiv($minutes, 60)]),
            default => __('room.seen_date', ['date' => $at->copy()->timezone(config('safedeal.display_timezone'))->format('d M')]),
        };
    }

    /** The viewer has read the chat up to the newest message. */
    public function markRead(Deal $deal, User $viewer): bool
    {
        $last = (int) $deal->messages()->max('id');
        if ($last === 0) {
            return false;
        }

        $row = DB::table('deal_chat_reads')->where(['deal_id' => $deal->id, 'user_id' => $viewer->id])->first();
        if ($row && (int) $row->last_read_message_id >= $last) {
            return false;
        }

        DB::table('deal_chat_reads')->updateOrInsert(
            ['deal_id' => $deal->id, 'user_id' => $viewer->id],
            ['last_read_message_id' => $last, 'read_at' => now()],
        );

        return true;
    }

    /**
     * How far the other side has read: the newest message id they saw, and when.
     *
     * @param  list<User>  $peers
     * @return array{id: int, at: ?string}
     */
    public function peerRead(Deal $deal, array $peers): array
    {
        $ids = array_map(fn (User $p) => $p->id, $peers);
        if ($ids === []) {
            return ['id' => 0, 'at' => null];
        }

        $row = DB::table('deal_chat_reads')->where('deal_id', $deal->id)->whereIn('user_id', $ids)
            ->orderByDesc('last_read_message_id')->first();

        if (! $row) {
            return ['id' => 0, 'at' => null];
        }

        return [
            'id' => (int) $row->last_read_message_id,
            'at' => $row->read_at ? \Illuminate\Support\Carbon::parse($row->read_at)->timezone(config('safedeal.display_timezone'))->format('h:i A') : null,
        ];
    }
}
