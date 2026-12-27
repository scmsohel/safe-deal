<?php

use App\Enums\DealState;
use App\Exceptions\DealException;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Services\Deals\CouponService;
use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function couponFeeOn(): void
{
    app(SettingsService::class)->update(['fee_percent' => 10, 'fee_minimum' => 0, 'new_account_deal_max' => 10000]);
}

function couponPct(array $over = []): Coupon
{
    return Coupon::create($over + [
        'code' => 'WELCOME', 'kind' => 'percent', 'per_user_max' => 1,
        'tiers' => [['from' => 0, 'value' => 10], ['from' => 1000, 'value' => 20], ['from' => 5000, 'value' => 50]],
    ]);
}

function couponDeal(int $amount = 1000, ?App\Models\User $creator = null): array
{
    $creator ??= person();
    $deal = svc()->create($creator, 'buyer', ['title' => 'Logo design', 'category' => 'design', 'description' => 'A logo', 'terms' => 'Two drafts', 'amount' => $amount, 'fee_payer' => 'buyer']);

    return [$deal, $creator];
}

it('picks the row of the table by the deal amount', function () {
    $c = app(CouponService::class);
    $tiers = couponPct()->tiers;

    expect($c->discountFor('percent', $tiers, 300, 30))->toBe(3)         // 10% of 30
        ->and($c->discountFor('percent', $tiers, 1000, 100))->toBe(20)   // 20% of 100
        ->and($c->discountFor('percent', $tiers, 9000, 900))->toBe(450)  // 50%
        ->and($c->discountFor('fixed', [['from' => 500, 'value' => 40]], 600, 30))->toBe(30) // never more than the fee
        ->and($c->discountFor('fixed', [['from' => 500, 'value' => 40]], 100, 30))->toBeNull(); // below the first row
});

it('takes a percent off the fee when the code is typed while making the deal, and the price stays', function () {
    couponFeeOn();
    couponPct();
    $creator = person();
    $deal = svc()->create($creator, 'buyer', ['title' => 'Logo design', 'category' => 'design', 'description' => 'A logo', 'terms' => 'Two drafts', 'amount' => 1000, 'fee_payer' => 'buyer', 'coupon' => ' welcome ']);

    expect($deal->amount)->toBe(1000)->and($deal->fee_gross)->toBe(100)->and($deal->fee_discount)->toBe(20)->and($deal->fee_amount)->toBe(80)
        ->and($deal->buyerPayAmount())->toBe(1080)
        ->and(CouponRedemption::count())->toBe(1);
});

it('lets the seller own the discount when the seller pays the fee', function () {
    couponFeeOn();
    couponPct();
    $seller = person();
    $deal = svc()->create($seller, 'seller', ['title' => 'Logo design', 'category' => 'design', 'description' => 'A logo', 'terms' => 'Two drafts', 'amount' => 1000, 'fee_payer' => 'seller', 'coupon' => 'WELCOME']);

    expect($deal->buyerPayAmount())->toBe(1000)->and($deal->sellerPayoutAmount())->toBe(920);
});

it('lets the buyer add the coupon at the payment step, even when the seller made the deal', function () {
    couponFeeOn();
    couponPct();
    [$deal, , $buyer] = (function () {
        $seller = person();
        $d = svc()->create($seller, 'seller', ['title' => 'Logo design', 'category' => 'design', 'description' => 'A logo', 'terms' => 'Two drafts', 'amount' => 1000, 'fee_payer' => 'split']);

        return [svc()->accept($d, $b = person()), $seller, $b];
    })();

    svc()->applyCoupon($deal, $buyer, 'WELCOME');

    expect($deal->fresh()->fee_amount)->toBe(80)->and($deal->fresh()->state)->toBe(DealState::Pay);
    expect(fn () => svc()->applyCoupon($deal->fresh(), $buyer, 'WELCOME'))->toThrow(DealException::class);
});

