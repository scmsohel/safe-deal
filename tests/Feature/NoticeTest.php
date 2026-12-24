<?php

use App\Models\Notice;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows an admin message under the bell for everyone, even a visitor', function () {
    Notice::create(['title' => 'New feature', 'body' => 'You can now rate deals. Full details here.']);

    $this->get('/')->assertOk()->assertSee('New feature')->assertSee('You can now rate deals. Full details here.');
});

it('says there is no news when there is none', function () {
    $this->get('/')->assertSee(__('notice.empty'));
});

it('lets only an admin open the notifications box in the admin panel', function () {
    $this->actingAs(person())->get('/admin/notices')->assertForbidden();
    $this->actingAs(admin())->get('/admin/notices')->assertOk();
    $this->actingAs(admin())->get('/admin/notices/create')->assertOk();
});
