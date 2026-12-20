<?php

namespace App\Broadcasting;

use App\Enums\DealState;
use App\Events\DealUpdated;
use App\Models\Deal;
use App\Models\User;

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

        // rescue() logs the problem and carries on, so a stopped Reverb never blocks a payment or a delivery.
        rescue(fn () => event(new DealUpdated($deal->code, array_values(array_filter([$deal->buyer_id, $deal->seller_id])))));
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
