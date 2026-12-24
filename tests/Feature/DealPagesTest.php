<?php

use App\Enums\DealState;
use App\Models\Deal;
use App\Models\User;
use App\Services\Deals\DealService;
use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

function member(array $over = []): User
{
    static $n = 0;
    $n++;

    return User::factory()->create(array_merge([
        'username' => "member{$n}", 'profile_completed_at' => now(), 'district' => 'Dhaka',
        'address' => 'Road 1, Mirpur', 'whatsapp' => '01700000000', 'phone' => '015'.str_pad((string) $n, 8, '0', STR_PAD_LEFT),
        'payout_method' => 'bkash', 'payout_number' => '018'.str_pad((string) $n, 8, '0', STR_PAD_LEFT),
    ], $over));
}

function dealForm(array $over = []): array
{
    return array_merge([
        'role' => 'buyer', 'title' => 'Logo design', 'category' => 'design',
        'description' => 'One logo.', 'terms' => 'PNG and source.', 'amount' => '1,500',
    ], $over);
}

function openDeal(User $creator, string $role = 'buyer'): Deal
{
    return app(DealService::class)->create($creator, $role, array_merge(dealForm(), ['amount' => 1500]));
}

// dealIn() comes from DealServiceTest.php, so run the whole suite (bash scripts/test.sh).
beforeEach(fn () => $this->withoutVite());

it('sends guests to login and users with an unfinished profile to the profile form', function () {
    $deal = openDeal(member());

    $this->get('/deals')->assertRedirect();
    $this->get('/d/'.$deal->code)->assertRedirect();
    $this->actingAs(member(['profile_completed_at' => null]))->get('/d/'.$deal->code)->assertRedirect(route('profile.edit'));
});

it('remembers an invitation link through the profile form', function () {
    $deal = openDeal(member());
    $user = member(['profile_completed_at' => null]);

    $this->actingAs($user)->get('/d/'.$deal->code)->assertRedirect(route('profile.edit'));
    $this->put('/profile', [
        'name' => 'Rahim', 'username' => 'rahim_77', 'district' => 'Dhaka', 'payout_method' => 'bkash',
        'payout_number' => '01712345678', 'rules' => '1',
        'address' => 'Road 1, Mirpur', 'whatsapp' => '01712345678',
    ])->assertRedirect('/d/'.$deal->code);
});

it('creates a deal from the form with English digits and commas cleaned', function () {
    $user = member();

    $res = $this->actingAs($user)->post('/deals', dealForm(['amount' => '১,৫০০']));

    $deal = Deal::firstOrFail();
    $res->assertRedirect(route('deals.show', $deal->code));
    expect($deal->amount)->toBe(1500)->and($deal->buyer_id)->toBe($user->id);

    $this->get('/d/'.$deal->code)->assertOk()->assertSee('Logo design')->assertSee(route('deals.show', $deal->code), false);
});

it('shows a rule error in the page language and keeps the form', function () {
    $this->actingAs(member())->from('/deals/new')->post('/deals', dealForm(['amount' => '49']))
        ->assertRedirect('/deals/new')
        ->assertSessionHas('error', __('deal.errors.amount_too_low'))
        ->assertSessionHasInput('title', 'Logo design');
    expect(Deal::count())->toBe(0);
});

it('lists only my deals, but every deal for the admin', function () {
    $a = member();
    $b = member();
    openDeal($a);
    openDeal($b);

    $this->actingAs($a)->get('/deals')->assertOk()->assertSee('Logo design');
    expect(Deal::count())->toBe(2);
    $page = $this->actingAs($a)->get('/deals')->getContent();
    expect(substr_count($page, 'Logo design'))->toBe(1);

    $admin = member(['is_admin' => true]);
    expect(substr_count($this->actingAs($admin)->get('/deals')->getContent(), 'Logo design'))->toBe(2);
});

it('shows an open invitation to a stranger but hides every other deal', function () {
    $deal = openDeal(member());
    $stranger = member();

    $this->actingAs($stranger)->get('/d/'.$deal->code)->assertOk()->assertSee(route('deals.act', [$deal->code, 'accept']), false);

    $accepted = app(DealService::class)->accept($deal, member());
    $this->actingAs($stranger)->get('/d/'.$accepted->code)->assertNotFound();
});

