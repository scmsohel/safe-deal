<?php

use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the help bot on the home page with answers filled from the admin settings', function () {
    app(SettingsService::class)->update(['pay_hours' => 7, 'fee_percent' => 2.5, 'fee_minimum' => 30]);

    $this->withoutVite()->get('/')
        ->assertOk()
        ->assertSee('sd-help-fab', false)
        ->assertSee(trans('help.name', [], 'bn'))
        ->assertSee('2.5%', false);
});

it('does not show the help bot on a deal page, where the deal chat uses the corner', function () {
    [$deal, $buyer] = dealIn(App\Enums\DealState::Pay);

    $this->withoutVite()->actingAs($buyer)->get(route('deals.show', $deal->code))->assertOk()->assertDontSee('sd-help-fab', false);
});