it('refuses a coupon after the money is sent, from a stranger, and when there is no fee', function () {
    couponFeeOn();
    couponPct();
    [$verify, $buyer] = dealIn(DealState::Verify);
    expect(fn () => svc()->applyCoupon($verify, $buyer, 'WELCOME'))->toThrow(DealException::class);

    [$deal] = couponDeal();
    expect(fn () => svc()->applyCoupon($deal, person(), 'WELCOME'))->toThrow(DealException::class);

    app(SettingsService::class)->update(['fee_percent' => 0, 'fee_minimum' => 0]);
    [$free, $c] = couponDeal();
    expect(fn () => svc()->applyCoupon($free, $c, 'WELCOME'))->toThrow(DealException::class);
});

it('respects the end date, the switch, the total limit and the limit per person', function () {
    couponFeeOn();
    couponPct(['code' => 'OLD', 'ends_at' => now()->subMinute()]);
    couponPct(['code' => 'OFF', 'active' => false]);
    couponPct(['code' => 'ONCE', 'max_uses' => 1, 'per_user_max' => 5]);
    couponPct(['code' => 'ME', 'per_user_max' => 1]);

    [$d1, $u1] = couponDeal();
    foreach (['OLD', 'OFF', 'NOPE'] as $bad) {
        expect(fn () => svc()->applyCoupon($d1, $u1, $bad))->toThrow(DealException::class);
    }
    svc()->applyCoupon($d1, $u1, 'ONCE');

    [$d2, $u2] = couponDeal();
    expect(fn () => svc()->applyCoupon($d2, $u2, 'ONCE'))->toThrow(DealException::class);   // total limit

    svc()->applyCoupon($d2, $u2, 'ME');
    $d3 = svc()->create($u2, 'buyer', ['title' => 'Another', 'category' => 'design', 'description' => 'x', 'terms' => 'y', 'amount' => 1000, 'fee_payer' => 'buyer']);
    expect(fn () => svc()->applyCoupon($d3, $u2, 'ME'))->toThrow(DealException::class);     // per person
});

it('works the discount out again when the creator changes the amount, and gives the use back when the deal is cancelled', function () {
    couponFeeOn();
    $coupon = couponPct();
    [$deal, $creator] = couponDeal(1000);
    svc()->applyCoupon($deal, $creator, 'WELCOME');
    expect($deal->fresh()->fee_discount)->toBe(20);

    svc()->editTerms($deal->fresh(), $creator, ['title' => 'Logo design', 'category' => 'design', 'description' => 'A logo', 'terms' => 'Two drafts', 'amount' => 5000, 'fee_payer' => 'buyer']);
    $d = $deal->fresh();
    expect($d->fee_gross)->toBe(500)->and($d->fee_discount)->toBe(250)->and($d->fee_amount)->toBe(250);

    svc()->cancelInvite($d, $creator);
    expect($coupon->usesCount())->toBe(0);
});

it('lets only new users or only the picked users use a coupon when the admin chose so', function () {
    couponFeeOn();
    couponPct(['code' => 'NEWONLY', 'audience' => 'new']);
    $picked = couponPct(['code' => 'VIP', 'audience' => 'users']);

    [$deal, $user] = couponDeal();
    svc()->applyCoupon($deal, $user, 'NEWONLY');                                        // no finished deal yet
    expect($deal->fresh()->coupon_code)->toBe('NEWONLY');
    $dx = couponDeal(1000, $user)[0];
    expect(fn () => svc()->applyCoupon($dx, $user, 'VIP'))->toThrow(DealException::class);   // not picked

    $picked->users()->attach($user->id);
    [$d2] = couponDeal(1000, $user);
    svc()->applyCoupon($d2, $user, 'VIP');
    expect($d2->fresh()->coupon_code)->toBe('VIP');

    [$done, $buyer] = dealIn(DealState::Done);                                           // has a finished deal: not new any more
    [$d3] = couponDeal(1000, $buyer);
    expect(fn () => svc()->applyCoupon($d3, $buyer, 'NEWONLY'))->toThrow(DealException::class);
});
