<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Only admins can open the Filament admin panel.
     * is_admin is not mass assignable on purpose: set it only through
     * `php artisan safedeal:make-admin` or inside admin code.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_admin;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'blocked_at' => 'datetime',
            'profile_completed_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'notices_cleared_at' => 'datetime',
            'popped_notices' => 'array',
            'kyc_verified_at' => 'datetime',
            'show_phone' => 'boolean',
            'buy_blocked' => 'boolean',
            'sell_blocked' => 'boolean',
        ];
    }

    /**
     * The contact details everyone must give: needed for the blue seal and for selling.
     *
     * @return list<string>
     */
    public function missingInfo(): array
    {
        return array_values(array_filter(
            ['phone', 'whatsapp'],
            fn (string $field) => blank($this->{$field}),
        ));
    }

    /**
     * What a seller still has to give: the contacts, plus where to send the money.
     *
     * @return list<string>
     */
    public function missingSellInfo(): array
    {
        $payout = blank($this->payout_method) || blank($this->payout_number) ? ['payout_number'] : [];

        return [...$this->missingInfo(), ...$payout];
    }

    /** The blue seal needs NID checked by the admin (KYC) and mobile and WhatsApp on the account. */
    public function isVerified(): bool
    {
        // The admin is the one who verifies others, so always carries the seal.
        return $this->is_admin || ($this->kyc_status === 'verified' && filled($this->phone) && filled($this->whatsapp));
    }

    /** @return HasMany<Deal, $this> */
    public function dealsAsBuyer(): HasMany
    {
        return $this->hasMany(Deal::class, 'buyer_id');
    }

    /** @return HasMany<Deal, $this> */
    public function dealsAsSeller(): HasMany
    {
        return $this->hasMany(Deal::class, 'seller_id');
    }

    /** @return HasMany<Rating, $this> */
    public function ratingsReceived(): HasMany
    {
        return $this->hasMany(Rating::class, 'ratee_id');
    }

    /** @return HasMany<KycSubmission, $this> */
    public function kycSubmissions(): HasMany
    {
        return $this->hasMany(KycSubmission::class);
    }
}
