<?php

namespace App\Models;

use App\Enums\DealState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Deal extends Model
{
    // Created and changed only through App\Services\Deals\DealService.
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'state' => DealState::class,
            'due_at' => 'datetime',
            'state_changed_at' => 'datetime',
            'invite_expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function invitee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invitee_id');
    }

    /** Deals this user may see: their own, plus invitations sent to them. */
    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $q, User $user): void
    {
        $q->where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id)
            ->orWhere(fn ($q) => $q->where('state', DealState::Invite->value)->where('invitee_id', $user->id)));
    }

    /**
     * A person who is not in the deal yet may open it while it is an open invitation:
     * anyone with the link, or only the chosen person when the creator picked one.
     */
    public function isOpenInviteFor(User $user): bool
    {
        return $this->state === DealState::Invite
            && $user->id !== $this->creator_id
            && ($this->invitee_id === null || $this->invitee_id === $user->id);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(DealMessage::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(DealEvent::class);
    }

    public function serviceReviews(): HasMany
    {
        return $this->hasMany(ServiceReview::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    /** buyer, seller, admin or null for someone who is not part of the deal. */
    public function roleOf(User $user): ?string
    {
        return match (true) {
            $user->id === $this->buyer_id => 'buyer',
            $user->id === $this->seller_id => 'seller',
            (bool) $user->is_admin => 'admin',
            default => null,
        };
    }

    /** Whose turn it is: buyer, seller, admin, or null when nobody has to act (invite, finished). */
    public function waitingFor(): ?string
    {
        return match ($this->state) {
            DealState::Pay, DealState::Check => 'buyer',
            DealState::Deliver, DealState::Redo => 'seller',
            DealState::Verify, DealState::Dispute, DealState::Payout, DealState::Refund => 'admin',
            default => null,
        };
    }

    /** True when this user has something to do on the deal right now. */
    public function needsAction(User $user): bool
    {
        if ($this->state === DealState::Invite) {
            return $this->invitee_id !== null && $this->invitee_id === $user->id;
        }

        $who = $this->waitingFor();
        if ($who === null) {
            return false;
        }

        return $who === 'admin' ? (bool) $user->is_admin : $this->roleOf($user) === $who;
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null && $this->due_at->isPast() && ! $this->state->isFinished();
    }

    /** Who pays the fee, from the deal terms: buyer, seller or split. */
    public const FEE_PAYERS = ['buyer', 'seller', 'split'];

    /** The part of the fee the buyer adds on top of the amount. With a split the buyer takes the extra taka of an odd fee. */
    public function feeBuyerShare(): int
    {
        return match ($this->fee_payer) {
            'buyer' => $this->fee_amount,
            'split' => intdiv($this->fee_amount + 1, 2),
            default => 0,
        };
    }

    /** The part of the fee taken out of the seller's money. */
    public function feeSellerShare(): int
    {
        return $this->fee_amount - $this->feeBuyerShare();
    }

    /** What the buyer must send to the admin: the amount plus the buyer's share of the fee. */
    public function buyerPayAmount(): int
    {
        return $this->amount + $this->feeBuyerShare();
    }

    /** What the admin sends to the seller: the amount minus the seller's share of the fee. */
    public function sellerPayoutAmount(): int
    {
        return $this->amount - $this->feeSellerShare();
    }
}
