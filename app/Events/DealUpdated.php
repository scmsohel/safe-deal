<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * "Something changed on this deal." It carries no data on purpose: the browser asks the server
 * for the new page, so nothing private travels over the socket.
 * Sent only after the database transaction is saved, and right away (no queue worker needed).
 */
class DealUpdated implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable;

    /** @param list<int> $userIds the buyer and the seller */
    public function __construct(public string $code, public array $userIds) {}

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('deal.'.$this->code), new PrivateChannel('admins')];
        foreach ($this->userIds as $id) {
            $channels[] = new PrivateChannel('user.'.$id);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'deal.updated';
    }

    /** @return array<string, never> */
    public function broadcastWith(): array
    {
        return [];
    }
}