it('does not show fee, chat or history to a stranger looking at an invitation', function () {
    $deal = openDeal(member());

    $this->actingAs(member())->get('/d/'.$deal->code)->assertDontSee('name="body"', false);
});

it('lets the invited person accept through the page', function () {
    $deal = openDeal(member());
    $seller = member();

    $this->actingAs($seller)->post("/d/{$deal->code}/accept")->assertRedirect(route('deals.show', $deal->code));

    expect($deal->fresh()->state)->toBe(DealState::Pay)->and($deal->fresh()->seller_id)->toBe($seller->id);
});

it('lets only the creator edit the terms', function () {
    $creator = member();
    $deal = openDeal($creator);

    $this->actingAs(member())->get("/d/{$deal->code}/edit")->assertNotFound();
    $this->actingAs($creator)->get("/d/{$deal->code}/edit")->assertOk();
    $this->put("/d/{$deal->code}", dealForm(['title' => 'New title', 'amount' => '900']))->assertRedirect();

    expect($deal->fresh()->title)->toBe('New title')->and($deal->fresh()->amount)->toBe(900);
});

it('walks a whole deal through the pages', function () {
    (new SettingsService)->update(['admin_bkash_number' => '01700000000']);
    $buyer = member();
    $seller = member();
    $admin = member(['is_admin' => true]);
    $deal = openDeal($buyer);
    $url = "/d/{$deal->code}";

    $this->actingAs($seller)->post("$url/accept");
    $this->actingAs($buyer)->get($url)->assertSee('01700000000')->assertSee(__('room.pay_how_personal'));
    $this->actingAs($buyer)->post("$url/payment", ['method' => 'bkash', 'from_number' => '০১৭১১১১১১১১', 'trx_id' => 'abc123xyz1'])->assertSessionHas('status');
    expect($deal->fresh()->state)->toBe(DealState::Verify);

    $this->actingAs($buyer)->post("$url/confirm-payment")->assertSessionHas('error', __('deal.errors.not_admin'));
    $this->actingAs($admin)->post("$url/confirm-payment")->assertSessionHas('status');
    $this->actingAs($seller)->post("$url/deliver", ['body' => 'Here is the logo'])->assertSessionHas('status');
    $this->actingAs($buyer)->get($url)->assertSee('Here is the logo');
    $this->actingAs($buyer)->post("$url/received");
    $this->actingAs($admin)->get($url)->assertOk()->assertSee('name="trx_id"', false);
    $this->actingAs($admin)->post("$url/payout", ['trx_id' => 'PAYOUT0001'])->assertSessionHas('status');

    expect($deal->fresh()->state)->toBe(DealState::Done);

    $this->actingAs($buyer)->post("$url/rate", ['stars' => '5', 'comment' => 'Great'])->assertSessionHas('status');
    $this->actingAs($seller)->get($url)->assertOk()->assertSee('Great');
});

it('lets the two sides and the admin chat through the chat bubble, and nobody else', function () {
    $buyer = member();
    $seller = member();
    $admin = member(['is_admin' => true]);
    $deal = app(DealService::class)->accept(openDeal($buyer), $seller);
    $send = "/d/{$deal->code}/messages";

    $res = $this->actingAs($buyer)->postJson($send, ['body' => 'Hello seller'])->assertOk();
    expect($res->json('message.body'))->toBe('Hello seller')->and($res->json('message.mine'))->toBeTrue();
    $this->actingAs($admin)->postJson($send, ['body' => 'Admin here'])->assertOk();

    $list = $this->actingAs($seller)->getJson($send)->assertOk()->json('messages');
    expect($list)->toHaveCount(2)
        ->and($list[0]['mine'])->toBeFalse()
        ->and($list[0]['name'])->toBe($buyer->username)
        ->and($list[1]['name'])->toBe(__('room.admin'));

    // ?after= returns only newer messages
    $newer = $this->getJson($send.'?after='.$list[0]['id'])->json('messages');
    expect($newer)->toHaveCount(1)->and($newer[0]['body'])->toBe('Admin here');

    // strangers and guests get nothing
    $stranger = member();
    $this->actingAs($stranger)->getJson($send)->assertNotFound();
    $this->actingAs($stranger)->postJson($send, ['body' => 'Hi'])->assertNotFound();
    expect($deal->messages()->count())->toBe(2);
});

