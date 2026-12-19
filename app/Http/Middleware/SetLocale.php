<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Pick the language: the visitor's choice (session or cookie), else the site default.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = array_keys(config('safedeal.locales'));

        $locale = $request->session()->get('locale') ?? $request->cookie('locale');

        if (! is_string($locale) || ! in_array($locale, $allowed, true)) {
            $locale = config('safedeal.default_locale');
        }

        App::setLocale($locale);

        return $next($request);
    }
}
