<?php

use App\Models\Coupon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('tells the new deal form what a code takes off, without using it up', function () {
    Coupon::create(['code' => 'NEWUSER', 'kind' => 'percent', 'audience' => 'all', 'tiers' => [['from' => 0, 'value' => 10]], 'per_user_max' => 1, 'active' => true]);
    app(App\Services\Settings\SettingsService::class)->update(['fee_percent' => 5, 'fee_minimum' => 0]);
    $user = person();

    $this->actingAs($user)->getJson(route('coupon.check', ['code' => 'newuser', 'amount' => 1000]))
        ->assertOk()->assertJson(['off' => 5, 'error' => null]);
    expect(Coupon::first()->usesCount())->toBe(0);

    $this->getJson(route('coupon.check', ['code' => 'WRONG', 'amount' => 1000]))->assertJson(['off' => 0]);
});
