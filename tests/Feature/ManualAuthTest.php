<?php

use App\Models\User;
use App\Services\Auth\GoogleLoginService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Socialite\Two\User as GoogleUser;

uses(RefreshDatabase::class);

function signup(array $over = []): array
{
    return array_merge([
        'name' => 'Rahim Uddin', 'username' => 'rahim_01', 'email' => 'Rahim@Example.com',
        'phone' => '01712345678', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
    ], $over);
}

it('shows the login and sign-up pages to guests in both languages', function () {
    $this->withoutVite()->get('/login')->assertOk()->assertSee(__('account.identifier', [], 'bn'));
    $this->withoutVite()->get('/register')->assertOk()->assertSee('name="phone"', false);
    $this->withoutVite()->withSession(['locale' => 'en'])->get('/register')->assertOk()->assertSee(__('account.register_title', [], 'en'));
});

it('sends guests to the login page, and logged-in people away from it', function () {
    $this->get('/deals')->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get('/login')->assertRedirect();
});

it('creates an account with name, username, email, phone and password, logs in and goes to the profile', function () {
    $this->post('/register', signup())->assertRedirect(route('profile.edit'));

    $user = User::firstWhere('username', 'rahim_01');
    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Rahim Uddin')
        ->and($user->email)->toBe('rahim@example.com')
        ->and($user->phone)->toBe('01712345678')
        ->and($user->password)->not->toBe('secret-pass-1')
        ->and(Hash::check('secret-pass-1', $user->password))->toBeTrue()
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->phone_verified_at)->toBeNull()
        ->and((bool) $user->is_admin)->toBeFalse()
        ->and($user->profile_completed_at)->toBeNull();
    $this->assertAuthenticatedAs($user);

    // The rest of the site waits for the profile (district, payout number, rules).
    $this->get('/deals')->assertRedirect(route('profile.edit'));
});

it('cleans the phone number: Bangla digits, spaces, dashes and +88', function (string $typed) {
    $this->post('/register', signup(['phone' => $typed]))->assertSessionHasNoErrors();

    expect(User::first()->phone)->toBe('01712345678');
})->with(['plain' => '01712345678', 'with spaces and dash' => '01712 345-678', 'plus 88' => '+8801712345678', 'bangla digits' => '০১৭১২৩৪৫৬৭৮']);

it('never lets sign-up make an admin or set other fields', function () {
    $this->post('/register', signup(['is_admin' => '1', 'blocked_at' => now()->toDateTimeString(), 'phone_verified_at' => now()->toDateTimeString()]))
        ->assertSessionHasNoErrors();

    $user = User::first();
    expect((bool) $user->is_admin)->toBeFalse()->and($user->blocked_at)->toBeNull()->and($user->phone_verified_at)->toBeNull();
});

it('rejects bad sign-up input', function (string $field, mixed $value) {
    $this->post('/register', signup([$field => $value]))->assertSessionHasErrors($field);
    expect(User::count())->toBe(0);
})->with([
    'no name' => ['name', ''],
    'short username' => ['username', 'ab'],
    'username starting with a number' => ['username', '1rahim'],
    'reserved username' => ['username', 'Admin'],
    'bad email' => ['email', 'not-an-email'],
    'short phone' => ['phone', '0171234'],
    'phone not starting 01[3-9]' => ['phone', '01212345678'],
    'short password' => ['password', 'abc123'],
]);

it('asks for the password twice', function () {
    $this->post('/register', signup(['password_confirmation' => 'different-one']))->assertSessionHasErrors('password');
    expect(User::count())->toBe(0);
});

it('does not allow the same username, email or phone twice', function (string $field, mixed $value) {
    User::factory()->create(['username' => 'taken_one', 'email' => 'taken@example.com', 'phone' => '01811111111']);

    $this->post('/register', signup(['username' => 'rahim_01', 'email' => 'new@example.com', 'phone' => '01712345678', $field => $value]))
        ->assertSessionHasErrors($field);
    expect(User::count())->toBe(1);
})->with([
    'username' => ['username', 'taken_one'],
    'username in capitals' => ['username', 'TAKEN_ONE'],
    'email' => ['email', 'Taken@Example.com'],
    'phone' => ['phone', '+8801811111111'],
]);

