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

// 'help' is left out on purpose: its keyword lists have a different length in each language.
it('has the same translation keys in Bangla and English', function () {
    foreach (['common', 'home', 'account', 'districts', 'settings', 'deal', 'room', 'kyc', 'admin', 'notice', 'ticker'] as $file) {
        $bn = array_keys(Arr::dot(trans($file, [], 'bn')));
        $en = array_keys(Arr::dot(trans($file, [], 'en')));

        expect($bn)->toEqualCanonicalizing($en);
    }
});

it('gives the help bot the same questions and answers in both languages', function () {
    $bn = trans('help.items', [], 'bn');
    $en = trans('help.items', [], 'en');

    expect(count($bn))->toBe(count($en));
    foreach ($bn as $i => $item) {
        expect($item['keys'])->not->toBeEmpty()->and($en[$i]['keys'])->not->toBeEmpty();
        // the same placeholders in both languages
        preg_match_all('/:[a-z]+/', $item['a'], $a);
        preg_match_all('/:[a-z]+/', $en[$i]['a'], $b);
        expect($a[0])->toEqualCanonicalizing($b[0]);
    }
});
