<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileComplete
{
    /**
     * Logged-in users must finish their profile before using the rest of the site.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->profile_completed_at) {
            return redirect()->route('profile.edit');
        }

        return $next($request);
    }
}
