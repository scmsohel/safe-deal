<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Real-time channels (Laravel Reverb). Safe to keep even when Reverb is not installed.
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['middleware' => ['web', 'auth']])
    ->withMiddleware(function (Middleware $middleware): void {
        // The site sits behind a reverse proxy or a Cloudflare Tunnel: trust it so https links are built correctly.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'profile.complete' => \App\Http\Middleware\EnsureProfileComplete::class,
        ]);

        // Telegram cannot send a CSRF token; the webhook has its own two secrets.
        $middleware->preventRequestForgery(except: ['telegram/webhook/*']);

        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\TouchLastSeen::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Never put the NID number back into the form after an error (it would sit in the session).
        $exceptions->dontFlash(['nid_number']);
        // Tell the admin on Telegram when the site breaks (same problem: once per 15 minutes; never fails the request).
        $exceptions->report(function (\Throwable $e) {
            try {
                app(\App\Services\Telegram\AdminAlerts::class)->serverError($e, request()->path());
            } catch (\Throwable) {
            }
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
