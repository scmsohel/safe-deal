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
