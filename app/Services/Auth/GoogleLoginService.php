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
                $user = new User;
                $user->email = $email;
                $user->name = $google->getName() ?: strstr($email, '@', true);
            }

            $user->forceFill([
                'google_id' => $google->getId(),
                'avatar_url' => $google->getAvatar() ?: $user->avatar_url,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            return $user;
        });
    }
}
