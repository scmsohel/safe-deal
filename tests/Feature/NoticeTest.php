<?php

use App\Models\Notice;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows an admin message under the bell for everyone, even a visitor', function () {
    Notice::create(['title' => 'New feature', 'body' => 'You can now rate deals. Full details here.']);

    $this->get('/')->assertOk()->assertSee('New feature')->assertSee('You can now rate deals. Full details here.');
});

it('says there is no news when there is none', function () {
    $this->get('/')->assertSee(__('notice.empty'));
});

it('lets only an admin open the notifications box in the admin panel', function () {
    $this->actingAs(person())->get('/admin/notices')->assertForbidden();
    $this->actingAs(admin())->get('/admin/notices')->assertOk();
    $this->actingAs(admin())->get('/admin/notices/create')->assertOk();
});

it('gives the current notices as json for the bell to refresh without a page reload', function () {
    $this->getJson('/notices')->assertOk()->assertExactJson([]);

    Notice::create(['title' => 'Update', 'body' => 'Details']);
    $this->getJson('/notices')->assertOk()->assertJsonPath('0.title', 'Update')->assertJsonPath('0.kind', 'manual');
});

it('tells the invited person in the bell, and nobody else', function () {
    $seller = person();
    $buyer = person();
    $other = person();

    $this->actingAs($seller)->post('/deals', [
        'role' => 'seller', 'invitee' => $buyer->username, 'title' => 'Logo design', 'category' => 'design',
        'description' => 'One logo for a shop.', 'terms' => 'PNG and source file.', 'amount' => '500',
    ])->assertSessionHasNoErrors();

    $this->actingAs($buyer)->getJson('/notices')->assertOk()
        ->assertJsonPath('0.kind', 'invite')->assertJsonPath('0.title', 'Logo design')
        ->assertJsonPath('0.updates.0.title', __('notice.invite_title'))
        ->assertJsonPath('0.url', route('deals.show', App\Models\Deal::first()));
    $this->actingAs($other)->getJson('/notices')->assertExactJson([]);
    $this->actingAs($seller)->getJson('/notices')->assertExactJson([]);
});

it('clears a member\'s own deal news but keeps the admin messages', function () {
    $seller = person();
    $buyer = person();
    Notice::create(['title' => 'From admin', 'body' => 'Stays.']);
    $invite = [
        'role' => 'seller', 'invitee' => $buyer->username, 'title' => 'Logo design', 'category' => 'design',
        'description' => 'One logo for a shop.', 'terms' => 'PNG and source file.', 'amount' => '500',
    ];
    $this->actingAs($seller)->post('/deals', $invite)->assertSessionHasNoErrors();
    $this->actingAs($buyer)->getJson('/notices')->assertJsonCount(2);

    $this->travel(5)->seconds();
    $this->actingAs($buyer)->postJson('/notices/clear')->assertOk()->assertJsonCount(1)->assertJsonPath('0.title', 'From admin');
    $this->actingAs($buyer)->getJson('/notices')->assertJsonCount(1);

    // News that comes later shows again.
    $this->travel(5)->seconds();
    $this->actingAs($seller)->post('/deals', $invite)->assertSessionHasNoErrors();
    $this->actingAs($buyer)->getJson('/notices')->assertJsonCount(2)->assertJsonPath('0.kind', 'invite');
});

it('does not let a visitor clear notifications', function () {
    $this->postJson('/notices/clear')->assertUnauthorized();
});

it('keeps all updates of one deal in one box and puts the newest deal on top', function () {
    $seller = person();
    $buyer = person();
    $invite = fn (string $title) => [
        'role' => 'seller', 'invitee' => $buyer->username, 'title' => $title, 'category' => 'design',
        'description' => 'One logo for a shop.', 'terms' => 'PNG and source file.', 'amount' => '500',
    ];
    $this->actingAs($seller)->post('/deals', $invite('First deal'))->assertSessionHasNoErrors();
    $this->travel(5)->seconds();
    $this->actingAs($seller)->post('/deals', $invite('Second deal'))->assertSessionHasNoErrors();

    $first = App\Models\Deal::where('title', 'First deal')->firstOrFail();
    // Accepted: the invited person is now the buyer of this deal.
    $first->forceFill(['buyer_id' => $buyer->id, 'state' => App\Enums\DealState::Pay])->save();
    $step = fn (string $event) => App\Models\DealEvent::create(['deal_id' => $first->id, 'actor_id' => $seller->id, 'event' => $event, 'created_at' => now()]);

    $this->travel(5)->seconds();
    $step('accepted');
    $key = $this->actingAs($buyer)->getJson('/notices')->assertJsonCount(2)->json('0.key');
    $this->travel(5)->seconds();
    $step('cancelled');

    $response = $this->actingAs($buyer)->getJson('/notices')->assertJsonCount(2)
        ->assertJsonPath('0.title', 'First deal')->assertJsonPath('0.body', __('room.events.cancelled'))
        ->assertJsonPath('0.updates.0.title', __('room.events.cancelled'))
        ->assertJsonPath('0.updates.1.title', __('room.events.accepted'))
        ->assertJsonPath('1.title', 'Second deal');

    // A new update gives the box a new key, so it shows as new again.
    expect($response->json('0.key'))->not->toBe($key);
});
