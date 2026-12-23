<?php

use App\Models\User;

function cardOwner(array $over = []): User
{
    static $n = 0;
    $n++;

    return User::factory()->create(array_merge([
        'username' => "carduser{$n}", 'profile_completed_at' => now(), 'district' => 'Dhaka',
    ], $over));
}

it('shows a public profile card without the phone by default', function () {
    $user = cardOwner(['phone' => '01712345678']);

    $this->get('/u/'.$user->username)
        ->assertOk()
        ->assertSee('@'.$user->username)
        ->assertDontSee('01712345678');
});

it('shows the phone only when the member turns it on', function () {
    $user = cardOwner(['phone' => '01712345678', 'show_phone' => true]);

    $this->get('/u/'.$user->username)->assertOk()->assertSee('01712345678');
});

it('hides blocked members and unknown names', function () {
    $user = cardOwner(['blocked_at' => now()]);

    $this->get('/u/'.$user->username)->assertNotFound();
    $this->get('/u/nobody_here')->assertNotFound();
});
