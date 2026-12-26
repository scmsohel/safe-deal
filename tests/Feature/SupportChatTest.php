<?php

use App\Models\SupportChat;
use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

function liveBot(): App\Models\User
{
    $admin = admin();
    config(['services.telegram.token' => '123456:SECRET_TOKEN', 'services.telegram.admin_chat_id' => '99887766']);
    Http::fake(['api.telegram.org/*' => Http::sequence()->push(['ok' => true, 'result' => ['message_id' => 901]])->whenEmpty(Http::response(['ok' => true, 'result' => ['message_id' => 902]]))]);
    app(SettingsService::class)->update(['telegram_webhook_secret_enc' => Crypt::encryptString('s3cret-s3cret-s3cret-s3cret-s3cret-'), 'telegram_admin_user_id' => (string) $admin->id]);

    return $admin;
}

it('lets a guest write to the live chat, and tells the admin on Telegram without the secret token', function () {
    liveBot();

    $res = $this->postJson(route('support.send'), ['body' => 'I paid but see nothing <b>help</b>'])->assertOk();
    $token = $res->json('token');

    expect($token)->toHaveLength(40)->and(SupportChat::count())->toBe(1);
    $sent = collect(Http::recorded())->map(fn ($p) => $p[0]->data()['text'] ?? '')->implode("\n");
    expect($sent)->toContain('লাইভ চ্যাট')->toContain('I paid but see nothing &lt;b&gt;help&lt;/b&gt;')->not->toContain($token);
    expect(Cache::get('tg:support:901'))->toBe(SupportChat::first()->id);
});

it('delivers the admin reply from Telegram to the visitor on the next poll', function () {
    liveBot();
    $token = $this->postJson(route('support.send'), ['body' => 'Hello'])->json('token');

    $this->postJson(route('telegram.webhook', 's3cret-s3cret-s3cret-s3cret-s3cret-'), [
        'update_id' => 7001,
        'message' => ['message_id' => 50, 'text' => 'Hi, how can I help?', 'from' => ['id' => 99887766], 'chat' => ['id' => 99887766], 'reply_to_message' => ['message_id' => 901]],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 's3cret-s3cret-s3cret-s3cret-s3cret-'])->assertOk();

    $poll = $this->getJson(route('support.poll').'?after=0', ['X-Support-Token' => $token])->assertOk();
    expect($poll->json('known'))->toBeTrue()
        ->and(collect($poll->json('messages'))->pluck('body', 'from')->all())->toBe(['visitor' => 'Hello', 'agent' => 'Hi, how can I help?']);

    $last = collect($poll->json('messages'))->last()['id'];
    expect($this->getJson(route('support.poll').'?after='.$last, ['X-Support-Token' => $token])->json('messages'))->toBe([]);
});

it('never shows a chat to someone without its token', function () {
    liveBot();
    $token = $this->postJson(route('support.send'), ['body' => 'Private thing'])->json('token');

    $this->getJson(route('support.poll').'?after=0', ['X-Support-Token' => str_repeat('a', 40)])->assertOk()->assertJson(['known' => false, 'messages' => []]);
    $this->getJson(route('support.poll').'?after=0')->assertJson(['known' => false, 'messages' => []]);
    expect($token)->not->toBeEmpty();
});

it('refuses empty and too long messages, and limits new chats per address', function () {
    liveBot();
    $this->postJson(route('support.send'), ['body' => '   '])->assertStatus(422);
    $this->postJson(route('support.send'), ['body' => str_repeat('a', 501)])->assertStatus(422);

    RateLimiter::clear('support-new:'.sha1('127.0.0.1'));
    for ($i = 0; $i < 5; $i++) {
        $this->postJson(route('support.send'), ['body' => 'chat '.$i])->assertOk();
    }
    $this->postJson(route('support.send'), ['body' => 'one more'])->assertStatus(422);

    // an existing chat can keep talking
    $token = SupportChat::first()->token;
    $this->postJson(route('support.send'), ['body' => 'still me', 'token' => $token])->assertOk();
});

it('links a chat to the logged in member', function () {
    liveBot();
    $user = person();

    $this->actingAs($user)->postJson(route('support.send'), ['body' => 'I am a member'])->assertOk();

    expect(SupportChat::first()->user_id)->toBe($user->id);
});

it('confirms an answer as a reply to the admin message and removes the confirmation again', function () {
    liveBot();
    $this->postJson(route('support.send'), ['body' => 'Hello']);

    $this->postJson(route('telegram.webhook', 's3cret-s3cret-s3cret-s3cret-s3cret-'), [
        'update_id' => 7002,
        'message' => ['message_id' => 50, 'text' => 'hi', 'from' => ['id' => 99887766], 'chat' => ['id' => 99887766], 'reply_to_message' => ['message_id' => 901]],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 's3cret-s3cret-s3cret-s3cret-s3cret-'])->assertOk();

    Http::assertSent(fn ($r) => str_contains($r->url(), 'sendMessage') && ($r->data()['reply_parameters']['message_id'] ?? null) === 50);
    Http::assertSent(fn ($r) => str_contains($r->url(), 'deleteMessage'));
});

it('does not add a "how to reply" line to the live chat alert', function () {
    liveBot();
    $this->postJson(route('support.send'), ['body' => 'Hello']);

    $text = collect(Http::recorded())->map(fn ($p) => $p[0]->data()['text'] ?? '')->implode("\n");
    expect($text)->not->toContain('Reply দিলে');
});

it('tells the browser how long a chat has been quiet, so it can close the live chat', function () {
    liveBot();
    Http::fake(['*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
    $token = $this->postJson(route('support.send'), ['body' => 'hello'])->assertOk()->json('token');

    $this->travel(6)->minutes();
    $idle = $this->getJson(route('support.poll'), ['X-Support-Token' => $token])->assertOk()->json('idle');

    expect($idle)->toBeGreaterThanOrEqual(App\Services\Support\SupportChatService::IDLE_SECONDS);
});
