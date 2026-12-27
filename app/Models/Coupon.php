<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['tiers' => 'array', 'ends_at' => 'datetime', 'active' => 'boolean'];
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    /** Uses that still count (a use is given back when the deal ends before payment). */
    public function usesCount(): int
    {
        return $this->redemptions()->whereNull('released_at')->count();
    }
}
