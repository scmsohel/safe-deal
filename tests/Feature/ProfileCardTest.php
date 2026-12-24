<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function cardOwner(array $over = []): User
{
    static $n = 0;
    $n++;

    return User::factory()->create(array_merge([
        'username' => "carduser{$n}", 'profile_completed_at' => now(), 'district' => 'Dhaka',
        'address' => 'Road 1, Mirpur', 'whatsapp' => '01700000000', 'payout_number' => '01700000000',
    ], $over));
}

it('asks a guest to log in before showing a card', function () {
    $user = cardOwner();

    $this->get('/u/'.$user->username)->assertRedirect(route('login'));
});

it('shows a member\'s profile card without the phone by default', function () {
    $user = cardOwner(['phone' => '01712345678']);

    $this->actingAs(cardOwner())->get('/u/'.$user->username)
        ->assertOk()
        ->assertSee('@'.$user->username)
        ->assertDontSee('01712345678');
});

it('shows the phone only when the member turns it on', function () {
    $user = cardOwner(['phone' => '01712345678', 'show_phone' => true]);

    $this->actingAs(cardOwner())->get('/u/'.$user->username)->assertOk()->assertSee('01712345678');
});

it('hides blocked members and unknown names', function () {
    $user = cardOwner(['blocked_at' => now()]);

    $this->actingAs(cardOwner());

    $this->get('/u/'.$user->username)->assertNotFound();
    $this->get('/u/nobody_here')->assertNotFound();
});

it('lists the reviews and leaves out hidden ones', function () {
    [$deal, $buyer, $seller] = dealIn(App\Enums\DealState::Done);
    app(App\Services\Deals\DealService::class)->rate($deal, $buyer, 4, 'Fast delivery');

    $this->actingAs($buyer)->get('/u/'.$seller->username)->assertOk()->assertSee('Fast delivery');

    App\Models\Rating::query()->update(['hidden_at' => now()]);
    $this->get('/u/'.$seller->username)->assertDontSee('Fast delivery');
});
