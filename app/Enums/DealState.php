<?php

namespace App\Enums;

/** States of a deal. The rules are in docs/03-deal-state-machine.md. */
enum DealState: string
{
    case Invite = 'invite';
    case Pay = 'pay';
    case Verify = 'verify';
    case Deliver = 'deliver';
    case Check = 'check';
    case Redo = 'redo';
    case Dispute = 'dispute';
    case Payout = 'payout';
    case Refund = 'refund';
    case Done = 'done';
    case Refunded = 'refunded';
    case Cancelled = 'cancelled';

    /** The buyer's money is with the admin in these states. */
    public function holdsMoney(): bool
    {
        return in_array($this, [self::Deliver, self::Redo, self::Check, self::Dispute, self::Payout, self::Refund], true);
    }

    public function isFinished(): bool
    {
        return in_array($this, [self::Done, self::Refunded, self::Cancelled], true);
    }

    /** @return list<string> */
    public static function moneyHeldValues(): array
    {
        return array_map(fn (self $s) => $s->value, array_filter(self::cases(), fn (self $s) => $s->holdsMoney()));
    }

    /** Only for the colour of the badge: wait, action, good or bad. */
    public function tone(): string
    {
        return match ($this) {
            self::Done => 'good',
            self::Refunded, self::Cancelled => 'bad',
            self::Dispute, self::Redo => 'action',
            default => 'wait',
        };
    }
}
