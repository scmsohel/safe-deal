<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;

uses(RefreshDatabase::class);

it('shows Bangla by default', function () {
    $this->withoutVite()->get('/')
        ->assertOk()
        ->assertSee('lang="bn"', false)
        ->assertSee(trans('home.hero_title_a', [], 'bn'));
});

it('switches to English and remembers the choice', function () {
    $this->withoutVite()->get('/lang/en')
        ->assertRedirect('/')
        ->assertSessionHas('locale', 'en')
        ->assertCookie('locale');

    $this->withoutVite()->get('/')
        ->assertSee('lang="en"', false)
        ->assertSee(trans('home.hero_title_a', [], 'en'));
});

it('rejects a language the site does not offer', function () {
    $this->get('/lang/fr')->assertNotFound();
});

it('has the same translation keys in Bangla and English', function () {
    foreach (['common', 'home', 'account', 'districts', 'settings', 'deal', 'room', 'kyc', 'admin', 'notice', 'help'] as $file) {
        $bn = array_keys(Arr::dot(trans($file, [], 'bn')));
        $en = array_keys(Arr::dot(trans($file, [], 'en')));

        expect($bn)->toEqualCanonicalizing($en);
    }
});
