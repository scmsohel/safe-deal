<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DealMessage extends Model
{
    // Created only through DealService, so nothing is mass-assigned from a request.
    protected $guarded = [];


    protected static function booted(): void
    {
        static::created(fn (self $m) => \App\Broadcasting\DealBroadcaster::notify($m->deal));
    }

    protected function casts(): array
    {
        return [];
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
