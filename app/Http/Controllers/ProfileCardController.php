<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Response;

/** The public profile card. Anyone with the link (or the QR code) can open it, so it shows only what the card shows. */
class ProfileCardController extends Controller
{
    public function __invoke(string $username): Response
    {
        $user = User::query()
            ->where('username', $username)
            ->whereNotNull('profile_completed_at')
            ->whereNull('blocked_at')
            ->firstOrFail();

        return response()
            ->view('profile.card', ['person' => $user])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
