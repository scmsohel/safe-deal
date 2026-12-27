<?php

use App\Http\Controllers\AccountPasswordController;
use App\Http\Controllers\KycController;
use App\Http\Controllers\KycReviewController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\ManualAuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DealController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PhoneReviewController;
use App\Http\Controllers\ProfileCardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Language switch: remembers the choice in the session and in a cookie for one year.
// The bell asks for the current notices every few seconds, so news shows without a page refresh.
Route::get('/notices', fn (\App\Services\Notices\NoticeService $n) => response()->json($n->items(auth()->user()))->header('Cache-Control', 'no-store'))
    ->middleware('throttle:60,1')->name('notices.list');

// "Clear all": hides this member's own deal news. Messages from the admin and the maintenance notice stay.
// The browser says which news it has just popped up, so the same news never pops again, on any device.
Route::post('/notices/popped', function (\Illuminate\Http\Request $request) {
    $keys = $request->validate(['keys' => ['required', 'array', 'max:20'], 'keys.*' => ['required', 'string', 'regex:/^d-\d+-(i|\d+)$/']])['keys'];
    $user = $request->user();
    $user->forceFill(['popped_notices' => array_slice(array_values(array_unique(array_merge($user->popped_notices ?? [], $keys))), -60)])->save();

    return response()->noContent();
})->middleware(['auth', 'throttle:30,1'])->name('notices.popped');

Route::post('/notices/clear', function (\App\Services\Notices\NoticeService $n) {
    auth()->user()->forceFill(['notices_cleared_at' => now()])->save();

    return response()->json($n->items(auth()->user()));
})->middleware(['auth', 'throttle:20,1'])->name('notices.clear');

// Live chat of the help bot (visitors need no account; each chat is protected by its own secret token).
Route::post('/support/send', [\App\Http\Controllers\SupportChatController::class, 'send'])->middleware('throttle:20,1')->name('support.send');
Route::get('/support/poll', [\App\Http\Controllers\SupportChatController::class, 'poll'])->middleware('throttle:90,1')->name('support.poll');

// Telegram buttons and replies come here (secret in the address and in a header; see the controller).
Route::post('/telegram/webhook/{secret}', TelegramWebhookController::class)->middleware('throttle:120,1')->name('telegram.webhook');

Route::get('/lang/{locale}', function (Request $request, string $locale) {
    abort_unless(array_key_exists($locale, config('safedeal.locales')), 404);

    $request->session()->put('locale', $locale);

    return redirect()->back(fallback: '/')
        ->withCookie(cookie('locale', $locale, 60 * 24 * 365));
})->name('lang');

// Login and sign-up: email or username with a password, or Google.
Route::middleware('guest')->group(function () {
    Route::get('/login', [ManualAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [ManualAuthController::class, 'login'])->middleware('throttle:20,1')->name('login.attempt');
    Route::get('/register', [ManualAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [ManualAuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendCode'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
});
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
Route::post('/logout', [GoogleController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [AccountPasswordController::class, 'update'])->middleware('throttle:20,1')->name('profile.password');

    // Changing the mobile number is a request from the profile form; the admin approves it here.
    Route::get('/phone-review', [PhoneReviewController::class, 'index'])->name('phone.review');
    Route::post('/phone-review/{phoneRequest}/approve', [PhoneReviewController::class, 'approve'])->name('phone.review.approve');
    Route::post('/phone-review/{phoneRequest}/reject', [PhoneReviewController::class, 'reject'])->name('phone.review.reject');

    // Profile card, the address behind the QR code. Logged-in members only; a guest is sent to login and then back here.
    Route::get('/u/{username}', ProfileCardController::class)->middleware('throttle:60,1')->name('profile.card');

    // Identity check (KYC). Images are only ever served to an admin, one by one, through KycReviewController::image.
    Route::get('/verify', [KycController::class, 'show'])->name('kyc.show');
    Route::post('/verify', [KycController::class, 'submit'])->middleware('throttle:6,60')->name('kyc.submit');
    Route::get('/kyc-review', [KycReviewController::class, 'index'])->name('kyc.review');
    Route::get('/kyc-review/{submission}', [KycReviewController::class, 'show'])->name('kyc.review.show');
    Route::get('/kyc-review/{submission}/img/{which}', [KycReviewController::class, 'image'])->middleware('throttle:120,1')->name('kyc.review.image');
    Route::post('/kyc-review/{submission}/approve', [KycReviewController::class, 'approve'])->name('kyc.review.approve');
    Route::post('/kyc-review/{submission}/reject', [KycReviewController::class, 'reject'])->name('kyc.review.reject');

    Route::middleware('profile.complete')->group(function () {
        Route::view('/dashboard', 'account.dashboard')->name('dashboard');

        // Deals. {deal:code} is the random code in the invitation link, never the numeric id.
        Route::get('/deals', [DealController::class, 'index'])->name('deals.index');
        // Preview only, for the new deal form: what would this code take off? Nothing is used up.
        Route::get('/coupon-check', function (\Illuminate\Http\Request $request, \App\Services\Deals\CouponService $coupons, \App\Services\Settings\SettingsService $settings) {
            $amount = max(0, min((int) $request->query('amount'), 100_000_000));
            try {
                [, $off] = $coupons->quote($request->user(), substr((string) $request->query('code'), 0, 40), $amount, $settings->feeFor($amount));
            } catch (\App\Exceptions\DealException $e) {
                return response()->json(['off' => 0, 'error' => $e->userMessage()]);
            }

            return response()->json(['off' => $off, 'error' => null]);
        })->middleware('throttle:30,1')->name('coupon.check');
        Route::get('/users/search', [DealController::class, 'searchUsers'])->middleware('throttle:60,1')->name('users.search');
        Route::get('/deals/pulse', [DealController::class, 'indexPulse'])->middleware('throttle:60,1')->name('deals.pulse');
        Route::get('/deals/new', [DealController::class, 'create'])->name('deals.create');
        Route::post('/deals', [DealController::class, 'store'])->middleware('throttle:20,1')->name('deals.store');
        Route::get('/d/{deal:code}', [DealController::class, 'show'])->name('deals.show');
        Route::get('/d/{deal:code}/pulse', [DealController::class, 'pulse'])->middleware('throttle:60,1')->name('deals.deal-pulse');
        Route::get('/d/{deal:code}/edit', [DealController::class, 'edit'])->name('deals.edit');
        Route::put('/d/{deal:code}', [DealController::class, 'update'])->middleware('throttle:20,1')->name('deals.update');
        Route::get('/d/{deal:code}/messages', [DealController::class, 'messages'])->middleware('throttle:120,1')->name('deals.messages');
        Route::post('/d/{deal:code}/messages', [DealController::class, 'sendMessage'])->middleware('throttle:30,1')->name('deals.messages.send');
        Route::post('/d/{deal:code}/{action}', [DealController::class, 'act'])->middleware('throttle:60,1')->name('deals.act');
    });
});
