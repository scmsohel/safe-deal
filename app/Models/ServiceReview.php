<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A rating of Safe Deal itself (website and admin), written by a buyer or seller after a finished deal. */
class ServiceReview extends Model
{
    // Created only through DealService::rateService.
    protected $guarded = [];

    protected function casts(): array
    {
        return ['hidden_at' => 'datetime', 'stars' => 'float', 'is_public' => 'boolean'];
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
