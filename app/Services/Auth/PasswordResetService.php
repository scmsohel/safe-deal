<?php

namespace App\Services\Auth;

use App\Mail\PasswordResetCode;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Forgot password: a 6-digit code goes to the account's email, then the person sets a new password.
 * Whoever can read that email owns the account, so a successful reset also marks the email as verified.
 */
class PasswordResetService
{
    public const CODE_MINUTES = 15;

    /** Wrong tries allowed for one code. */
    public const MAX_TRIES = 5;

    /**
     * Send a code. Says nothing about whether the email has an account (the page shows the same text either way).
     * One code a minute and five an hour per email, so nobody can flood somebody's inbox.
     */
    public function sendCode(string $email): void
    {
        $email = strtolower(trim($email));
        $user = User::where('email', $email)->first();
        if (! $user) {
            return;
        }

        $minute = 'reset-send:'.$email;
        $hour = 'reset-hour:'.$email;
        if (RateLimiter::tooManyAttempts($minute, 1) || RateLimiter::tooManyAttempts($hour, 5)) {
            return;
        }
        RateLimiter::hit($minute, 60);
        RateLimiter::hit($hour, 3600);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // A new code replaces the old one.
        DB::table('password_reset_codes')->updateOrInsert(
            ['user_id' => $user->id],
            ['code_hash' => Hash::make($code), 'attempts' => 0, 'expires_at' => now()->addMinutes(self::CODE_MINUTES), 'created_at' => now()],
        );

        // A broken mail server must not show the visitor an error page (that would also reveal that the email exists).
        // rescue() writes the problem to the log.
        rescue(fn () => Mail::to($user->email)->send(new PasswordResetCode($code, (string) $user->name, self::CODE_MINUTES)));
    }

    /** Check the code and set the new password. False for a wrong, used or expired code. */
    public function reset(string $email, string $code, string $newPassword): bool
    {
        return DB::transaction(function () use ($email, $code, $newPassword) {
            $user = User::where('email', strtolower(trim($email)))->first();
            if (! $user) {
                return false;
            }

            $row = DB::table('password_reset_codes')->where('user_id', $user->id)->lockForUpdate()->first();
            if (! $row) {
                return false;
            }

            if (Carbon::parse($row->expires_at)->isPast() || $row->attempts >= self::MAX_TRIES) {
                DB::table('password_reset_codes')->where('id', $row->id)->delete();

                return false;
            }

            if (! Hash::check($code, $row->code_hash)) {
                if ($row->attempts + 1 >= self::MAX_TRIES) {
                    DB::table('password_reset_codes')->where('id', $row->id)->delete();
                } else {
                    DB::table('password_reset_codes')->where('id', $row->id)->increment('attempts');
                }

                return false;
            }

            $user->password = $newPassword;
            $user->email_verified_at ??= now();
            // Ends every "keep me logged in" cookie that was made with the old password.
            $user->setRememberToken(Str::random(60));
            $user->save();

            DB::table('password_reset_codes')->where('id', $row->id)->delete();

            return true;
        });
    }
}
