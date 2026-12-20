<?php

namespace App\Broadcasting;

use App\Enums\DealState;
use App\Events\DealUpdated;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Real-time is optional. If Reverb is not installed or not running, nothing here may break a deal action:
 * the pages still update by polling (see resources/views/components/auto-refresh.blade.php).
 */
class DealBroadcaster
{
    public static function enabled(): bool
    {
        return config('broadcasting.default') === 'reverb';
    }

    public static function notify(?Deal $deal): void
    {
        if (! $deal || ! self::enabled()) {
            return;
        }

        $code = $deal->code;
        $userIds = array_values(array_filter([$deal->buyer_id, $deal->seller_id]));

        // Send after the transaction is saved (so the browser never sees half-saved data).
        // rescue() sits INSIDE the callback: it runs at commit time, and a stopped or broken Reverb
        // must never turn a saved payment or delivery into an error page.
        DB::afterCommit(fn () => rescue(fn () => event(new DealUpdated($code, $userIds))));
    }

    /** Who may listen to the private channel of one deal. Same rule as who may open the page. */
    public static function canListen(User $user, string $code): bool
    {
        $deal = Deal::where('code', $code)->first();
        if (! $deal) {
            return false;
        }

        return $deal->roleOf($user) !== null
            || ($deal->state === DealState::Invite && $user->id !== $deal->creator_id);
    }
}
