<?php

use App\Enums\DealState;
use App\Models\ServiceReview;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['safedeal.home_cache_seconds' => 0]);
});

it('shows new reviews of Safe Deal on the home page with the name half hidden', function () {
    [$deal, $buyer] = dealIn(DealState::Done);
    svc()->rateService($deal, $buyer, 4.5, 'Very smooth service');

    $this->withoutVite()->get('/')->assertOk()
        ->assertSee('Very smooth service')
        ->assertSee(mb_substr($buyer->username ?: $buyer->name, 0, 2).'***')
        ->assertSee(trans('home.site_title', [], 'bn'));
});

it('never shows hidden reviews, or older ones written as private', function () {
    [$deal, $buyer, $seller] = dealIn(DealState::Done);
    svc()->rateService($deal, $buyer, 2, 'Hidden by admin');
    svc()->rateService($deal->fresh(), $seller, 5, 'Old private words');
    ServiceReview::where('user_id', $buyer->id)->update(['hidden_at' => now()]);
    ServiceReview::where('user_id', $seller->id)->update(['is_public' => false]);

    $this->withoutVite()->get('/')->assertOk()
        ->assertDontSee('Hidden by admin')
        ->assertDontSee('Old private words')
        ->assertSee(trans('home.site_empty', [], 'bn'));
});
