<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DealEvent extends Model
{
    // Created only through DealService, so nothing is mass-assigned from a request.
    protected $guarded = [];

    public $timestamps = false;

    protected static function booted(): void
    {
        // Every state change, rating, report and deadline note writes one of these rows.
        static::created(fn (self $e) => \App\Broadcasting\DealBroadcaster::notify($e->deal));
    }

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
