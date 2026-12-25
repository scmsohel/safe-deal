<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class GoogleLoginService
{
    /**
     * Find the account for a Google sign-in, or create it.
     * 1. Same Google id: that account.
     * 2. Same email (Google verifies it): link Google to the existing account.
     * 3. Otherwise: a new account.
     */
    public function findOrCreate(SocialiteUser $google): User
    {
        return DB::transaction(function () use ($google) {
            $email = strtolower((string) $google->getEmail());

            $user = User::where('google_id', $google->getId())->first()
                ?? User::where('email', $email)->first();

            if (! $user) {
                app(\App\Services\Settings\Maintenance::class)->assertOpen('signups');
                $user = new User;
                $user->email = $email;
                $user->name = $google->getName() ?: strstr($email, '@', true);
            }

            // A manual account's email is not verified. If somebody signed up with an email that is not theirs,
            // the real owner can still log in with Google, and the password the squatter chose must stop working.
            // (Admins are made by the owner with a command, so they keep their password.)
            if ($user->exists && $user->email_verified_at === null && $user->password !== null && ! $user->is_admin) {
                $user->password = null;
                $user->setRememberToken(null);
            }

            $isNew = ! $user->exists;
            $user->forceFill([
                'google_id' => $google->getId(),
                'avatar_url' => $google->getAvatar() ?: $user->avatar_url,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
            if ($isNew) {
                app(\App\Services\Telegram\AdminAlerts::class)->signup($user, 'google');
            }

            return $user;
        });
    }
}
