<?php

namespace App\Services\Deals;

use App\Exceptions\DealException;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Enums\DealState;
use App\Models\Deal;
use App\Models\User;

/**
 * Coupons take something off the fee of ONE deal (owner decision, 2026-12-27). Money rules:
 * - the price never changes, only the fee; with no fee there is nothing to discount;
 * - the discount depends on the deal amount: the admin writes rows "from X taka: Y" (Y is a percent or taka, by coupon kind);
 * - the discount is written on the deal (fee_gross, fee_discount, fee_amount) and so is locked like the other terms;
 * - one coupon per deal; limits: all uses, uses per person, end date; a use is given back if the deal ends before payment.
 * Called only from DealService, inside its transaction (it locks the deal; the coupon row is locked here).
 */
class CouponService
{
    public function normalize(string $code): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim($code)));
    }

    /**
     * Taka off the fee for a deal amount, or null when the amount is below the first row of the table.
     *
     * @param  list<array{from: int|string, value: int|float|string}>  $tiers
     */
    public function discountFor(string $kind, array $tiers, int $amount, int $fee): ?int
    {
        $row = null;
        foreach ($tiers as $t) {
            if ($amount >= (int) $t['from'] && ($row === null || (int) $t['from'] >= (int) $row['from'])) {
                $row = $t;
            }
        }
        if ($row === null) {
            return null;
        }
        $value = (float) $row['value'];
        $off = $kind === 'percent' ? (int) floor($fee * min($value, 100) / 100) : (int) floor($value);

        return max(0, min($off, $fee));
    }

    /** Is this person allowed to use the coupon: everybody, new users (no finished deal yet), or the users the admin picked. */
    public function mayUse(Coupon $coupon, User $user): bool
    {
        return match ($coupon->audience) {
            'new' => ! Deal::query()->where('state', DealState::Done->value)
                ->where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))->exists(),
            'users' => $coupon->users()->whereKey($user->id)->exists(),
            default => true,
        };
    }

    /**
     * Put a coupon on a deal. Returns the taka taken off the fee.
     *
     * @throws DealException coupon_already, coupon_invalid, coupon_expired, coupon_no_fee, coupon_amount, coupon_used_up, coupon_user_limit, coupon_audience
     */
    public function apply(Deal $deal, User $user, string $code): int
    {
        if ($deal->coupon_id) {
            throw new DealException('coupon_already');
        }
        $gross = (int) ($deal->fee_gross ?? $deal->fee_amount);
        [$coupon, $discount] = $this->quote($user, $code, (int) $deal->amount, $gross, lock: true);

        CouponRedemption::create(['coupon_id' => $coupon->id, 'deal_id' => $deal->id, 'user_id' => $user->id, 'discount' => $discount]);
        $deal->update([
            'coupon_id' => $coupon->id, 'coupon_code' => $coupon->code,
            'fee_gross' => $gross, 'fee_discount' => $discount, 'fee_amount' => $gross - $discount,
        ]);

        return $discount;
    }

    /**
     * Would this code work for this person, amount and fee? The one place with the rules, used to apply a code and to preview it.
     *
     * @return array{0: Coupon, 1: int} the coupon and the taka it takes off the fee
     *
     * @throws DealException
     */
    public function quote(User $user, string $code, int $amount, int $gross, bool $lock = false): array
    {
        $coupon = Coupon::where('code', $this->normalize($code))->when($lock, fn ($q) => $q->lockForUpdate())->first();
        if (! $coupon || ! $coupon->active) {
            throw new DealException('coupon_invalid');
        }
        if ($coupon->ends_at && $coupon->ends_at->isPast()) {
            throw new DealException('coupon_expired');
        }
        if (! $this->mayUse($coupon, $user)) {
            throw new DealException('coupon_audience');
        }
        if ($gross <= 0) {
            throw new DealException('coupon_no_fee');
        }
        $discount = $this->discountFor($coupon->kind, $coupon->tiers ?? [], $amount, $gross);
        if ($discount === null || $discount <= 0) {
            throw new DealException('coupon_amount');
        }
        if ($coupon->max_uses !== null && $coupon->usesCount() >= $coupon->max_uses) {
            throw new DealException('coupon_used_up');
        }
        $mine = $coupon->redemptions()->whereNull('released_at')->where('user_id', $user->id)->count();
        if ($mine >= max(1, (int) $coupon->per_user_max)) {
            throw new DealException('coupon_user_limit');
        }

        return [$coupon, $discount];
    }

    /** The creator changed the amount while the deal was still an invitation: work the discount out again on the new fee. */
    public function reprice(Deal $deal): void
    {
        $coupon = $deal->coupon_id ? Coupon::find($deal->coupon_id) : null;
        if (! $coupon) {
            return;
        }
        // DealService has just written a fresh fee for the new amount into fee_amount.
        $gross = (int) $deal->fee_amount;
        $discount = $this->discountFor($coupon->kind, $coupon->tiers ?? [], (int) $deal->amount, $gross) ?? 0;
        $deal->update(['fee_gross' => $gross, 'fee_discount' => $discount, 'fee_amount' => $gross - $discount]);
        CouponRedemption::where('deal_id', $deal->id)->update(['discount' => $discount]);
    }

    /** The deal ended before any payment: give the use back. */
    public function release(Deal $deal): void
    {
        if ($deal->coupon_id) {
            CouponRedemption::where('deal_id', $deal->id)->whereNull('released_at')->update(['released_at' => now()]);
        }
    }
}
