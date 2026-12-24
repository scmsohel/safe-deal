<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function validProfile(array $over = []): array
{
    return array_merge([
        'name' => 'Rahim Uddin',
        'username' => 'rahim_01',
        'district' => 'Dhaka',
        'phone' => '01912345678',
        'facebook_url' => 'https://facebook.com/rahim',
        'payout_method' => 'bkash',
        'payout_number' => '01712345678',
        'address' => 'Road 1, Mirpur', 'whatsapp' => '01712345678',
        'rules' => '1',
    ], $over);
}

function newUser(): User
{
    return User::factory()->create(['is_admin' => false]);
}

it('sends guests to login', function () {
    $this->get('/profile')->assertRedirect();
});

it('sends a user with an unfinished profile to the profile page', function () {
    $this->actingAs(newUser())->get('/dashboard')->assertRedirect(route('profile.edit'));
});

it('shows the profile form', function () {
    $this->actingAs(newUser())->withoutVite()->get('/profile')->assertOk()->assertSee('name="payout_number"', false);
});

it('saves a valid profile and opens the dashboard', function () {
    $user = newUser();

    $this->actingAs($user)->put('/profile', validProfile())->assertRedirect(route('dashboard'));

    $user->refresh();
    expect($user->username)->toBe('rahim_01')
        ->and($user->district)->toBe('Dhaka')
        ->and($user->payout_number)->toBe('01712345678')
        ->and($user->profile_completed_at)->not->toBeNull()
        ->and($user->rules_accepted_at)->not->toBeNull();

    $this->actingAs($user)->withoutVite()->get('/dashboard')->assertOk();
});

it('cleans spaces and dashes out of the payout number', function () {
    $user = newUser();

    $this->actingAs($user)->put('/profile', validProfile(['payout_number' => '01712-345 678', 'username' => ' Rahim_01 ']))
        ->assertSessionHasNoErrors();

    expect($user->refresh()->payout_number)->toBe('01712345678')->and($user->username)->toBe('rahim_01');
});

it('rejects bad input', function (string $field, mixed $value) {
    $this->actingAs(newUser())->put('/profile', validProfile([$field => $value]))->assertSessionHasErrors($field);
})->with([
    'short username' => ['username', 'ab'],
    'username starting with a number' => ['username', '1rahim'],
    'username with a space' => ['username', 'ra him'],
    'unknown district' => ['district', 'Atlantis'],
    'unknown payout method' => ['payout_method', 'paypal'],
    'short payout number' => ['payout_number', '0171234'],
    'not a mobile number' => ['payout_number', '02712345678'],
    'facebook link to another site' => ['facebook_url', 'https://example.com/rahim'],
    'rules not accepted' => ['rules', null],
    'empty name' => ['name', ''],
]);

it('does not allow a username that is already taken', function () {
    User::factory()->create(['username' => 'rahim_01']);

    $this->actingAs(newUser())->put('/profile', validProfile())->assertSessionHasErrors('username');
});

it('never makes the user an admin', function () {
    $user = newUser();

    $this->actingAs($user)->put('/profile', validProfile(['is_admin' => 1]))->assertSessionHasNoErrors();

    expect((bool) $user->refresh()->is_admin)->toBeFalse();
});

it('allows the facebook link to be empty', function () {
    $this->actingAs(newUser())->put('/profile', validProfile(['facebook_url' => null]))->assertSessionHasNoErrors();
});
