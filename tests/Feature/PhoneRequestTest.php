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
    ], $over));
}

function phoneAdmin(): User
{
    $admin = phoneUser();
    $admin->forceFill(['is_admin' => true])->save();

    return $admin;
}

it('keeps the old number until the admin approves', function () {
    $user = phoneUser(['phone' => '01711111111']);

    $this->actingAs($user)->post('/profile/phone', ['phone' => '+880 1722-222222'])->assertRedirect(route('profile.edit'));
    expect($user->fresh()->phone)->toBe('01711111111');
    $this->get('/profile')->assertOk()->assertSee('01722222222');

    $request = PhoneRequest::sole();
    $this->actingAs(phoneAdmin())->get('/phone-review')->assertOk()->assertSee('01722222222');
    $this->post("/phone-review/{$request->id}/approve")->assertSessionHas('status');

    expect($user->fresh()->phone)->toBe('01722222222')
        ->and($user->fresh()->isVerified())->toBeFalse()
        ->and($request->fresh()->status)->toBe('approved');
});

it('leaves the number alone when rejected', function () {
    $user = phoneUser();
    $this->actingAs($user)->post('/profile/phone', ['phone' => '01733333333']);
    $request = PhoneRequest::sole();

    $this->actingAs(phoneAdmin())->post("/phone-review/{$request->id}/reject", ['reason' => 'Wrong number']);
    $this->post("/phone-review/{$request->id}/approve")->assertSessionHas('error');

    expect($user->fresh()->phone)->toBeNull();
    $this->actingAs($user)->get('/profile')->assertSee('Wrong number');
});

it('keeps one waiting request and refuses a taken number', function () {
    phoneUser(['phone' => '01744444444']);
    $user = phoneUser();

    $this->actingAs($user)->post('/profile/phone', ['phone' => '01744444444'])->assertSessionHasErrors('phone');
    $this->post('/profile/phone', ['phone' => '01755555555']);
    $this->post('/profile/phone', ['phone' => '01766666666']);

    expect(PhoneRequest::count())->toBe(1)->and(PhoneRequest::sole()->phone)->toBe('01766666666');
});

it('lets only an admin review', function () {
    $user = phoneUser();
    $this->actingAs($user)->post('/profile/phone', ['phone' => '01777777777']);

    $this->get('/phone-review')->assertNotFound();
    $this->post('/phone-review/'.PhoneRequest::sole()->id.'/approve')->assertNotFound();
    expect($user->fresh()->phone)->toBeNull();
});
