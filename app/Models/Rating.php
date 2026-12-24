<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rating extends Model
{
    // Created only through DealService, so nothing is mass-assigned from a request.
    protected $guarded = [];


    protected function casts(): array
    {
        return ['hidden_at' => 'datetime', 'stars' => 'float'];
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function rater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rater_id');
    }
}
