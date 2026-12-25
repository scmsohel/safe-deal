<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('has no three-line menu button; a guest gets sign up in the header', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('sd-menubtn', false)
        ->assertSee('href="'.route('register').'" class="sd-btn sd-btn-primary sd-btn-sm">', false);
});
