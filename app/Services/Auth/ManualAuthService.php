<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Sign-up and login with email or username and a password (beside Google login).
 * The email of a manual account is NOT verified (no mail sending yet): see GoogleLoginService for how that is kept safe.
 */
class ManualAuthService
{
    /** After this many wrong tries for one name from one address, wait a minute. */
    private const MAX_TRIES = 5;

    /** @param array{name: string, username: string, email: string, phone: string, password: string} $data */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = new User;
            // forceFill on purpose: only these fields, never is_admin. The password is hashed by the model cast.
            $user->forceFill([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
            ])->save();
            app(\App\Services\Telegram\AdminAlerts::class)->signup($user, 'manual');

            return $user;
        });
    }

    /** Log in with an email or a username. Returns false for a wrong name or password. */
    public function attempt(string $identifier, string $password, bool $remember, string $ip): bool
    {
        $id = mb_strtolower(trim($identifier));
        $key = 'login:'.$id.'|'.$ip;

        if (RateLimiter::tooManyAttempts($key, self::MAX_TRIES)) {
            throw ValidationException::withMessages([
                'identifier' => __('account.too_many', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $field = str_contains($id, '@') ? 'email' : 'username';

        if (Auth::attempt([$field => $id, 'password' => $password], $remember)) {
            RateLimiter::clear($key);

            return true;
        }

        RateLimiter::hit($key, 60);

        return false;
    }
}