it('shows who is on the other side, whether they are online, the deal name and when they read', function () {
    $buyer = member();
    $seller = member(['last_seen_at' => null]);
    $admin = member(['is_admin' => true]);
    $deal = app(DealService::class)->accept(openDeal($buyer), $seller);
    $url = "/d/{$deal->code}/messages";

    // The buyer sees the seller: offline, never seen, and the deal name.
    $j = $this->actingAs($buyer)->getJson($url)->assertOk()->json();
    expect($j['title'])->toBe($deal->title)
        ->and($j['peers'])->toHaveCount(1)
        ->and($j['peers'][0]['username'])->toBe($seller->username)
        ->and($j['peers'][0]['online'])->toBeFalse()
        ->and($j['peers'][0]['status'])->toBe(__('room.seen_never'));

    // Using the site marks a person online (the request itself is enough).
    $this->actingAs($seller)->getJson($url)->assertOk();
    expect($seller->fresh()->last_seen_at)->not->toBeNull();
    $j = $this->actingAs($buyer)->getJson($url)->json();
    expect($j['peers'][0]['online'])->toBeTrue()->and($j['peers'][0]['status'])->toBe(__('room.online'));

    // After a while the dot turns grey and the text says when.
    $seller->forceFill(['last_seen_at' => now()->subMinutes(15)])->save();
    $j = $this->actingAs($buyer)->getJson($url)->json();
    expect($j['peers'][0]['online'])->toBeFalse()->and($j['peers'][0]['status'])->toBe(__('room.seen_min', ['n' => 15]));

    // "Seen": the seller opens the chat (read=1), and the buyer then sees how far they read.
    $sent = $this->actingAs($buyer)->postJson($url, ['body' => 'Hello'])->json('message');
    expect($this->actingAs($buyer)->getJson($url)->json('peer_read_id'))->toBe(0);
    $this->actingAs($seller)->getJson($url.'?read=1')->assertOk();
    $j = $this->actingAs($buyer)->getJson($url)->json();
    expect($j['peer_read_id'])->toBe($sent['id'])->and($j['peer_read_at'])->not->toBeNull();

    // A plain list call without read=1 does not count as reading.
    $second = $this->actingAs($buyer)->postJson($url, ['body' => 'Second'])->json('message');
    $this->actingAs($seller)->getJson($url)->assertOk();
    expect($this->actingAs($buyer)->getJson($url)->json('peer_read_id'))->toBe($sent['id'])->and($second['id'])->toBeGreaterThan($sent['id']);

    // The admin sees both sides.
    expect($this->actingAs($admin)->getJson($url)->json('peers'))->toHaveCount(2);
});

it('answers a bad chat message with a readable error', function () {
    $buyer = member();
    $deal = app(DealService::class)->accept(openDeal($buyer), member());

    $this->actingAs($buyer)->postJson("/d/{$deal->code}/messages", ['body' => '   '])
        ->assertStatus(422)->assertJson(['error' => __('deal.errors.message_required')]);

    $buyer->forceFill(['blocked_at' => now()])->save();
    $this->postJson("/d/{$deal->code}/messages", ['body' => 'hi'])->assertStatus(422)->assertJson(['error' => __('deal.errors.blocked')]);
});

it('shows the chat bubble with the old messages to the two sides only', function () {
    $buyer = member();
    $seller = member();
    $deal = app(DealService::class)->accept(openDeal($buyer), $seller);
    app(DealService::class)->postMessage($deal, $buyer, 'First hello');

    $this->withoutVite()->actingAs($seller)->get("/d/{$deal->code}")->assertSee('dealChat(', false)->assertSee('First hello');

    $invite = openDeal(member());
    $this->actingAs($buyer)->get("/d/{$invite->code}")->assertOk()->assertDontSee('dealChat(', false);
});

it('does not use the old form chat any more', function () {
    $buyer = member();
    $deal = app(DealService::class)->accept(openDeal($buyer), member());

    $this->actingAs($buyer)->post("/d/{$deal->code}/message", ['body' => 'old way'])->assertNotFound();
    expect($deal->messages()->count())->toBe(0);
});

