<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

// Every page now reads the maintenance setting, so the database must exist.
uses(RefreshDatabase::class);

it('shows a success message as a floating toast', function () {
    $this->withSession(['status' => 'Saved well'])->get('/login')
        ->assertOk()
        ->assertSee('sd-toast sd-toast-ok', false)
        ->assertSee('Saved well');
});

it('keeps an error toast until it is closed', function () {
    $this->withSession(['error' => 'Went wrong'])->get('/login')
        ->assertSee('sd-toast sd-toast-bad', false)
        ->assertDontSee('setTimeout(() => show = false', false);
});
