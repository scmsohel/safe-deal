<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

beforeEach(function () {
    RateLimiter::clear('pw-change:1|127.0.0.1');
});

it('lets a Google-only account set a password, then log in with username and password', function () {
    $user = User::factory()->create(['username' => 'googler_1', 'email' => 'g@example.com', 'password' => null, 'profile_completed_at' => now()]);

    $this->actingAs($user)->withoutVite()->get('/profile')->assertOk()->assertSee(trans('account.pw_title_set', [], 'bn'));

    $this->actingAs($user)->put('/profile/password', ['password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])
        ->assertRedirect(route('profile.edit'))->assertSessionHas('status');

    expect(Hash::check('brand-new-pass', $user->fresh()->password))->toBeTrue();

    auth()->logout();
    $this->post('/login', ['identifier' => 'googler_1', 'password' => 'brand-new-pass'])->assertRedirect();
    $this->assertAuthenticatedAs($user->fresh());
});

it('needs the current password to change an existing one', function () {
    $user = User::factory()->create(['username' => 'rahim_01', 'password' => 'old-password-1', 'profile_completed_at' => now()]);

    $this->actingAs($user)->put('/profile/password', ['current_password' => 'nope', 'password' => 'new-password-9', 'password_confirmation' => 'new-password-9'])
        ->assertSessionHasErrors('current_password', null, 'password');
    expect(Hash::check('old-password-1', $user->fresh()->password))->toBeTrue();

    $this->actingAs($user)->put('/profile/password', ['current_password' => 'old-password-1', 'password' => 'new-password-9', 'password_confirmation' => 'new-password-9'])
        ->assertSessionHasNoErrors();
    expect(Hash::check('new-password-9', $user->fresh()->password))->toBeTrue();
});

it('refuses a short or unconfirmed new password and stops after five wrong current passwords', function () {
    $user = User::factory()->create(['password' => 'old-password-1', 'profile_completed_at' => now()]);

    $this->actingAs($user)->put('/profile/password', ['current_password' => 'old-password-1', 'password' => 'short', 'password_confirmation' => 'short'])
        ->assertSessionHasErrors('password', null, 'password');
    $this->actingAs($user)->put('/profile/password', ['current_password' => 'old-password-1', 'password' => 'long-enough-1', 'password_confirmation' => 'different-1'])
        ->assertSessionHasErrors('password', null, 'password');

    foreach (range(1, 5) as $i) {
        $this->actingAs($user)->put('/profile/password', ['current_password' => 'bad'.$i, 'password' => 'new-password-9', 'password_confirmation' => 'new-password-9']);
    }
    $this->actingAs($user)->put('/profile/password', ['current_password' => 'old-password-1', 'password' => 'new-password-9', 'password_confirmation' => 'new-password-9'])
        ->assertSessionHasErrors('current_password', null, 'password');
    expect(Hash::check('old-password-1', $user->fresh()->password))->toBeTrue();
});

it('keeps guests out', function () {
    $this->put('/profile/password', ['password' => 'x'])->assertRedirect();
});