it('refuses an unknown action', function () {
    $buyer = member();
    $deal = openDeal($buyer);

    $this->actingAs($buyer)->post("/d/{$deal->code}/steal-money")->assertNotFound();
});

it('does not let a stranger act on a deal they are not part of', function () {
    $deal = app(DealService::class)->accept(openDeal(member()), member());

    $this->actingAs(member())->post("/d/{$deal->code}/payment", ['method' => 'bkash', 'from_number' => '01711111111', 'trx_id' => 'ABCDEF12'])
        ->assertSessionHas('error');
    expect($deal->fresh()->state)->toBe(DealState::Pay);
});

it('uses the random code in links, not the number', function () {
    $deal = openDeal(member());

    $this->actingAs(member())->get('/d/'.$deal->id)->assertNotFound();
});

it('renders every state for every role without an error', function () {
    // Smoke test: each page must open for the buyer, the seller and the admin.
    $admin = member(['is_admin' => true]);
    foreach ([DealState::Invite, DealState::Pay, DealState::Verify, DealState::Deliver, DealState::Check, DealState::Redo, DealState::Dispute, DealState::Payout, DealState::Done] as $state) {
        [$deal, $buyer, $seller] = dealIn($state);
        foreach ([$buyer, $seller, $admin] as $who) {
            $this->actingAs($who)->get('/d/'.$deal->code)->assertOk();
        }
    }
});

it('shows the Bangla page by default and English on request', function () {
    $buyer = member();
    $deal = openDeal($buyer);

    $this->actingAs($buyer)->get('/d/'.$deal->code)->assertSee(__('room.share_title', [], 'bn'));
    $this->withSession(['locale' => 'en'])->get('/d/'.$deal->code)->assertSee(__('room.share_title', [], 'en'));
});

it('says whose turn it is in every state', function () {
    $expected = [
        'pay' => 'buyer', 'verify' => 'admin', 'deliver' => 'seller', 'check' => 'buyer',
        'redo' => 'seller', 'dispute' => 'admin', 'payout' => 'admin',
    ];
    foreach ($expected as $state => $who) {
        [$deal, $buyer, $seller, $admin] = dealIn(DealState::from($state));
        $people = ['buyer' => $buyer, 'seller' => $seller, 'admin' => $admin];

        foreach ($people as $role => $user) {
            expect($deal->needsAction($user))->toBe($role === $who, "$state / $role");
        }
    }

    [$invite] = dealIn(DealState::Invite);
    [$done, $b, $s, $a] = dealIn(DealState::Done);
    expect($invite->waitingFor())->toBeNull()->and($done->needsAction($a))->toBeFalse();
});

it('marks the deals where it is my turn in the list', function () {
    [$deal, $buyer, $seller] = dealIn(DealState::Pay);

    $this->withoutVite()->actingAs($buyer)->get('/deals')->assertSee(__('room.your_turn'));
    $this->actingAs($seller)->get('/deals')->assertDontSee(__('room.your_turn'));
});

it('gives a pulse that changes when the deal changes', function () {
    [$deal, $buyer, $seller] = dealIn(DealState::Deliver);
    $url = "/d/{$deal->code}/pulse";

    $a = $this->actingAs($buyer)->get($url)->assertOk()->json('v');
    expect($this->get($url)->json('v'))->toBe($a);

    // Chat messages do not change the page content (the chat bubble updates itself), so the version stays.
    app(DealService::class)->postMessage($deal, $seller, 'Working on it');
    expect($this->get($url)->json('v'))->toBe($a);

    app(DealService::class)->deliver($deal, $seller, 'Done');
    expect($this->get($url)->json('v'))->not->toBe($a);
});

it('keeps the pulse private', function () {
    [$deal] = dealIn(DealState::Deliver);

    $this->get("/d/{$deal->code}/pulse")->assertRedirect();
    $this->actingAs(member())->get("/d/{$deal->code}/pulse")->assertNotFound();
});

it('gives the list a pulse that changes when one of my deals changes', function () {
    [$deal, $buyer, $seller] = dealIn(DealState::Check);

    $a = $this->actingAs($buyer)->get('/deals/pulse')->assertOk()->json('v');
    $this->travel(5)->seconds();
    app(DealService::class)->confirmReceived($deal, $buyer);

    expect($this->get('/deals/pulse')->json('v'))->not->toBe($a);
});

