<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One identity check request: details plus three encrypted images. See docs/04-security-and-legal.md. */
class KycSubmission extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'reviewed_at' => 'datetime', 'files_purged_at' => 'datetime'];
    }

    /** The three image columns, by the short name used in URLs. */
    public const IMAGES = ['front' => 'nid_front_path', 'back' => 'nid_back_path', 'selfie' => 'selfie_path'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
