<?php

use App\Enums\DealState;
use App\Models\DealMessage;
use App\Models\KycSubmission;
use App\Services\Settings\SettingsService;
use App\Services\Telegram\TelegramSetup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

const TG_SECRET = 'abcdefghijabcdefghijabcdefghijabcdefghij';

/** Bot is set up two-way, acting as the given admin. */
function tgTwoWay(App\Models\User $admin): void
{
    config(['services.telegram.token' => '123456:SECRET_TOKEN', 'services.telegram.admin_chat_id' => '99887766']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 555]])]);
    app(SettingsService::class)->update([
        'telegram_webhook_secret_enc' => Crypt::encryptString(TG_SECRET),
        'telegram_admin_user_id' => (string) $admin->id,
    ]);
}

function tgHook(array $update, ?string $secret = TG_SECRET, ?string $header = TG_SECRET)
{
    static $n = 1000;
    $update['update_id'] = $update['update_id'] ?? ++$n;

    return test()->postJson(route('telegram.webhook', $secret ?? 'x'), $update, $header ? ['X-Telegram-Bot-Api-Secret-Token' => $header] : []);
}

function tgPress(string $data, string $chat = '99887766', int $messageId = 10): array
{
    return ['callback_query' => ['id' => 'cb1', 'data' => $data, 'from' => ['id' => (int) $chat], 'message' => ['message_id' => $messageId, 'chat' => ['id' => (int) $chat]]]];
}

function tgReply(string $text, int $replyTo, string $chat = '99887766'): array
{
    return ['message' => ['message_id' => 77, 'text' => $text, 'from' => ['id' => (int) $chat], 'chat' => ['id' => (int) $chat], 'reply_to_message' => ['message_id' => $replyTo]]];
}

it('answers 404 to a wrong secret in the address or in the header', function () {
    tgTwoWay(admin());
    tgHook(['message' => []], 'wrong-secret', TG_SECRET)->assertNotFound();
    tgHook(['message' => []], TG_SECRET, 'wrong-header')->assertNotFound();
    tgHook(['message' => []], TG_SECRET, null)->assertNotFound();
    tgHook(['message' => []])->assertOk();
});

it('ignores a press from a chat that is not the admin chat', function () {
    [$deal] = dealIn(DealState::Verify);
    tgTwoWay(admin());
    tgHook(tgPress("pay:yes:{$deal->id}", '111'))->assertOk();

    expect($deal->fresh()->state)->toBe(DealState::Verify);
});

it('asks to be sure on Approve and changes nothing until the second tap', function () {
    [$deal] = dealIn(DealState::Verify);
    tgTwoWay(admin());

    tgHook(tgPress("pay:ok:{$deal->id}"));
    expect($deal->fresh()->state)->toBe(DealState::Verify);

    tgHook(tgPress("pay:yes:{$deal->id}"));
    expect($deal->fresh()->state)->toBe(DealState::Deliver);
});

it('rejects a payment with the reason the admin writes as a reply', function () {
    [$deal] = dealIn(DealState::Verify);
    tgTwoWay(admin());

    tgHook(tgPress("pay:no:{$deal->id}"));
    expect($deal->fresh()->state)->toBe(DealState::Verify);

    // the bot's question got message id 555 (see the fake); the admin answers it
    tgHook(tgReply('TrxID not found', 555));
    expect($deal->fresh()->state)->toBe(DealState::Pay);
    Http::assertSent(fn ($r) => str_contains($r->url(), 'editMessageReplyMarkup'));
});

it('does the same update only once', function () {
    [$deal] = dealIn(DealState::Verify);
    tgTwoWay(admin());

    tgHook(tgPress("pay:yes:{$deal->id}") + ['update_id' => 4242]);
    tgHook(tgPress("pay:yes:{$deal->id}") + ['update_id' => 4242])->assertOk();

    expect($deal->fresh()->state)->toBe(DealState::Deliver);
});

it('approves a NID request from the button', function () {
    Storage::fake('local');
    $user = kycUser();
    sendKyc($user);
    $sub = KycSubmission::first();
    tgTwoWay(kycAdmin());

    tgHook(tgPress("kyc:ok:{$sub->id}"));

    expect($sub->fresh()->status)->toBe('verified');
});

it('sends the admin reply to a "dispute" alert into the deal chat as the admin', function () {
    [$deal, $buyer, $seller, $admin] = dealIn(DealState::Check);
    tgTwoWay($admin);
    Cache::put('tg:deal:900', $deal->id, now()->addDay());
    svc()->callAdmin($deal, $buyer, 'Not what I ordered');

    tgHook(tgReply('Please send proof', 900));

    $msg = DealMessage::where('deal_id', $deal->id)->latest('id')->first();
    expect($msg->body)->toBe('Please send proof')->and($msg->user_id)->toBe($admin->id);
});

it('connects two-way: needs https, then calls setWebhook with the secret token', function () {
    $admin = admin();
    config(['services.telegram.token' => '123456:SECRET_TOKEN', 'services.telegram.admin_chat_id' => '99887766']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

    config(['app.url' => 'http://example.test']);
    url()->forceRootUrl('http://example.test');
    expect(fn () => app(TelegramSetup::class)->connectWebhook($admin))->toThrow(App\Exceptions\DealException::class);

    url()->forceRootUrl('https://example.test');
    url()->forceScheme('https');
    app(TelegramSetup::class)->connectWebhook($admin);

    Http::assertSent(fn ($r) => str_contains($r->url(), 'setWebhook')
        && strlen($r->data()['secret_token']) === 40
        && str_contains($r->data()['url'], $r->data()['secret_token']));
    expect(app(TelegramSetup::class)->isTwoWay())->toBeTrue();
});