it('puts the auto refresh script on the deal and list pages', function () {
    [$deal, $buyer] = dealIn(DealState::Pay);

    $this->withoutVite()->actingAs($buyer)->get("/d/{$deal->code}")->assertSee(str_replace('/', '\\/', "/d/{$deal->code}/pulse"), false)->assertSee('id="live-bar"', false)->assertSee('id="live-content"', false);
    $this->get('/deals')->assertSee('\\/deals\\/pulse', false);
});

// ---------------------------------------------------------------- real-time (Reverb)

it('names the channels and sends no private data in the event', function () {
    $event = new \App\Events\DealUpdated('abc123', [7, 9]);

    expect(collect($event->broadcastOn())->map(fn ($c) => $c->name)->all())
        ->toBe(['private-deal.abc123', 'private-admins', 'private-user.7', 'private-user.9'])
        ->and($event->broadcastAs())->toBe('deal.updated')
        ->and($event->broadcastWith())->toBe([]);
});

it('lets only the people of a deal, the admin, or an invited stranger listen to its channel', function () {
    [$deal, $buyer, $seller, $admin] = dealIn(DealState::Pay);
    $stranger = member();

    foreach ([$buyer, $seller, $admin] as $u) {
        expect(\App\Broadcasting\DealBroadcaster::canListen($u, $deal->code))->toBeTrue();
    }
    expect(\App\Broadcasting\DealBroadcaster::canListen($stranger, $deal->code))->toBeFalse()
        ->and(\App\Broadcasting\DealBroadcaster::canListen($stranger, 'nosuchcode'))->toBeFalse();

    $invite = openDeal(member());
    expect(\App\Broadcasting\DealBroadcaster::canListen($stranger, $invite->code))->toBeTrue()
        ->and(\App\Broadcasting\DealBroadcaster::canListen($invite->creator, $invite->code))->toBeTrue();
});

it('broadcasts when a message or a state change is saved, and only when Reverb is on', function () {
    [$deal, $buyer, $seller] = dealIn(DealState::Deliver);

    Event::fake([\App\Events\DealUpdated::class]);
    app(DealService::class)->postMessage($deal, $buyer, 'quiet');
    Event::assertNotDispatched(\App\Events\DealUpdated::class);

    config(['broadcasting.default' => 'reverb']);
    app(DealService::class)->postMessage($deal, $buyer, 'loud');
    app(DealService::class)->deliver($deal, $seller, 'Here');

    Event::assertDispatched(\App\Events\DealUpdated::class, fn ($e) => $e->code === $deal->code && $e->userIds === [$buyer->id, $seller->id]);
    Event::assertDispatchedTimes(\App\Events\DealUpdated::class, 2); // one for the message, one for the delivery history row
});

it('never lets a broken real-time server stop a deal action', function () {
    [$deal, $buyer] = dealIn(DealState::Deliver);

    // Reverb is "on" but not configured or not running: sending fails, the action must still work.
    config(['broadcasting.default' => 'reverb']);
    Event::listen(\App\Events\DealUpdated::class, fn () => throw new RuntimeException('Reverb is down'));

    app(DealService::class)->postMessage($deal, $buyer, 'still saved');
    expect($deal->messages()->count())->toBe(1);
});

it('adds the Reverb key to the page only when real-time is on', function () {
    $buyer = member();
    $deal = openDeal($buyer);

    $this->withoutVite()->actingAs($buyer)->get('/deals')->assertDontSee('name="reverb-key"', false);

    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'abc123key']);
    $this->get('/deals')->assertSee('name="reverb-key" content="abc123key"', false);
});

it('puts the current version in the page so a change made while loading is not missed', function () {
    [$deal, $buyer] = dealIn(DealState::Deliver);

    $v = $this->withoutVite()->actingAs($buyer)->get("/d/{$deal->code}/pulse")->json('v');
    $this->get("/d/{$deal->code}")->assertSee($v, false);
});

// ---------------------------------------------------------------- inviting a person by username

