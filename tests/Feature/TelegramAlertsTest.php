<?php

use App\Models\User;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function telegramOn(): void
{
    config(['services.telegram.token' => '123456:SECRET_TOKEN', 'services.telegram.admin_chat_id' => '99887766']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
}

it('does nothing and breaks nothing while the bot is not set up', function () {
    Http::fake();
    config(['services.telegram.token' => null, 'services.telegram.admin_chat_id' => null]);

    expect(svc()->create(person(), 'seller', sellerTerms())->amount)->toBe(500);
    Http::assertNothingSent();
});

it('tells the admin about a new deal, with the deal code and a link, and without the secret token in the text', function () {
    telegramOn();
    $deal = svc()->create(person(), 'seller', sellerTerms());

    Http::assertSent(function ($request) use ($deal) {
        $body = $request->data();

        return str_contains($request->url(), '/bot123456:SECRET_TOKEN/sendMessage')
            && $body['chat_id'] === '99887766'
            && $body['parse_mode'] === 'HTML'
            && str_contains($body['text'], $deal->code)
            && str_contains($body['text'], route('deals.show', $deal->code))
            && ! str_contains($body['text'], 'SECRET_TOKEN');
    });
});

it('tells the admin when a payment is sent and when it is rejected with the admin note, escaping HTML', function () {
    $buyer = person();
    $deal = svc()->accept(svc()->create(person(), 'seller', sellerTerms()), $buyer);
    telegramOn();

    svc()->submitPayment($deal, $buyer, 'bkash', '01712345678', 'TRX123ABC');
    Http::assertSent(fn ($r) => str_contains($r->data()['text'], 'আপনার কাজ আছে'));

    svc()->rejectPayment($deal->fresh(), admin(), 'No such <b>money</b> found');
    Http::assertSent(fn ($r) => str_contains($r->data()['text'], 'No such &lt;b&gt;money&lt;/b&gt; found'));
});

it('tells the admin about a new sign-up', function () {
    telegramOn();
    $this->post(route('register.store'), ['name' => 'Rahim', 'email' => 'r@example.com', 'phone' => '01712345678', 'username' => 'rahim_9', 'password' => 'rahim2026', 'password_confirmation' => 'rahim2026']);

    Http::assertSent(fn ($r) => str_contains($r->data()['text'], 'নতুন সাইন-আপ') && str_contains($r->data()['text'], '@rahim_9'));
});

it('never lets a Telegram failure break the action, and never logs the token', function () {
    config(['services.telegram.token' => '123456:SECRET_TOKEN', 'services.telegram.admin_chat_id' => '1']);
    Http::fake(['api.telegram.org/*' => fn () => throw new Illuminate\Http\Client\ConnectionException('cURL error for https://api.telegram.org/bot123456:SECRET_TOKEN/sendMessage')]);
    Illuminate\Support\Facades\Log::spy();

    expect(app(TelegramNotifier::class)->sendNow('hi'))->toBeFalse();
    expect(svc()->create(person(), 'seller', sellerTerms())->amount)->toBe(500);
    Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->withArgs(fn ($m) => ! str_contains($m, 'SECRET_TOKEN'))->atLeast()->once();
});
