<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['safedeal.home_cache_seconds' => 0]);
});

it('renders the home page in Bangla and English with empty states and no fake data', function () {
    $this->withoutVite()->get('/')
        ->assertOk()
        ->assertSee(trans('home.hero_title_a', [], 'bn'))
        ->assertDontSee(trans('home.recent_title', [], 'bn'));

    $this->withoutVite()->withSession(['locale' => 'en'])->get('/')
        ->assertOk()
        ->assertSee(trans('home.hero_title_a', [], 'en'));
});

it('shows contact cards only for links the admin has set', function () {
    $this->withoutVite()->get('/')->assertDontSee('https://t.me/safedeal_test');

    app(\App\Services\Settings\SettingsService::class)->update(['contact_telegram' => 'https://t.me/safedeal_test']);

    $this->withoutVite()->get('/')->assertSee('https://t.me/safedeal_test');
});

it('shows the YouTube explainer video without loading the player before play', function () {
    $this->withoutVite()->get('/')
        ->assertOk()
        ->assertSee('https://youtu.be/YKCJUxuWO9M', false)
        ->assertSee('<template x-if="playing">', false);
});

it('hides the video when no YouTube id is set', function () {
    config(['safedeal.home_video_youtube_id' => '']);

    $this->withoutVite()->get('/')->assertDontSee('youtu.be', false);
});
