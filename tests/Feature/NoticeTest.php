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
        ->assertJsonPath('0.kind', 'invite')->assertJsonPath('0.title', __('notice.invite_title'))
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