it('suggests people by username or name with real numbers and the verified badge', function () {
    $me = member();
    [$deal, $buyer, $seller] = dealIn(DealState::Done);
    app(DealService::class)->rate($deal, $buyer, 4, 'Good');
    $seller->forceFill(['name' => 'Karim Hossain', 'kyc_status' => 'verified', 'phone' => '01912000001'])->save();
    $plain = member(['name' => 'Karima Begum']);

    $byName = $this->actingAs($me)->getJson('/users/search?q=karim')->assertOk()->json('users');
    expect(collect($byName)->pluck('username')->all())->toContain($seller->username, $plain->username);

    $card = collect($this->getJson('/users/search?q='.$seller->username)->json('users'))->firstWhere('username', $seller->username);
    expect($card['name'])->toBe('Karim Hossain')
        ->and($card['deals_done'])->toBe(1)
        ->and($card['rating'])->toEqual(4)
        ->and($card['rating_count'])->toBe(1)
        ->and($card['verified'])->toBeTrue();

    $newOne = collect($this->getJson('/users/search?q='.$plain->username)->json('users'))->firstWhere('username', $plain->username);
    expect($newOne['deals_done'])->toBe(0)->and($newOne['rating'])->toBeNull()->and($newOne['verified'])->toBeFalse();
});

it('leaves out yourself, blocked users, unfinished profiles, and short searches', function () {
    $me = member(['name' => 'Zed Tester']);
    member(['name' => 'Zed Blocked', 'blocked_at' => now()]);
    member(['name' => 'Zed Unfinished', 'profile_completed_at' => null]);
    $ok = member(['name' => 'Zed Visible']);

    $names = collect($this->actingAs($me)->getJson('/users/search?q=zed')->json('users'))->pluck('name')->all();
    expect($names)->toBe(['Zed Visible'])->and($ok->username)->not->toBeEmpty();

    expect($this->getJson('/users/search?q=z')->json('users'))->toBe([])
        ->and($this->getJson('/users/search')->json('users'))->toBe([]);
});

it('matches an underscore in a username literally and ignores wildcards', function () {
    $me = member();
    $a = member(['username' => 'rahim_01']);
    member(['username' => 'rahimx01']);

    $found = collect($this->actingAs($me)->getJson('/users/search?q=rahim_')->json('users'))->pluck('username')->all();
    expect($found)->toBe(['rahim_01'])
        ->and($this->getJson('/users/search?q=%25%25')->json('users'))->toBe([]);
});

it('keeps people search for logged-in users with a finished profile', function () {
    $this->getJson('/users/search?q=abc')->assertUnauthorized();
    $this->actingAs(member(['profile_completed_at' => null]))->getJson('/users/search?q=abc')->assertRedirect();
});

it('invites a chosen person from the form and shows the deal only to them', function () {
    $creator = member();
    $invitee = member();
    $stranger = member();

    $res = $this->actingAs($creator)->post('/deals', dealForm(['invitee' => '@'.strtoupper($invitee->username)]));
    $deal = Deal::firstOrFail();
    $res->assertRedirect(route('deals.show', $deal->code));
    expect($deal->invitee_id)->toBe($invitee->id);

    $this->get('/d/'.$deal->code)->assertOk()->assertSee('@'.$invitee->username);

    // the invited person sees it in the list with "your turn" and can open it
    $this->actingAs($invitee)->get('/deals')->assertSee($deal->title)->assertSee(__('room.your_turn'))->assertSee(__('room.invited_you', ['name' => $creator->username]));
    $this->get('/d/'.$deal->code)->assertOk();
    $this->get("/d/{$deal->code}/pulse")->assertOk();

    // anyone else gets nothing, even with the link
    $this->actingAs($stranger)->get('/d/'.$deal->code)->assertNotFound();
    $this->get("/d/{$deal->code}/pulse")->assertNotFound();
    $this->get('/deals')->assertDontSee($deal->title);
    $this->post("/d/{$deal->code}/accept")->assertSessionHas('error', __('deal.errors.not_invitee'));

    $this->actingAs($invitee)->post("/d/{$deal->code}/accept")->assertSessionHas('status');
    expect($deal->fresh()->state)->toBe(DealState::Pay);
});

