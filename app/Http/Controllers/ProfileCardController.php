<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Http\Response;

/** A member's profile card. Any logged-in member with the link (or the QR code) can open it, so it shows only what the card shows. */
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
            ->view('profile.card', [
                'person' => $user,
                'sold' => Deal::where('state', 'done')->where('seller_id', $user->id)->count(),
                'bought' => Deal::where('state', 'done')->where('buyer_id', $user->id)->count(),
                'reviewCount' => Rating::where('ratee_id', $user->id)->whereNull('hidden_at')->count(),
                // Hidden reviews (taken down by the admin) never show.
                'reviews' => Rating::with('rater')->where('ratee_id', $user->id)->whereNull('hidden_at')->latest('id')->limit(30)->get(),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
