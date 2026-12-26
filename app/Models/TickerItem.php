<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** One own line of the news bar. Shown while it is active and its end date (if any) has not passed. */
class TickerItem extends Model
{
    protected $fillable = ['text_bn', 'text_en', 'active', 'ends_at', 'sort'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'ends_at' => 'datetime'];
    }

    public function scopeLive(Builder $q): Builder
    {
        return $q->where('active', true)->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    /** The text in a language; the other language when this one is empty. */
    public function textFor(string $locale): string
    {
        $main = $locale === 'en' ? $this->text_en : $this->text_bn;
        $other = $locale === 'en' ? $this->text_bn : $this->text_en;

        return trim((string) ($main ?: $other));
    }
}
