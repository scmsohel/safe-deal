<?php

use App\Models\PhoneRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function phoneUser(array $over = []): User
{
    static $n = 0;
    $n++;

    return User::factory()->create(array_merge([
        'username' => "phoneuser{$n}", 'profile_completed_at' => now(), 'district' => 'Dhaka',
        'address' => 'Road 1, Mirpur', 'whatsapp' => '01700000000',
    ], $over));
}

function phoneAdmin(): User
{
    $admin = phoneUser();
    $admin->forceFill(['is_admin' => true])->save();

    return $admin;
}

function profileForm(User $user, array $over = []): array
{
    return array_merge([
        'name' => $user->name, 'username' => $user->username, 'district' => 'Dhaka',
        'payout_method' => 'bkash', 'payout_number' => '01800000000', 'rules' => '1', 'address' => 'Road 1, Mirpur', 'whatsapp' => '01700000000',
    ], $over);
}

it('requires a number and saves the first one at once', function () {
    $user = phoneUser();

    $this->actingAs($user)->put('/profile', profileForm($user))->assertSessionHasErrors('phone');
    $this->put('/profile', profileForm($user, ['phone' => '+880 1712-345678']))->assertSessionHasNoErrors();

    expect($user->fresh()->phone)->toBe('01712345678')->and(PhoneRequest::count())->toBe(0);
});

it('keeps the old number until the admin approves a change', function () {
    $user = phoneUser(['phone' => '01711111111']);

    $this->actingAs($user)->put('/profile', profileForm($user, ['new_phone' => '01722222222', 'phone' => '01799999999']))
        ->assertRedirect(route('profile.edit'));
    expect($user->fresh()->phone)->toBe('01711111111');
    $this->get('/profile')->assertOk()->assertSee('01722222222');

    $request = PhoneRequest::sole();
    $this->actingAs(phoneAdmin())->get('/phone-review')->assertOk()->assertSee('01722222222');
    $this->post("/phone-review/{$request->id}/approve")->assertSessionHas('status');

    expect($user->fresh()->phone)->toBe('01722222222')->and($request->fresh()->status)->toBe('approved');
});

it('leaves the number alone when rejected', function () {
    $user = phoneUser(['phone' => '01711111112']);
    $this->actingAs($user)->put('/profile', profileForm($user, ['new_phone' => '01733333333']));
    $request = PhoneRequest::sole();

    $this->actingAs(phoneAdmin())->post("/phone-review/{$request->id}/reject", ['reason' => 'Wrong number']);
    $this->post("/phone-review/{$request->id}/approve")->assertSessionHas('error');

    expect($user->fresh()->phone)->toBe('01711111112');
    $this->actingAs($user)->get('/profile')->assertSee('Wrong number');
});

it('keeps one waiting request and refuses a taken number', function () {
    phoneUser(['phone' => '01744444444']);
    $user = phoneUser(['phone' => '01711111113']);

    $this->actingAs($user)->put('/profile', profileForm($user, ['new_phone' => '01744444444']))->assertSessionHasErrors('new_phone');
    $this->put('/profile', profileForm($user, ['new_phone' => '01755555555']));
    $this->put('/profile', profileForm($user, ['new_phone' => '01766666666']));

    expect(PhoneRequest::count())->toBe(1)->and(PhoneRequest::sole()->phone)->toBe('01766666666');
});

it('lets only an admin review', function () {
    $user = phoneUser(['phone' => '01711111114']);
    $this->actingAs($user)->put('/profile', profileForm($user, ['new_phone' => '01777777777']));

    $this->get('/phone-review')->assertNotFound();
    $this->post('/phone-review/'.PhoneRequest::sole()->id.'/approve')->assertNotFound();
    expect($user->fresh()->phone)->toBe('01711111114');
});

it('gives the Verified seal only with both NID and number', function () {
    $user = phoneUser();
    $user->forceFill(['kyc_status' => 'verified'])->save();
    expect($user->isVerified())->toBeFalse();

    $user->forceFill(['phone' => '01788888888'])->save();
    expect($user->isVerified())->toBeTrue();
});

it('lists decided number requests on the side', function () {
    $admin = App\Models\User::factory()->create(['profile_completed_at' => now()]);
    $admin->forceFill(['is_admin' => true])->save();
    $member = App\Models\User::factory()->create(['name' => 'Decided Person']);
    App\Models\PhoneRequest::create(['user_id' => $member->id, 'phone' => '01799999999', 'status' => 'rejected', 'reject_reason' => 'Wrong number here', 'reviewed_at' => now()]);

    $this->actingAs($admin)->get(route('phone.review'))
        ->assertOk()->assertSee('Decided Person')->assertSee('Wrong number here')->assertSee(__('phone.status_rejected'));
});
