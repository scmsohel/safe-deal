<?php

use App\Enums\DealState;
use App\Models\KycSubmission;
use App\Services\Telegram\AdminAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function tg4(): void
{
    config(['services.telegram.token' => '123456:SECRET_TOKEN', 'services.telegram.admin_chat_id' => '99887766']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
}

function tg4Texts(): string
{
    return collect(Http::recorded())->map(fn ($p) => $p[0]->data()['text'] ?? '')->implode("\n---\n");
}

it('tells the admin when the site breaks, once per problem, without the query string', function () {
    tg4();
    Route::get('/boom-test', fn () => throw new RuntimeException('Something broke'));

    $this->get('/boom-test?secret=abc123')->assertStatus(500);
    $this->get('/boom-test?secret=abc123')->assertStatus(500);

    $all = tg4Texts();
    expect($all)->toContain('সাইটে সমস্যা')->toContain('Something broke')->not->toContain('abc123')
        ->and(substr_count($all, 'সাইটে সমস্যা'))->toBe(1);
});

it('warns about a nearly full disk only once a day', function () {
    tg4();
    config(['safedeal.alert_disk_percent' => 0]);

    Artisan::call('safedeal:check-disk');
    Artisan::call('safedeal:check-disk');

    expect(substr_count(tg4Texts(), 'ডিস্ক প্রায় ভরে'))->toBe(1);
});

it('sends a free text from a script, with HTML escaped', function () {
    tg4();
    Artisan::call('safedeal:telegram-notify', ['message' => 'Backup <failed>']);

    expect(tg4Texts())->toContain('Backup &lt;failed&gt;');
});

it('sends the daily summary with real counts', function () {
    dealIn(DealState::Verify);
    tg4();
    Artisan::call('safedeal:daily-summary');

    expect(tg4Texts())->toContain('আজকের সারসংক্ষেপ')->toContain('পেমেন্ট যাচাইয়ের অপেক্ষায়: 1');
});

it('marks a big payment', function () {
    $buyer = person();
    $deal = svc()->accept(svc()->create(person(), 'seller', sellerTerms() + []), $buyer);
    config(['safedeal.alert_big_amount' => 1]);
    tg4();
    svc()->submitPayment($deal, $buyer, 'bkash', '01712345678', 'BIG123ABC');

    expect(tg4Texts())->toContain('বড় অঙ্কের লেনদেন');
});

it('tells the admin about a 1 or 2 star rating but not about a 5 star one', function () {
    [$deal, $buyer, $seller] = dealIn(DealState::Done);
    tg4();
    svc()->rate($deal, $buyer, 2, 'Slow <i>seller</i>');
    svc()->rate($deal->fresh(), $seller, 5, 'Great');

    $all = tg4Texts();
    expect($all)->toContain('কম রেটিং')->toContain('Slow &lt;i&gt;seller&lt;/i&gt;')->not->toContain('Great');
});

it('tells the admin when someone uses a TrxID that was used before', function () {
    [$deal] = dealIn(DealState::Verify);
    $other = svc()->accept(svc()->create(person(), 'seller', sellerTerms()), $buyer = person());
    $used = App\Models\Payment::first()->trx_id;
    tg4();

    expect(fn () => svc()->submitPayment($other, $buyer, 'bkash', '01712345678', $used))->toThrow(App\Exceptions\DealException::class);
    expect(tg4Texts())->toContain('আগে ব্যবহার করা TrxID');
});

it('tells the admin about a NID used by another account, without the number', function () {
    Storage::fake('local');
    $a = kycUser();
    sendKyc($a);
    $b = kycUser(['email' => 'b@example.com', 'username' => 'second_b', 'phone' => '01899999999']);
    tg4();
    sendKyc($b);

    $all = tg4Texts();
    expect($all)->toContain('অন্য অ্যাকাউন্টের NID')->and(preg_match('/\d{10,17}/', $all))->toBe(0);
});
