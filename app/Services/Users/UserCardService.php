<?php

namespace App\Services\Users;

use App\Models\Deal;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The small "who is this person" card shown when you pick someone to deal with.
 * Only real numbers: completed deals, average rating, and the Verified badge (NID checked and a mobile number).
 */
class UserCardService
{
    /** @param Collection<int, User> $users */
    public function cards(Collection $users): array
    {
        $ids = $users->pluck('id')->all();
        if (! $ids) {
            return [];
        }

        $done = [];
        foreach (['buyer_id', 'seller_id'] as $col) {
            Deal::query()->where('state', 'done')->whereIn($col, $ids)
                ->selectRaw("{$col} as uid, count(*) as n")->groupBy($col)->get()
                ->each(function ($r) use (&$done) {
                    $done[$r->uid] = ($done[$r->uid] ?? 0) + $r->n;
                });
        }

        $ratings = Rating::query()->whereIn('ratee_id', $ids)->whereNull('hidden_at')
            ->selectRaw('ratee_id as uid, avg(stars) as avg_stars, count(*) as n')->groupBy('ratee_id')->get()->keyBy('uid');

        return $users->map(fn (User $u) => [
            'username' => $u->username,
            'name' => $u->name,
            'district' => $u->district ? __('districts.'.$u->district) : '',
            'deals_done' => (int) ($done[$u->id] ?? 0),
            'rating' => isset($ratings[$u->id]) ? round((float) $ratings[$u->id]->avg_stars, 1) : null,
            'rating_count' => (int) ($ratings[$u->id]->n ?? 0),
            'verified' => $u->isVerified(),
            'admin' => (bool) $u->is_admin,
        ])->values()->all();
    }

    public function card(User $user): array
    {
        return $this->cards(collect([$user]))[0];
    }
}
