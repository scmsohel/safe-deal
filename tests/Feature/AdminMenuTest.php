<?php

use App\Models\PhoneRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('gives the admin the seal, all deals, waiting counts and no own identity check', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true, 'profile_completed_at' => now()])->save();
    $member = User::factory()->create(['profile_completed_at' => now()]);
    PhoneRequest::create(['user_id' => $member->id, 'phone' => '01799999999', 'status' => 'pending']);

    expect($admin->isVerified())->toBeTrue();

    $this->actingAs($admin)->get(route('deals.index'))
        ->assertOk()
        ->assertSee(__('room.all_deals'))
        ->assertSee('ui-seal is-admin', false)
        ->assertDontSee(__('room.my_deals'))
        ->assertSee('sd-userdot', false)
        ->assertSee('<span class="sd-count">1</span>', false)
        ->assertDontSee('href="'.route('kyc.show').'"', false)
        ->assertDontSee('/admin/users', false);
});

it('keeps the normal menu for members', function () {
    $this->actingAs(User::factory()->create(['profile_completed_at' => now()]))->get(route('deals.index'))
        ->assertDontSee('ui-seal is-admin', false)
        ->assertSee(__('room.my_deals'))
        ->assertSee('href="'.route('kyc.show').'"', false)
        ->assertDontSee('sd-userdot', false);
});
