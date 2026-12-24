<?php

use App\Filament\Resources\UserResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets the admin open a user profile', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();
    $person = User::factory()->create(['name' => 'Karim Uddin', 'email' => 'karim@example.com']);
    $person->forceFill(['phone' => '01711000000'])->save();

    $this->actingAs($admin)->get(UserResource::getUrl('view', ['record' => $person]))
        ->assertOk()
        ->assertSee('Karim Uddin')
        ->assertSee('karim@example.com')
        ->assertSee('01711000000');

    $this->actingAs($admin)->get(UserResource::getUrl('index'))->assertOk()->assertSee('Karim Uddin');
});

it('does not let a normal member open a user profile', function () {
    $member = User::factory()->create();
    $person = User::factory()->create();

    $this->actingAs($member)->get(UserResource::getUrl('view', ['record' => $person]))->assertForbidden();
});
