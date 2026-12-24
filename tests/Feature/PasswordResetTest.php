<?php

use App\Mail\PasswordResetCode;
use App\Models\User;
use App\Services\Auth\GoogleLoginService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Socialite\Two\User as GoogleUser;

uses(RefreshDatabase::class);

function resetUser(array $over = []): User
{
    return User::factory()->create(array_merge(['username' => 'rahim_01', 'email' => 'rahim@example.com', 'password' => 'old-password-1'], $over));
}

/** Ask for a code and return it (read from the mail that was sent). */
function askCode(string $email = 'rahim@example.com'): string
{
    test()->post('/forgot-password', ['email' => $email])->assertRedirect(route('password.reset'));

    $code = null;
    Mail::assertSent(PasswordResetCode::class, function (PasswordResetCode $m) use (&$code, $email) {
        $code = $m->code;

        return $m->hasTo($email);
    });

    return (string) $code;
}

function submitReset(string $code, array $over = [])
{
    return test()->post('/reset-password', array_merge([
        'email' => 'rahim@example.com', 'code' => $code,
        'password' => 'new-password-9', 'password_confirmation' => 'new-password-9',
    ], $over));
}

beforeEach(fn () => Mail::fake());

it('shows the forgot-password page and links to it from the login page', function () {
    $this->withoutVite()->get('/forgot-password')->assertOk()->assertSee('name="email"', false);
    $this->withoutVite()->get('/login')->assertOk()->assertSee(route('password.request'), false);
    $this->withoutVite()->get('/reset-password')->assertOk()->assertSee('name="code"', false);
});

it('mails a 6-digit code to an account email and says the same for an unknown email', function () {
    resetUser();

    $code = askCode();
    expect($code)->toMatch('/^\d{6}$/');
    // The code is stored only as a hash.
    expect(DB::table('password_reset_codes')->value('code_hash'))->not->toBe($code);

    $known = $this->post('/forgot-password', ['email' => 'rahim@example.com']);
    $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.com']);
    $known->assertSessionHas('status', __('account.reset_sent'));
    $unknown->assertSessionHas('status', __('account.reset_sent'));
    expect($unknown->headers->get('Location'))->toBe($known->headers->get('Location'));
    Mail::assertNotSent(PasswordResetCode::class, fn ($m) => $m->hasTo('nobody@example.com'));
});

it('sends at most one code a minute to the same email', function () {
    resetUser();
    $this->post('/forgot-password', ['email' => 'rahim@example.com']);
    $this->post('/forgot-password', ['email' => 'RAHIM@example.com']);

    Mail::assertSent(PasswordResetCode::class, 1);
});

it('sets a new password with the right code, then the old password stops and the new one works', function () {
    resetUser();
    $code = askCode();

    submitReset($code)->assertRedirect(route('login'))->assertSessionHas('status', __('account.reset_done'));

    $user = User::first();
    expect(Hash::check('new-password-9', $user->password))->toBeTrue()
        ->and(Hash::check('old-password-1', $user->password))->toBeFalse()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(DB::table('password_reset_codes')->count())->toBe(0);

    $this->post('/login', ['identifier' => 'rahim_01', 'password' => 'old-password-1'])->assertSessionHasErrors('identifier');
    $this->post('/login', ['identifier' => 'rahim_01', 'password' => 'new-password-9'])->assertRedirect(route('dashboard'));

    // A code works once.
    $this->post('/logout');
    submitReset($code, ['password' => 'third-password-3', 'password_confirmation' => 'third-password-3'])->assertSessionHasErrors('code');
    expect(Hash::check('new-password-9', User::first()->password))->toBeTrue();
});

it('accepts Bangla digits and spaces in the code', function () {
    resetUser();
    $code = askCode();
    $bangla = strtr($code, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);

    submitReset(' '.$bangla.' ')->assertSessionHasNoErrors()->assertRedirect(route('login'));
});

it('keeps the password when the code is wrong, and kills the code after 5 wrong tries', function () {
    resetUser();
    $code = askCode();
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $i) {
        submitReset($wrong)->assertSessionHasErrors(['code' => __('account.reset_bad_code')]);
    }
    // Even the right code is dead now.
    submitReset($code)->assertSessionHasErrors('code');
    expect(Hash::check('old-password-1', User::first()->password))->toBeTrue();
});

it('does not accept an expired code', function () {
    resetUser();
    $code = askCode();

    $this->travel(16)->minutes();
    submitReset($code)->assertSessionHasErrors('code');
    expect(Hash::check('old-password-1', User::first()->password))->toBeTrue();
});

it('lets a new code replace the old one', function () {
    resetUser();
    $first = askCode();

    RateLimiter::clear('reset-send:rahim@example.com');
    Mail::fake();
    $second = askCode();

    if ($first !== $second) {
        submitReset($first)->assertSessionHasErrors('code');
    }
    submitReset($second)->assertRedirect(route('login'));
});

it('does not take a code meant for another email', function () {
    resetUser();
    resetUser(['username' => 'other_01', 'email' => 'other@example.com', 'password' => 'other-password-1']);
    $code = askCode('rahim@example.com');

    submitReset($code, ['email' => 'other@example.com'])->assertSessionHasErrors('code');
    expect(Hash::check('other-password-1', User::firstWhere('username', 'other_01')->password))->toBeTrue();
});

it('checks the new password: 8 characters and typed twice', function (array $over, string $field) {
    resetUser();
    $code = askCode();

    submitReset($code, $over)->assertSessionHasErrors($field);
    expect(Hash::check('old-password-1', User::first()->password))->toBeTrue();
})->with([
    'too short' => [['password' => 'abc123', 'password_confirmation' => 'abc123'], 'password'],
    'not the same' => [['password_confirmation' => 'different-pass-1'], 'password'],
    'code with 5 digits' => [['code' => '12345'], 'code'],
]);

it('lets a Google-only account set a password with the emailed code', function () {
    resetUser(['password' => null, 'google_id' => 'g-1']);
    $code = askCode();

    submitReset($code)->assertRedirect(route('login'));
    $this->post('/login', ['identifier' => 'rahim@example.com', 'password' => 'new-password-9'])->assertRedirect(route('dashboard'));
});

it('marks the email as verified, so a later Google login does not remove the password', function () {
    // Sign-up with an email that is not verified, then the real reset through the emailed code.
    resetUser(['email_verified_at' => null]);
    submitReset(askCode());

    $google = (new GoogleUser)->map(['id' => 'g-2', 'name' => 'Rahim', 'email' => 'rahim@example.com', 'avatar' => null]);
    $user = app(GoogleLoginService::class)->findOrCreate($google);

    expect($user->password)->not->toBeNull();
});

it('ends the keep-me-logged-in cookies of the old password', function () {
    $user = resetUser();
    $before = $user->remember_token;

    submitReset(askCode());

    expect(User::first()->remember_token)->not->toBe($before)->and(User::first()->remember_token)->not->toBeNull();
});

it('does not show an error page when the mail server is down', function () {
    resetUser();
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP is down'));

    $this->post('/forgot-password', ['email' => 'rahim@example.com'])->assertRedirect(route('password.reset'))->assertSessionHasNoErrors();
});

it('sends a designed email that shows the code and has no links', function () {
    $mail = new PasswordResetCode('519740', 'Rahim <b>', 15);

    $mail->assertSeeInHtml('519740')
        ->assertSeeInHtml('Rahim <b>')
        ->assertSeeInHtml(__('account.mail_title'))
        ->assertDontSeeInHtml('<a ', false)
        ->assertSeeInText('519740');
});
