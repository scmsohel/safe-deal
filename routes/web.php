<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\ProfileController;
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

// Google login
Route::middleware('guest')->group(function () {
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('login');
});
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
Route::post('/logout', [GoogleController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('profile.complete')->group(function () {
        Route::view('/dashboard', 'account.dashboard')->name('dashboard');
    });
});
