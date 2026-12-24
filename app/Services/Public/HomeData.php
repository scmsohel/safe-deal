<?php

namespace App\Services\Public;

use App\Enums\DealState;
use App\Models\Deal;
use App\Models\Rating;
use App\Models\User;
use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Everything the public home page shows. Real numbers only (docs/07-design-system.md):
 * no invented deals, reviews or counters. A list with nothing in it stays empty and the page shows an empty state.
 */
class HomeData
{
    public function __construct(private SettingsService $settings) {}

    /**
     * Live counters: users, verified users, completed deals. All three are shown, unless all are still 0.
     *
     * @return list<array{key: string, value: int}>
     */
    public function counters(): array
    {
        $all = $this->remember('home.counters', fn () => [
            'users' => User::where('is_admin', false)->whereNotNull('profile_completed_at')->count(),
            'verified' => User::where('is_admin', false)->where('kyc_status', 'verified')->whereNotNull('phone')->whereNotNull('whatsapp')->whereNotNull('address')->count(),
            'deals' => Deal::where('state', DealState::Done->value)->count(),
        ]);

        if (array_sum($all) === 0) {
            return [];
        }

        $out = [];
        foreach ($all as $key => $value) {
            $out[] = ['key' => $key, 'value' => (int) $value];
        }

        return $out;
    }

    /**
     * The latest finished deals, names half hidden.
     *
     * @return list<array{category: string, amount: int, seller: string, buyer: string, date: string}>
     */
    public function recentDeals(): array
    {
        return $this->remember('home.deals', function () {
            return Deal::where('state', DealState::Done->value)
                ->with(['seller:id,name,username', 'buyer:id,name,username'])
                ->orderByDesc('completed_at')->orderByDesc('id')->limit(5)->get()
                ->map(fn (Deal $d) => [
                    'category' => $d->category,
                    'amount' => (int) $d->amount,
                    'seller' => $this->mask($d->seller),
                    'buyer' => $this->mask($d->buyer),
                    'date' => ($d->completed_at ?? $d->updated_at)->copy()->timezone(config('safedeal.display_timezone'))->format('d M Y'),
                ])->all();
        });
    }

    /**
     * The latest written reviews that the admin has not hidden.
     *
     * @return list<array{stars: float, comment: string, who: string}>
     */
    public function reviews(): array
    {
        return $this->remember('home.reviews', function () {
            return Rating::whereNull('hidden_at')->whereNotNull('comment')->where('comment', '!=', '')
                ->with('rater:id,name,username')->latest('id')->limit(4)->get()
                ->map(fn (Rating $r) => [
                    'stars' => max(1, min(5, (float) $r->stars)),
                    'comment' => Str::limit(trim((string) $r->comment), 160),
                    'who' => $this->mask($r->rater),
                ])->all();
        });
    }

    /**
     * What the fee calculator needs. Always read fresh, so a change in admin settings shows at once.
     *
     * @return array{basis_points: int, minimum: int, deal_min: int, deal_max: int, new_max: int}
     */
    public function calculator(): array
    {
        return [
            'basis_points' => (int) round(((float) $this->settings->get('fee_percent')) * 100),
            'minimum' => (int) $this->settings->get('fee_minimum'),
            'deal_min' => (int) $this->settings->get('deal_min'),
            'deal_max' => (int) $this->settings->get('deal_max'),
            'new_max' => (int) $this->settings->get('new_account_deal_max'),
        ];
    }

    /**
     * Contact links the admin has filled in. Empty ones are not shown (no placeholder links).
     *
     * @return array<string, string>
     */
    public function contacts(): array
    {
        $out = [];
        foreach (['telegram', 'whatsapp', 'facebook'] as $name) {
            $url = trim((string) $this->settings->get('contact_'.$name));
            if ($url !== '' && str_starts_with($url, 'https://')) {
                $out[$name] = $url;
            }
        }

        return $out;
    }

    /** "ra***": the first two letters of the username, the rest hidden. */
    private function mask(?User $user): string
    {
        $text = (string) ($user?->username ?: $user?->name ?: '?');

        return mb_substr($text, 0, 2).'***';
    }

    /** @template T @param callable(): T $make @return T */
    private function remember(string $key, callable $make): mixed
    {
        return Cache::remember($key, (int) config('safedeal.home_cache_seconds'), $make);
    }
}
