<?php

use App\Exceptions\DealException;
use App\Models\Deal;
use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function sellerTerms(): array
{
    return ['title' => 'Logo', 'category' => config('safedeal.categories')[0], 'description' => 'd', 'terms' => 't', 'amount' => 500, 'fee_payer' => 'seller'];
}

function acceptedSellerDeal(App\Models\User $seller): void
{
    $buyer = person();
    $deal = svc()->create($seller, 'seller', sellerTerms());
    svc()->accept($deal, $buyer);
}

it('lets an unverified seller take only the allowed number of deals', function () {
    app(SettingsService::class)->update(['unverified_seller_deals' => 2]);
    $seller = person();

    acceptedSellerDeal($seller);
    acceptedSellerDeal($seller);

    expect(fn () => svc()->create($seller, 'seller', sellerTerms()))
        ->toThrow(DealException::class, 'seller_verify_needed');
});

it('also stops an unverified person who accepts a deal as the seller', function () {
    app(SettingsService::class)->update(['unverified_seller_deals' => 0]);
    $buyer = person();
    $deal = svc()->create($buyer, 'buyer', sellerTerms());

    expect(fn () => svc()->accept($deal, person()))->toThrow(DealException::class, 'seller_verify_needed');
});

it('has no verify rule for buyers', function () {
    app(SettingsService::class)->update(['unverified_seller_deals' => 0]);
    $seller = person(['kyc_status' => 'verified', 'phone' => '01712345670']);
    $deal = svc()->create($seller, 'seller', sellerTerms());

    expect(svc()->accept($deal, person())->state->value)->not->toBe('invite');
});

it('lets a verified seller take any number of deals', function () {
    app(SettingsService::class)->update(['unverified_seller_deals' => 0]);
    $seller = person(['kyc_status' => 'verified', 'phone' => '01712345671']);

    acceptedSellerDeal($seller);
    acceptedSellerDeal($seller);

    expect(Deal::where('seller_id', $seller->id)->count())->toBe(2);
});

it('stops an unverified seller from a deal above the allowed amount, but not a buyer', function () {
    app(SettingsService::class)->update(['unverified_seller_max' => 1000]);
    $big = sellerTerms();
    $big['amount'] = 1500;

    expect(fn () => svc()->create(person(), 'seller', $big))->toThrow(DealException::class, 'seller_amount_verify_needed');

    // As buyer the same amount is fine, and the seller who accepts it is stopped.
    $deal = svc()->create(person(), 'buyer', $big);
    expect(fn () => svc()->accept($deal, person()))->toThrow(DealException::class, 'seller_amount_verify_needed');

    // A verified seller may take it.
    $verified = person(['kyc_status' => 'verified', 'phone' => '01712345672']);
    expect(svc()->create($verified, 'seller', $big)->amount)->toBe(1500);
});

it('stops a person the admin blocked from buying or selling, with the admin reason', function () {
    $noBuy = person(['buy_blocked' => true, 'restriction_reason' => 'Under review']);
    $noSell = person(['sell_blocked' => true, 'restriction_reason' => 'Complaint open', 'kyc_status' => 'verified', 'phone' => '01712345673']);

    try {
        svc()->create($noBuy, 'buyer', sellerTerms());
        $this->fail('should have been stopped');
    } catch (DealException $e) {
        expect($e->reason)->toBe('restricted_buy')->and($e->userMessage())->toContain('Under review')
            ->and($e->flash())->toHaveKey('popup');
    }

    expect(fn () => svc()->create($noSell, 'seller', sellerTerms()))->toThrow(DealException::class, 'restricted_sell');
    // The blocked buyer can still sell, the blocked seller can still buy.
    expect(svc()->create($noBuy, 'seller', sellerTerms())->state->value)->toBe('invite');
    expect(svc()->create($noSell, 'buyer', sellerTerms())->state->value)->toBe('invite');
});

it('applies a personal selling limit, even to a verified seller', function () {
    $seller = person(['kyc_status' => 'verified', 'phone' => '01712345674', 'sell_max_amount' => 300]);

    expect(fn () => svc()->create($seller, 'seller', sellerTerms()))->toThrow(DealException::class, 'restricted_sell_amount');

    $seller->forceFill(['sell_max_amount' => null])->save();
    expect(svc()->create($seller, 'seller', sellerTerms())->amount)->toBe(500);
});

it('shows a pop-up on the page when a rule stops the person', function () {
    $user = person(['buy_blocked' => true, 'restriction_reason' => 'Under review']);
    $payload = ['role' => 'buyer', 'title' => 'Logo', 'category' => config('safedeal.categories')[0], 'description' => 'd', 'terms' => 't', 'amount' => 500, 'fee_payer' => 'seller'];

    $this->actingAs($user)->post(route('deals.store'), $payload)->assertSessionHas('popup');
});

it('lets only an admin open the users list in the admin panel', function () {
    $this->actingAs(person())->get('/admin/users')->assertForbidden();
    $this->actingAs(admin())->get('/admin/users')->assertOk();
});

it('lets only an admin open the all-deals list in the admin panel', function () {
    $this->actingAs(person())->get('/admin/deals')->assertForbidden();
    $this->actingAs(admin())->get('/admin/deals')->assertOk();
});

it('shows the user page with deals and reviews to an admin', function () {
    $user = person();
    $this->actingAs(admin())->get("/admin/users/{$user->id}/edit")->assertOk();
});
