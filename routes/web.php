<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Language switch: remembers the choice in the session and in a cookie for one year.
Route::get('/lang/{locale}', function (Request $request, string $locale) {
    abort_unless(array_key_exists($locale, config('safedeal.locales')), 404);

    $request->session()->put('locale', $locale);

    return redirect()->back(fallback: '/')
        ->withCookie(cookie('locale', $locale, 60 * 24 * 365));
})->name('lang');
