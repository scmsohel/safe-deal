<?php

namespace App\Services\Deals;

use App\Enums\DealState;
use App\Exceptions\DealException;
use App\Models\Deal;
use App\Models\DealEvent;
use App\Models\DealMessage;
use App\Models\Delivery;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Rating;
use App\Models\Report;
use App\Models\User;
use App\Services\Settings\Maintenance;
use App\Services\Settings\SettingsService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Every rule of a deal lives here (docs/03-deal-state-machine.md).
 * Controllers, Livewire components and Filament pages only call these methods.
 * Each method runs in one database transaction, locks the deal row, checks who may act
 * and in which state, and writes a deal_events row. A broken rule throws DealException.
 */
class DealService
{
    public function __construct(private SettingsService $settings) {}

    // ------------------------------------------------------------------ limits

    /** Highest deal amount this user may use right now. */
    public function maxAmountFor(User $user): int
    {
        $done = Deal::query()
            ->where('state', DealState::Done->value)
            ->where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))
            ->count();

        return $done >= (int) $this->settings->get('new_account_deals')
            ? (int) $this->settings->get('deal_max')
            : (int) $this->settings->get('new_account_deal_max');
    }

    // ------------------------------------------------------------------ invite

    /**
     * @param  array{title?: string, category?: string, description?: string, terms?: string, amount?: int|string}  $data
     */
    public function create(User $user, string $role, array $data): Deal
    {
        app(Maintenance::class)->assertOpen('deals', $user);
        $this->mustBeAllowedToTrade($user);

        if (! in_array($role, ['buyer', 'seller'], true)) {
            throw new DealException('bad_role');
        }

        if ($role === 'seller') {
            $this->mustBeAllowedToSell($user);
        } else {
            $this->mustBeAllowedToBuy($user);
        }

        $clean = $this->cleanTerms($data);
        $this->checkAmount($clean['amount'], $user);
        if ($role === 'seller') {
            $this->checkSellerAmount($clean['amount'], $user);
        }
        $inviteeId = $this->checkInvitee($user, $data['invitee_id'] ?? null, $clean['amount']);

        $coupon = $data['coupon'] ?? null;

        return DB::transaction(function () use ($user, $role, $clean, $inviteeId, $coupon) {
            $deal = Deal::create($clean + $this->settings->snapshot($clean['amount']) + [
                'invitee_id' => $inviteeId,
                'code' => $this->newCode(),
                'creator_id' => $user->id,
                'buyer_id' => $role === 'buyer' ? $user->id : null,
                'seller_id' => $role === 'seller' ? $user->id : null,
                'state' => DealState::Invite,
                'state_changed_at' => now(),
                'invite_expires_at' => now()->addDays((int) $this->settings->get('invite_days')),
            ]);
            $this->log($deal, $user, 'created', null, DealState::Invite);
            if (filled($coupon)) {
                $off = app(CouponService::class)->apply($deal, $user, (string) $coupon);
                $this->log($deal, $user, 'coupon_applied', DealState::Invite, DealState::Invite, (string) $off);
            }

            return $deal;
        });
    }

    /** The creator may change the terms while the other side has not accepted. */
    public function editTerms(Deal $deal, User $user, array $data): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($user, $data) {
            $this->mustBe($d, DealState::Invite);
            if ($user->id !== $d->creator_id) {
                throw new DealException('not_creator');
            }
            $this->mustBeAllowedToTrade($user);

            $clean = $this->cleanTerms($data);
            $this->checkAmount($clean['amount'], $user);
            if ($d->seller_id === $user->id) {
                $this->checkSellerAmount($clean['amount'], $user);
            }
            $this->checkInvitee($user, $d->invitee_id, $clean['amount']);
            $d->update($clean + $this->settings->snapshot($clean['amount']));
            app(CouponService::class)->reprice($d->refresh());
            $this->log($d, $user, 'terms_edited', DealState::Invite, DealState::Invite);
        });
    }

    /** A buyer or seller types a coupon code while the deal is an invitation (the creator) or waiting for the payment. Nothing after the payment. */
    public function applyCoupon(Deal $deal, User $user, string $code): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($user, $code) {
            $this->mustBe($d, DealState::Invite, DealState::Pay);
            if (! in_array($d->roleOf($user), ['buyer', 'seller'], true) && $d->creator_id !== $user->id) {
                throw new DealException('not_party');
            }
            $this->mustBeAllowedToTrade($user);
            $off = app(CouponService::class)->apply($d, $user, $code);
            $this->log($d, $user, 'coupon_applied', $d->state, $d->state, (string) $off);
        });
    }

    /** The other side accepts. From now the terms are locked and the buyer has pay_hours to pay. */
    public function accept(Deal $deal, User $user): Deal
    {
        app(Maintenance::class)->assertOpen('accept', $user);
        return $this->tx($deal, function (Deal $d) use ($user) {
            $this->mustBe($d, DealState::Invite);
            if ($user->id === $d->creator_id) {
                throw new DealException('own_invite');
            }
            if ($d->invitee_id !== null && $d->invitee_id !== $user->id) {
                throw new DealException('not_invitee');
            }
            if ($d->invite_expires_at && $d->invite_expires_at->isPast()) {
                throw new DealException('invite_expired');
            }
            $this->mustBeAllowedToTrade($user);
            $this->checkAmount($d->amount, $user);

            if ($d->seller_id === null) {
                $this->mustBeAllowedToSell($user);
                $this->checkSellerAmount($d->amount, $user);
            }
            if ($d->buyer_id === null) {
                $this->mustBeAllowedToBuy($user);
            }

            // The creator already holds one role; the person who accepts takes the other.
            $d->buyer_id ??= $user->id;
            $d->seller_id ??= $user->id;
            $d->accepted_at = now();
            $this->move($d, DealState::Pay, $user, 'accepted', null, now()->addHours($d->pay_hours));
        });
    }

    public function decline(Deal $deal, User $user): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($user) {
            $this->mustBe($d, DealState::Invite);
            if ($user->id === $d->creator_id) {
                throw new DealException('own_invite');
            }
            if ($d->invitee_id !== null && $d->invitee_id !== $user->id) {
                throw new DealException('not_invitee');
            }
            $this->move($d, DealState::Cancelled, $user, 'declined');
        });
    }

    public function cancelInvite(Deal $deal, User $user): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($user) {
            $this->mustBe($d, DealState::Invite);
            if ($user->id !== $d->creator_id) {
                throw new DealException('not_creator');
            }
            $this->move($d, DealState::Cancelled, $user, 'invite_cancelled');
        });
    }

    // ------------------------------------------------------------------ payment

    public function submitPayment(Deal $deal, User $buyer, string $method, string $fromNumber, string $trxId): Deal
    {
        app(Maintenance::class)->assertOpen('payments', $buyer);
        $method = strtolower(trim($method));
        $fromNumber = preg_replace('/[\s-]/', '', $fromNumber) ?? '';
        $trxId = strtoupper(trim($trxId));

        try {
            return $this->tx($deal, function (Deal $d) use ($buyer, $method, $fromNumber, $trxId) {
                $this->mustBe($d, DealState::Pay);
                $this->mustBeBuyer($d, $buyer);
                if ($d->due_at && $d->due_at->isPast()) {
                    throw new DealException('deadline_passed');
                }
                if (! in_array($method, config('safedeal.payout_methods'), true)) {
                    throw new DealException('bad_method');
                }
                if (! preg_match('/^01[3-9][0-9]{8}$/', $fromNumber)) {
                    throw new DealException('bad_number');
                }
                if (! preg_match('/^[A-Z0-9]{6,40}$/', $trxId)) {
                    throw new DealException('bad_trx');
                }
                if (Payment::where('trx_id', $trxId)->exists() || Payout::where('trx_id', $trxId)->exists()) {
                    app(\App\Services\Telegram\AdminAlerts::class)->suspicious('trx', $buyer, $d);
                    throw new DealException('trx_used');
                }

                // The unique index on payments.trx_id is the real guard if two requests race.
                Payment::create([
                    'deal_id' => $d->id, 'method' => $method, 'from_number' => $fromNumber,
                    'trx_id' => $trxId, 'status' => 'submitted',
                ]);
                $this->move($d, DealState::Verify, $buyer, 'payment_submitted', null, now()->addHours($d->verify_hours));
            });
        } catch (UniqueConstraintViolationException) {
            throw new DealException('trx_used');
        }
    }

    public function confirmPayment(Deal $deal, User $admin): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($admin) {
            $this->mustBe($d, DealState::Verify);
            $this->mustBeAdmin($admin);

            $payment = $this->currentPayment($d, 'submitted');
            $payment->update(['status' => 'verified', 'verified_by' => $admin->id, 'verified_at' => now()]);
            $this->move($d, DealState::Deliver, $admin, 'payment_confirmed', null, now()->addHours($d->deliver_hours));
        });
    }

    /** Money did not arrive. The TrxID is freed so the buyer can try again with the right one. */
    public function rejectPayment(Deal $deal, User $admin, string $note): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($admin, $note) {
            $this->mustBe($d, DealState::Verify);
            $this->mustBeAdmin($admin);
            $note = $this->required($note, 'note_required');

            $payment = $this->currentPayment($d, 'submitted');
            $payment->update([
                'status' => 'rejected', 'rejected_trx_id' => $payment->trx_id, 'trx_id' => null, 'note' => $note,
            ]);
            $this->move($d, DealState::Pay, $admin, 'payment_rejected', $note, now()->addHours($d->pay_hours));
        });
    }

    // ------------------------------------------------------------------ delivery

    public function deliver(Deal $deal, User $seller, string $body): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($seller, $body) {
            $this->mustBe($d, DealState::Deliver, DealState::Redo);
            $this->mustBeSeller($d, $seller);
            $body = $this->required($body, 'delivery_required', 5000);

            Delivery::create(['deal_id' => $d->id, 'user_id' => $seller->id, 'body' => $body]);
            $this->move($d, DealState::Check, $seller, 'delivered', null, now()->addHours($d->check_hours));
        });
    }

    /** The seller gives up: the buyer gets the full amount back. */
    public function sellerCannotDeliver(Deal $deal, User $seller, string $note = ''): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($seller, $note) {
            $this->mustBe($d, DealState::Deliver, DealState::Redo);
            $this->mustBeSeller($d, $seller);
            $this->move($d, DealState::Refund, $seller, 'seller_cannot_deliver', trim($note) ?: null);
        });
    }

    /** The seller missed the delivery deadline, so the buyer may ask for the money back. */
    public function requestRefundAfterDeadline(Deal $deal, User $buyer): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($buyer) {
            $this->mustBe($d, DealState::Deliver);
            $this->mustBeBuyer($d, $buyer);
            if (! $d->due_at || $d->due_at->isFuture()) {
                throw new DealException('not_overdue');
            }
            $this->move($d, DealState::Refund, $buyer, 'refund_requested');
        });
    }

    // ------------------------------------------------------------------ checking

    public function confirmReceived(Deal $deal, User $buyer): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($buyer) {
            $this->mustBe($d, DealState::Check);
            $this->mustBeBuyer($d, $buyer);
            $this->move($d, DealState::Payout, $buyer, 'received_confirmed');
        });
    }

    public function requestFix(Deal $deal, User $buyer, string $reason): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($buyer, $reason) {
            $this->mustBe($d, DealState::Check);
            $this->mustBeBuyer($d, $buyer);
            $reason = $this->required($reason, 'reason_required');
            if ($d->revisions_used >= $d->max_revisions) {
                throw new DealException('no_fixes_left');
            }
            $d->revisions_used++;
            $this->move($d, DealState::Redo, $buyer, 'fix_requested', $reason, now()->addHours($d->deliver_hours));
        });
    }

    /** Buyer (while checking or in a fix round) or seller (in a fix round) asks the admin to decide. */
    public function callAdmin(Deal $deal, User $user, string $reason): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($user, $reason) {
            $this->mustBe($d, DealState::Check, DealState::Redo);
            $isBuyer = $user->id === $d->buyer_id;
            $isSeller = $user->id === $d->seller_id;
            if (! ($isBuyer || ($isSeller && $d->state === DealState::Redo))) {
                throw new DealException($isSeller ? 'wrong_state' : 'not_party');
            }
            $this->active($user);
            $reason = $this->required($reason, 'reason_required');
            $this->move($d, DealState::Dispute, $user, 'dispute_opened', $reason);
        });
    }

    /** The buyer did not answer in time: the admin may release the money to the seller. */
    public function releaseToSeller(Deal $deal, User $admin): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($admin) {
            $this->mustBe($d, DealState::Check);
            $this->mustBeAdmin($admin);
            if (! $d->due_at || $d->due_at->isFuture()) {
                throw new DealException('not_overdue');
            }
            $this->move($d, DealState::Payout, $admin, 'released_after_deadline');
        });
    }

    /** Admin's decision in a dispute: seller | refund | redo. A written reason is required. */
    public function decide(Deal $deal, User $admin, string $decision, string $note): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($admin, $decision, $note) {
            $this->mustBe($d, DealState::Dispute);
            $this->mustBeAdmin($admin);
            $note = $this->required($note, 'note_required');

            match ($decision) {
                'seller' => $this->move($d, DealState::Payout, $admin, 'decided_seller', $note),
                'refund' => $this->move($d, DealState::Refund, $admin, 'decided_refund', $note),
                'redo' => $this->move($d, DealState::Redo, $admin, 'decided_redo', $note, now()->addHours($d->deliver_hours)),
                default => throw new DealException('bad_decision'),
            };
        });
    }

    // ------------------------------------------------------------------ paying out

    /** The admin has sent the seller's money (amount minus fee) and writes the TrxID. */
    public function recordPayout(Deal $deal, User $admin, string $trxId): Deal
    {
        return $this->payOut($deal, $admin, $trxId, DealState::Payout, 'seller_payout', DealState::Done, 'payout_recorded');
    }

    /** The admin has sent the full amount back to the buyer. */
    public function recordRefund(Deal $deal, User $admin, string $trxId): Deal
    {
        return $this->payOut($deal, $admin, $trxId, DealState::Refund, 'buyer_refund', DealState::Refunded, 'refund_recorded');
    }

    private function payOut(Deal $deal, User $admin, string $trxId, DealState $from, string $type, DealState $to, string $event): Deal
    {
        $trxId = strtoupper(trim($trxId));

        try {
            return $this->tx($deal, function (Deal $d) use ($admin, $trxId, $from, $type, $to, $event) {
                $this->mustBe($d, $from);
                $this->mustBeAdmin($admin);
                if (! preg_match('/^[A-Z0-9]{6,40}$/', $trxId)) {
                    throw new DealException('bad_trx');
                }
                if (Payment::where('trx_id', $trxId)->exists() || Payout::where('trx_id', $trxId)->exists()) {
                    throw new DealException('trx_used');
                }

                if ($type === 'seller_payout') {
                    $seller = $d->seller;
                    if (! $seller?->payout_method || ! $seller->payout_number) {
                        throw new DealException('no_payout_account');
                    }
                    [$method, $number, $amount] = [$seller->payout_method, $seller->payout_number, $d->sellerPayoutAmount()];
                } else {
                    $payment = $this->currentPayment($d, 'verified');
                    [$method, $number, $amount] = [$payment->method, $payment->from_number, $d->buyerPayAmount()];
                }

                Payout::create([
                    'deal_id' => $d->id, 'type' => $type, 'method' => $method, 'to_number' => $number,
                    'amount' => $amount, 'trx_id' => $trxId, 'paid_by' => $admin->id, 'paid_at' => now(),
                ]);
                $d->completed_at = now();
                $this->move($d, $to, $admin, $event);
            });
        } catch (UniqueConstraintViolationException) {
            throw new DealException('trx_used');
        }
    }

    // ------------------------------------------------------------------ admin tools

    /** Admin cancels a deal. Before payment it just ends; after payment the buyer is refunded. */
    public function adminCancel(Deal $deal, User $admin, string $note): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($admin, $note) {
            $this->mustBeAdmin($admin);
            $note = $this->required($note, 'note_required');

            match ($d->state) {
                DealState::Invite, DealState::Pay => $this->move($d, DealState::Cancelled, $admin, 'admin_cancelled', $note),
                DealState::Deliver, DealState::Redo, DealState::Check, DealState::Dispute => $this->move($d, DealState::Refund, $admin, 'admin_cancelled', $note),
                DealState::Verify => throw new DealException('reject_payment_first'),
                default => throw new DealException('wrong_state'),
            };
        });
    }

    /** Give one deal more time. A written reason is required and goes in the log. */
    public function extendTime(Deal $deal, User $admin, int $hours, string $reason): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($admin, $hours, $reason) {
            $this->mustBeAdmin($admin);
            $reason = $this->required($reason, 'reason_required');
            if ($d->state->isFinished() || ! $d->due_at) {
                throw new DealException('wrong_state');
            }
            if ($hours < 1 || $hours > 168) {
                throw new DealException('bad_hours');
            }
            $from = $d->due_at->isPast() ? now() : $d->due_at;
            $d->due_at = $from->copy()->addHours($hours);
            $d->save();
            $this->log($d, $admin, 'time_extended', $d->state, $d->state, "+{$hours}h: {$reason}");
        });
    }

    // ------------------------------------------------------------------ after the deal

    public function rate(Deal $deal, User $user, float $stars, string $comment = ''): Deal
    {
        try {
            return $this->tx($deal, function (Deal $d) use ($user, $stars, $comment) {
                $this->mustBe($d, DealState::Done);
                $this->mustBeParty($d, $user);
                if ($stars < 1 || $stars > 5 || floor($stars * 2) !== $stars * 2) {
                    throw new DealException('bad_stars');
                }
                if (Rating::where('deal_id', $d->id)->where('rater_id', $user->id)->exists()) {
                    throw new DealException('already_rated');
                }
                $comment = trim($comment);
                if (mb_strlen($comment) > 500) {
                    throw new DealException('too_long');
                }
                Rating::create([
                    'deal_id' => $d->id, 'rater_id' => $user->id,
                    'ratee_id' => $user->id === $d->buyer_id ? $d->seller_id : $d->buyer_id,
                    'stars' => $stars, 'comment' => $comment ?: null,
                ]);
                $this->log($d, $user, 'rated', $d->state, $d->state, (string) $stars);
                app(\App\Services\Telegram\AdminAlerts::class)->lowRating($d, $user, $stars, $comment);
            });
        } catch (UniqueConstraintViolationException) {
            throw new DealException('already_rated');
        }
    }

    /** A buyer or seller rates Safe Deal itself (website and admin) once the deal is done. One review per person per deal. */
    public function rateService(Deal $deal, User $user, float $stars, string $comment = ''): Deal
    {
        try {
            return $this->tx($deal, function (Deal $d) use ($user, $stars, $comment) {
                $this->mustBe($d, DealState::Done);
                $this->mustBeParty($d, $user);
                if ($stars < 1 || $stars > 5 || floor($stars * 2) !== $stars * 2) {
                    throw new DealException('bad_stars');
                }
                if (\App\Models\ServiceReview::where('deal_id', $d->id)->where('user_id', $user->id)->exists()) {
                    throw new DealException('already_rated');
                }
                $comment = trim($comment);
                if (mb_strlen($comment) > 500) {
                    throw new DealException('too_long');
                }
                \App\Models\ServiceReview::create(['deal_id' => $d->id, 'user_id' => $user->id, 'stars' => $stars, 'comment' => $comment ?: null, 'is_public' => true]);
                $this->log($d, $user, 'rated_service', $d->state, $d->state, (string) $stars);
                app(\App\Services\Telegram\AdminAlerts::class)->lowRating($d, $user, $stars, $comment, true);
            });
        } catch (UniqueConstraintViolationException) {
            throw new DealException('already_rated');
        }
    }

    public function report(Deal $deal, User $user, string $reason): Deal
    {
        return $this->tx($deal, function (Deal $d) use ($user, $reason) {
            $this->mustBeParty($d, $user);
            $reason = $this->required($reason, 'reason_required');
            Report::create(['deal_id' => $d->id, 'reporter_id' => $user->id, 'reason' => $reason]);
            $this->log($d, $user, 'reported', $d->state, $d->state);
        });
    }

    public function postMessage(Deal $deal, User $user, string $body): DealMessage
    {
        return DB::transaction(function () use ($deal, $user, $body) {
            $d = Deal::query()->whereKey($deal->id)->lockForUpdate()->firstOrFail();
            if ($d->roleOf($user) === null) {
                throw new DealException('not_party');
            }
            $this->active($user);
            $body = $this->required($body, 'message_required', 2000);

            $message = DealMessage::create(['deal_id' => $d->id, 'user_id' => $user->id, 'body' => $body]);
            // While the admin has been called, tell the admin on Telegram (and let a reply there go into this chat).
            if ($d->state === DealState::Dispute && ! $user->is_admin) {
                app(\App\Services\Telegram\AdminAlerts::class)->chatMessage($d, $user, $body);
            }

            return $message;
        });
    }

    // ------------------------------------------------------------------ deadlines (run every minute)

    /** @return array{cancelled: int, reminded: int} */
    public function processDeadlines(): array
    {
        $cancelled = 0;
        $reminded = 0;

        $ids = Deal::query()
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('state', DealState::Pay->value)->where('due_at', '<', now()))
                ->orWhere(fn ($q) => $q->where('state', DealState::Invite->value)->where('invite_expires_at', '<', now()))
                ->orWhere(fn ($q) => $q->where('state', DealState::Verify->value)->where('due_at', '<', now())))
            ->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$cancelled, &$reminded) {
                $d = Deal::query()->whereKey($id)->lockForUpdate()->first();
                if (! $d) {
                    return;
                }

                if ($d->state === DealState::Pay && $d->due_at?->isPast()) {
                    $this->move($d, DealState::Cancelled, null, 'pay_deadline_missed');
                    $cancelled++;
                } elseif ($d->state === DealState::Invite && $d->invite_expires_at?->isPast()) {
                    $this->move($d, DealState::Cancelled, null, 'invite_expired');
                    $cancelled++;
                } elseif ($d->state === DealState::Verify && $d->due_at?->isPast()) {
                    $recent = DealEvent::where('deal_id', $d->id)->where('event', 'verify_overdue')
                        ->where('created_at', '>', now()->subHour())->exists();
                    if (! $recent) {
                        $this->log($d, null, 'verify_overdue', $d->state, $d->state);
                        $reminded++;
                    }
                }
            });
        }

        // Deliver / check overdue: nothing changes by itself. The buyer or the admin decides.
        return ['cancelled' => $cancelled, 'reminded' => $reminded];
    }

    // ------------------------------------------------------------------ internals

    /** Run $fn on the locked, fresh deal inside one transaction, then return the fresh deal. */
    private function tx(Deal $deal, callable $fn): Deal
    {
        return DB::transaction(function () use ($deal, $fn) {
            $d = Deal::query()->whereKey($deal->id)->lockForUpdate()->firstOrFail();
            $fn($d);

            return $d->fresh();
        });
    }

    private function move(Deal $d, DealState $to, ?User $actor, string $event, ?string $note = null, ?Carbon $due = null): void
    {
        $from = $d->state;
        $d->state = $to;
        $d->state_changed_at = now();
        $d->due_at = $due;
        $d->save();
        $this->log($d, $actor, $event, $from, $to, $note);
    }

    private function log(Deal $d, ?User $actor, string $event, ?DealState $from, ?DealState $to, ?string $note = null): void
    {
        DealEvent::create([
            'deal_id' => $d->id, 'actor_id' => $actor?->id, 'event' => $event,
            'from_state' => $from?->value, 'to_state' => $to?->value, 'note' => $note, 'created_at' => now(),
        ]);
        // A deal that ends before the payment gives its coupon use back.
        if ($to === DealState::Cancelled && in_array($from, [DealState::Invite, DealState::Pay], true)) {
            app(CouponService::class)->release($d);
        }
        // Tell the admin on Telegram (does nothing when the bot is not set up).
        app(\App\Services\Telegram\AdminAlerts::class)->dealEvent($d, $actor, $event, $note);
    }

    private function mustBe(Deal $d, DealState ...$states): void
    {
        if (! in_array($d->state, $states, true)) {
            throw new DealException('wrong_state');
        }
    }

    private function active(User $user): void
    {
        if ($user->blocked_at) {
            throw new DealException('blocked');
        }
    }

    private function mustBeBuyer(Deal $d, User $u): void
    {
        if ($u->id !== $d->buyer_id) {
            throw new DealException('not_buyer');
        }
        $this->active($u);
    }

    private function mustBeSeller(Deal $d, User $u): void
    {
        if ($u->id !== $d->seller_id) {
            throw new DealException('not_seller');
        }
        $this->active($u);
    }

    private function mustBeParty(Deal $d, User $u): void
    {
        if ($u->id !== $d->buyer_id && $u->id !== $d->seller_id) {
            throw new DealException('not_party');
        }
        $this->active($u);
    }

    private function mustBeAdmin(User $u): void
    {
        if (! $u->is_admin) {
            throw new DealException('not_admin');
        }
    }

    private function mustBeAllowedToTrade(User $user): void
    {
        $this->active($user);
        if (! $user->profile_completed_at) {
            throw new DealException('profile_incomplete');
        }
        // Identity check (KYC): when the owner turns it on, only approved people can deal.
        if (config('safedeal.require_kyc') && $user->kyc_status !== 'verified') {
            throw new DealException('kyc_required');
        }
        // Phone verification is not built yet. When the flag is on and there is no verified phone, stop.
        if (config('safedeal.require_phone_verified') && empty($user->phone_verified_at)) {
            throw new DealException('phone_not_verified');
        }
    }

    /**
     * Seller rules (owner, 2026-12-23). Rule 1: a person who is not verified may take only a few deals as seller.
     * Buying has no verify rule. Deals count once the other side accepted them (accepted_at set).
     */
    private function mustBeAllowedToSell(User $user): void
    {
        // Rule 3: the admin can stop one person from selling.
        if ($user->sell_blocked) {
            throw new DealException('restricted_sell', ['reason' => $this->restrictionReason($user)]);
        }
        // Buyers must be able to know and reach the seller.
        if ($user->missingSellInfo()) {
            throw new DealException('seller_info_needed');
        }
        if ($user->isVerified()) {
            return;
        }
        $limit = (int) $this->settings->get('unverified_seller_deals');
        $used = Deal::where('seller_id', $user->id)->whereNotNull('accepted_at')->count();
        if ($used >= $limit) {
            throw new DealException('seller_verify_needed');
        }
    }

    /** Rule 3: the admin can stop one person from buying. */
    private function mustBeAllowedToBuy(User $user): void
    {
        if ($user->buy_blocked) {
            throw new DealException('restricted_buy', ['reason' => $this->restrictionReason($user)]);
        }
    }

    private function restrictionReason(User $user): string
    {
        return filled($user->restriction_reason) ? (string) $user->restriction_reason : __('deal.restriction_default');
    }

    /** Seller rule 2: an unverified seller has a lower largest-deal amount. */
    private function checkSellerAmount(int $amount, User $user): void
    {
        // Rule 3: a personal selling limit set by the admin, for verified people too.
        if ($user->sell_max_amount !== null && $amount > $user->sell_max_amount) {
            throw new DealException('restricted_sell_amount', ['max' => number_format($user->sell_max_amount), 'reason' => $this->restrictionReason($user)]);
        }
        if (! $user->isVerified() && $amount > (int) $this->settings->get('unverified_seller_max')) {
            throw new DealException('seller_amount_verify_needed');
        }
    }

    /** The person the creator picked by username must be able to take this deal. Returns their id, or null for a link-only invitation. */
    private function checkInvitee(User $creator, mixed $inviteeId, int $amount): ?int
    {
        if (! $inviteeId) {
            return null;
        }
        $invitee = User::find($inviteeId);
        if (! $invitee || $invitee->id === $creator->id || $invitee->blocked_at || ! $invitee->profile_completed_at) {
            throw new DealException('bad_invitee');
        }
        if ($amount > $this->maxAmountFor($invitee)) {
            throw new DealException('invitee_limit');
        }

        return $invitee->id;
    }

    private function checkAmount(int $amount, User $user): void
    {
        if ($amount < (int) $this->settings->get('deal_min')) {
            throw new DealException('amount_too_low');
        }
        if ($amount > $this->maxAmountFor($user)) {
            throw new DealException('amount_too_high');
        }
    }

    /** @return array{title: string, category: string, description: string, terms: string, amount: int, fee_payer: string} */
    private function cleanTerms(array $data): array
    {
        $title = $this->required((string) ($data['title'] ?? ''), 'title_required', 120);
        $description = $this->required((string) ($data['description'] ?? ''), 'description_required', 3000);
        $terms = $this->required((string) ($data['terms'] ?? ''), 'terms_required', 3000);
        $category = (string) ($data['category'] ?? '');
        if (! in_array($category, config('safedeal.categories'), true)) {
            throw new DealException('bad_category');
        }
        $amount = $data['amount'] ?? null;
        if (! is_numeric($amount) || (int) $amount != $amount) {
            throw new DealException('bad_amount');
        }
        // Not sent (old callers): the seller pays, as before.
        $feePayer = (string) ($data['fee_payer'] ?? 'seller');
        if (! in_array($feePayer, Deal::FEE_PAYERS, true)) {
            throw new DealException('bad_fee_payer');
        }

        return compact('title', 'category', 'description', 'terms') + ['amount' => (int) $amount, 'fee_payer' => $feePayer];
    }

    private function required(string $value, string $reason, int $max = 1000): string
    {
        $value = trim($value);
        if ($value === '') {
            throw new DealException($reason);
        }
        if (mb_strlen($value) > $max) {
            throw new DealException('too_long');
        }

        return $value;
    }

    private function currentPayment(Deal $d, string $status): Payment
    {
        $payment = Payment::where('deal_id', $d->id)->where('status', $status)->latest('id')->first();
        if (! $payment) {
            throw new DealException('no_payment');
        }

        return $payment;
    }

    private function newCode(): string
    {
        do {
            $code = Str::lower(Str::random(10));
        } while (Deal::where('code', $code)->exists());

        return $code;
    }
}