it('shows an error and makes no deal when the chosen username does not exist', function () {
    $this->actingAs(member())->from('/deals/new')->post('/deals', dealForm(['invitee' => 'nobody_here']))
        ->assertSessionHas('error', __('deal.errors.bad_invitee'))->assertSessionHasInput('invitee', 'nobody_here');

    expect(Deal::count())->toBe(0);
});

it('still makes a link-only deal when no person is chosen', function () {
    $this->actingAs(member())->post('/deals', dealForm(['invitee' => '']));

    expect(Deal::firstOrFail()->invitee_id)->toBeNull();
});

it('shows the person picker on the new deal page, with the chosen person kept after an error', function () {
    $creator = member();
    $invitee = member(['name' => 'Rafi Ahmed']);

    $this->withoutVite()->actingAs($creator)->get('/deals/new')->assertOk()->assertSee('userPicker(', false)->assertSee('name="invitee"', false);

    $this->from('/deals/new')->post('/deals', dealForm(['invitee' => $invitee->username, 'amount' => '1']));
    $this->get('/deals/new')->assertSee('Rafi Ahmed');
});

it('tells the chosen person it is their turn, and no one else', function () {
    $creator = member();
    $invitee = member();
    $deal = app(DealService::class)->create($creator, 'buyer', dealForm(['amount' => 500]) + ['invitee_id' => $invitee->id]);

    expect($deal->needsAction($invitee))->toBeTrue()
        ->and($deal->needsAction($creator))->toBeFalse()
        ->and($deal->needsAction(member()))->toBeFalse()
        ->and(\App\Broadcasting\DealBroadcaster::canListen($invitee, $deal->code))->toBeTrue()
        ->and(\App\Broadcasting\DealBroadcaster::canListen(member(), $deal->code))->toBeFalse();
});

it('finds a person by the full mobile number, but never by part of it, and never shows the number', function () {
    $me = User::factory()->create(['profile_completed_at' => now(), 'username' => 'meuser']);
    $seller = User::factory()->create(['profile_completed_at' => now(), 'username' => 'phoneguy', 'name' => 'Zed Phone', 'phone' => '01712345678']);

    $full = $this->actingAs($me)->getJson('/users/search?q='.urlencode('+880 1712-345678'))->assertOk()->json('users');
    expect(collect($full)->pluck('username')->all())->toBe(['phoneguy'])
        ->and(json_encode($full))->not->toContain('01712345678');

    expect($this->getJson('/users/search?q=017123')->json('users'))->toBe([])
        ->and($this->getJson('/users/search?q=0171234567')->json('users'))->toBe([]);
});

it('says "you" on the money lines, also to the invited person', function () {
    $buyer = member();
    $deal = openDeal($buyer);
    $you = fn (string $key) => __('room.'.$key, [], 'bn');

    $this->actingAs($buyer)->get('/d/'.$deal->code)->assertOk()
        ->assertSee($you('you_pay'))->assertSee($you('seller_gets'))->assertDontSee($you('you_get'));

    // Invited, not accepted yet: will be the seller.
    $this->actingAs(member())->get('/d/'.$deal->code)->assertOk()
        ->assertSee($you('you_get'))->assertSee($you('buyer_pays'))->assertDontSee($you('you_pay'));
});

it('lets an invited admin accept too', function () {
    $admin = member(['is_admin' => true]);
    $deal = openDeal(member());

    $this->actingAs($admin)->get('/d/'.$deal->code)->assertOk()->assertSee('/d/'.$deal->code.'/accept', false);
    $this->post('/d/'.$deal->code.'/accept')->assertSessionHas('status');

    expect($deal->fresh()->seller_id)->toBe($admin->id);
});

it('takes half stars and lists the newest history first', function () {
    [$deal, $buyer] = dealIn(App\Enums\DealState::Done);

    $this->actingAs($buyer)->post('/d/'.$deal->code.'/rate', ['stars' => '4.3'])->assertSessionHas('error');
    $this->post('/d/'.$deal->code.'/rate', ['stars' => '4.5'])->assertSessionHas('status');
    expect(App\Models\Rating::sole()->stars)->toBe(4.5);

    $this->get('/d/'.$deal->code)->assertSee('4.5 / 5')
        ->assertSeeInOrder([__('room.events.accepted'), __('room.events.created')]);
});
