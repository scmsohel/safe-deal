<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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

    /** The users picked by the admin (used when audience is "users"). */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'coupon_user');
    }

    /** Uses that still count (a use is given back when the deal ends before payment). */
    public function usesCount(): int
    {
        return $this->redemptions()->whereNull('released_at')->count();
    }
}
