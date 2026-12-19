<?php

use App\Models\User;
use Filament\Panel;

it('lets only admins into the admin panel', function () {
    $panel = Mockery::mock(Panel::class);

    $admin = (new User)->forceFill(['is_admin' => true]);
    $user = (new User)->forceFill(['is_admin' => false]);

    expect($admin->canAccessPanel($panel))->toBeTrue()
        ->and($user->canAccessPanel($panel))->toBeFalse();
});

it('cannot make a user admin through mass assignment', function () {
    $user = new User(['name' => 'X', 'email' => 'x@example.com', 'password' => 'secret123', 'is_admin' => true]);

    expect((bool) $user->is_admin)->toBeFalse();
});
