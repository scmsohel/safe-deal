<?php

use App\Models\User;
use App\Services\Auth\GoogleLoginService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

uses(RefreshDatabase::class);

function fakeGoogleUser(string $id = 'g-1', string $email = 'Rahim@Example.com', string $name = 'Rahim'): GoogleUser
{
    return (new GoogleUser)->map([
        'id' => $id, 'name' => $name, 'email' => $email, 'avatar' => 'https://example.com/a.png',
    ]);
}

it('creates a new account on first Google login', function () {
    $user = app(GoogleLoginService::class)->findOrCreate(fakeGoogleUser());

    expect($user->email)->toBe('rahim@example.com')
        ->and($user->google_id)->toBe('g-1')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->password)->toBeNull()
        ->and((bool) $user->is_admin)->toBeFalse()
        ->and(User::count())->toBe(1);
});

it('reuses the same account on the next login', function () {
    $service = app(GoogleLoginService::class);
    $first = $service->findOrCreate(fakeGoogleUser());
    $second = $service->findOrCreate(fakeGoogleUser());

    expect($second->id)->toBe($first->id)->and(User::count())->toBe(1);
});

it('links Google to an existing account with the same email and keeps admin rights', function () {
    $admin = new User;
    $admin->forceFill(['name' => 'Owner', 'email' => 'rahim@example.com', 'password' => 'secret123', 'is_admin' => true])->save();

    $user = app(GoogleLoginService::class)->findOrCreate(fakeGoogleUser());

    expect($user->id)->toBe($admin->id)
        ->and($user->google_id)->toBe('g-1')
        ->and((bool) $user->is_admin)->toBeTrue()
        ->and(User::count())->toBe(1);
});

it('logs the user in after Google calls back', function () {
    Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
    Socialite::shouldReceive('user')->andReturn(fakeGoogleUser());

    $this->get('/auth/google/callback')->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
});

it('shows an error and stays logged out when Google fails', function () {
    Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
    Socialite::shouldReceive('user')->andThrow(new RuntimeException('bad state'));

    $this->get('/auth/google/callback')->assertRedirect(route('home'))->assertSessionHas('error');

    $this->assertGuest();
});

it('sends the visitor to Google when login is set up', function () {
    config([
        'services.google.client_id' => 'id',
        'services.google.client_secret' => 'secret',
        'services.google.redirect' => 'https://example.com/auth/google/callback',
    ]);

    $this->get('/auth/google')->assertRedirectContains('accounts.google.com');
});

it('hides the login route until Google is configured', function () {
    config(['services.google.client_id' => null]);

    $this->get('/auth/google')->assertNotFound();
});

it('keeps the dashboard for logged-in users only', function () {
    $this->get('/dashboard')->assertRedirect();

    $user = app(GoogleLoginService::class)->findOrCreate(fakeGoogleUser());
    $user->forceFill(['profile_completed_at' => now()])->save();
    $this->actingAs($user)->withoutVite()->get('/dashboard')->assertOk()->assertSee('Rahim');
});
