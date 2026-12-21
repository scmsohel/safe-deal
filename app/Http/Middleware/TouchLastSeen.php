<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Remembers when a signed-in person was last active (at most one write a minute). */
class TouchLastSeen
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // After the request, so a person who just signed up or logged in is counted too.
        $user = $request->user();

        if ($user && (! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinute()))) {
            // Plain query on purpose: it must not change updated_at.
            User::whereKey($user->id)->update(['last_seen_at' => now()]);
            $user->last_seen_at = now();
        }

        return $response;
    }
}
