<?php

use App\Enums\DealState;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('remembers on the account which news has popped up', function () {
    [, $buyer] = dealIn(DealState::Deliver);

    $item = $this->actingAs($buyer)->getJson('/notices')->assertOk()->json('0');
    expect($item['popped'])->toBeFalse();

    $this->postJson(route('notices.popped'), ['keys' => [$item['key']]])->assertNoContent();

    expect($this->getJson('/notices')->json('0.popped'))->toBeTrue();
});

it('takes only deal keys', function () {
    $this->actingAs(person())->postJson(route('notices.popped'), ['keys' => ['<script>']])->assertStatus(422);
});
