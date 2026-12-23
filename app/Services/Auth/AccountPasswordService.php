<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Set or change the password from inside the account.
 * Someone who only used Google has no password: they may set one without a current password (they are logged in).
 * Someone who has one must give the current one, with a limit on wrong tries.
 */
class AccountPasswordService
{
    /** @return 'ok'|'wrong_current'|'too_many' */
    public function change(User $user, ?string $current, string $new, string $ip): string
    {
        if ($user->password !== null) {
            $key = 'pw-change:'.$user->id.'|'.$ip;
            if (RateLimiter::tooManyAttempts($key, 5)) {
                return 'too_many';
            }
            if ($current === null || ! Hash::check($current, $user->password)) {
                RateLimiter::hit($key, 60);

                return 'wrong_current';
            }
            RateLimiter::clear($key);
        }

        // The password is hashed by the model cast. A new remember token ends "remember me" on other devices.
        $user->forceFill(['password' => $new, 'remember_token' => Str::random(60)])->save();

        return 'ok';
    }
}
