<?php

use App\Broadcasting\DealBroadcaster;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Private channels. The browser asks /broadcasting/auth (logged-in session) before it may listen.
Broadcast::channel('deal.{code}', fn (User $user, string $code) => DealBroadcaster::canListen($user, $code));
Broadcast::channel('user.{id}', fn (User $user, string $id) => (string) $user->id === $id);
Broadcast::channel('admins', fn (User $user) => (bool) $user->is_admin);
