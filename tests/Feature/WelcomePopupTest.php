<?php

use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function welcome(array $values): void
{
    app(SettingsService::class)->update($values);
}

it('shows the welcome pop-up only when the admin turns it on', function () {
    $this->withoutVite()->get('/')->assertDontSee('sd-welcome', false);

    welcome(['welcome_on' => 1, 'welcome_code' => 'new50']);

    $this->withoutVite()->get('/')->assertSee('sd-welcome', false)->assertSee('NEW50');
});

it('uses the text of the reader\'s language', function () {
    welcome(['welcome_on' => 1, 'welcome_title_bn' => 'বাংলা শিরোনাম', 'welcome_title_en' => 'English title']);

    $this->withoutVite()->get('/')->assertSee('বাংলা শিরোনাম')->assertDontSee('English title');
    $this->withSession(['locale' => 'en'])->withoutVite()->get('/')->assertSee('English title');
});

it('does not show it to the admin', function () {
    welcome(['welcome_on' => 1]);

    $this->withoutVite()->actingAs(person(['is_admin' => true]))->get('/')->assertDontSee('sd-welcome', false);
});