it('logs in with the email or the username, in any letter case', function (string $who) {
    $this->post('/register', signup());
    $this->post('/logout');
    $this->assertGuest();

    $this->post('/login', ['identifier' => $who, 'password' => 'secret-pass-1'])->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();
})->with(['email' => 'rahim@example.com', 'email in capitals' => 'RAHIM@EXAMPLE.COM', 'username' => 'rahim_01', 'username with spaces' => ' Rahim_01 ']);

it('goes back to the page the person wanted before logging in', function () {
    $this->post('/register', signup());
    $this->post('/logout');

    $this->get('/profile')->assertRedirect(route('login'));
    $this->post('/login', ['identifier' => 'rahim_01', 'password' => 'secret-pass-1'])->assertRedirect(route('profile.edit'));
});

it('answers a wrong password and an unknown name with the same message', function () {
    $this->post('/register', signup());
    $this->post('/logout');

    $a = $this->from('/login')->post('/login', ['identifier' => 'rahim_01', 'password' => 'wrong-pass-1']);
    $b = $this->from('/login')->post('/login', ['identifier' => 'nobody', 'password' => 'wrong-pass-1']);

    $a->assertRedirect('/login')->assertSessionHasErrors(['identifier' => __('account.login_wrong')]);
    $b->assertRedirect('/login')->assertSessionHasErrors(['identifier' => __('account.login_wrong')]);
    $this->assertGuest();
});

it('keeps a Google-only account (no password) from logging in with a password', function () {
    User::factory()->create(['username' => 'gonly', 'email' => 'g@example.com', 'password' => null, 'google_id' => 'g-9']);

    $this->post('/login', ['identifier' => 'gonly', 'password' => ''])->assertSessionHasErrors('password');
    $this->post('/login', ['identifier' => 'g@example.com', 'password' => 'anything-here'])->assertSessionHasErrors('identifier');
    $this->assertGuest();
});

it('stops guessing: after 5 wrong tries even the right password waits a minute', function () {
    $this->post('/register', signup());
    $this->post('/logout');
    RateLimiter::clear('login:rahim_01|127.0.0.1');

    foreach (range(1, 5) as $i) {
        $this->post('/login', ['identifier' => 'rahim_01', 'password' => "wrong-pass-$i"]);
    }
    $this->post('/login', ['identifier' => 'rahim_01', 'password' => 'secret-pass-1'])->assertSessionHasErrors('identifier');
    $this->assertGuest();
});

it('updates the last seen time of a person who logs in and uses the site', function () {
    $this->post('/register', signup());
    expect(User::first()->last_seen_at)->not->toBeNull();
});

it('does not let an email squatter keep the password when the real owner logs in with Google', function () {
    // Somebody signs up with an email that is not theirs. Email is not verified.
    $this->post('/register', signup(['email' => 'victim@example.com']));
    $this->post('/logout');
    expect(User::first()->password)->not->toBeNull();

    $google = (new GoogleUser)->map(['id' => 'g-victim', 'name' => 'Real Owner', 'email' => 'victim@example.com', 'avatar' => null]);
    $user = app(GoogleLoginService::class)->findOrCreate($google);

    expect($user->id)->toBe(User::first()->id)
        ->and($user->google_id)->toBe('g-victim')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->password)->toBeNull();

    $this->post('/login', ['identifier' => 'victim@example.com', 'password' => 'secret-pass-1'])->assertSessionHasErrors('identifier');
    $this->assertGuest();
});

it('fills the payout number box with the phone number as a first guess', function () {
    $this->post('/register', signup());

    $this->withoutVite()->get('/profile')->assertOk()->assertSee('value="01712345678"', false);
});
