<?php

namespace App\Services\Telegram;

use App\Models\Deal;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * What the admin hears about on Telegram. Messages are in Bangla (lang/bn/telegram.php) and carry no phone numbers,
 * NID data or passwords. Sent only after the database transaction has been saved.
 */
class AdminAlerts
{
    /** Deal events that reach the admin, with a mark for "the admin has to do something". */
    private const DEAL_EVENTS = [
        'created' => ["\u{1F195}", false],
        'accepted' => ["\u{1F91D}", false],
        'declined' => ["\u{1F6AB}", false],
        'payment_submitted' => ["\u{1F4B8}", true],
        'payment_confirmed' => ["\u{2705}", false],
        'payment_rejected' => ["\u{274C}", false],
        'seller_cannot_deliver' => ["\u{26A0}\u{FE0F}", true],
        'refund_requested' => ["\u{1F501}", true],
        'received_confirmed' => ["\u{1F4B0}", true],
        'dispute_opened' => ["\u{1F198}", true],
        'released_after_deadline' => ["\u{23F0}", true],
        'decided_seller' => ["\u{1F4B0}", true],
        'decided_refund' => ["\u{1F501}", true],
        'decided_redo' => ["\u{1F527}", false],
        'payout_recorded' => ["\u{1F3C1}", false],
        'refund_recorded' => ["\u{1F3C1}", false],
        'admin_cancelled' => ["\u{1F6D1}", false],
        'reported' => ["\u{1F6A9}", true],
        'pay_deadline_missed' => ["\u{231B}", false],
        'verify_overdue' => ["\u{23F0}", true],
    ];

    public function __construct(private TelegramNotifier $telegram) {}

    public function signup(User $user, string $how): void
    {
        if (! $this->telegram->configured()) {
            return;
        }
        $text = __('telegram.signup', [
            'name' => $this->e($user->name),
            'username' => $user->username ? '@'.$this->e($user->username) : '-',
            'how' => __('telegram.how_'.$how, [], 'bn'),
        ], 'bn');
        $this->afterCommit(fn () => $this->telegram->send($text));
    }

    public function dealEvent(Deal $deal, ?User $actor, string $event, ?string $note): void
    {
        if (! isset(self::DEAL_EVENTS[$event]) || ! $this->telegram->configured()) {
            return;
        }
        [$icon, $needsAdmin] = self::DEAL_EVENTS[$event];
        $deal->loadMissing(['buyer', 'seller']);

        $lines = [
            $icon.' <b>'.$this->e(__('room.events.'.$event, [], 'bn')).'</b>'.($needsAdmin ? " \u{2014} ".__('telegram.needs_admin', [], 'bn') : ''),
            __('telegram.deal_line', ['code' => $this->e($deal->code), 'title' => $this->e($deal->title), 'amount' => number_format((int) $deal->amount)], 'bn'),
            __('telegram.parties_line', ['buyer' => $this->who($deal->buyer), 'seller' => $this->who($deal->seller)], 'bn'),
        ];
        if ($actor) {
            $lines[] = __('telegram.actor_line', ['who' => $actor->is_admin ? __('room.admin', [], 'bn') : $this->who($actor)], 'bn');
        }
        if (filled($note)) {
            $lines[] = __('telegram.note_line', ['note' => $this->e(mb_substr((string) $note, 0, 600))], 'bn');
        }
        $lines[] = '<a href="'.route('deals.show', $deal->code).'">'.__('telegram.open_deal', [], 'bn').'</a>';

        $text = implode("\n", $lines);
        $this->afterCommit(fn () => $this->telegram->send($text));
    }

    private function who(?User $u): string
    {
        return $u ? '@'.$this->e((string) ($u->username ?: $u->name)) : '-';
    }

    private function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function afterCommit(\Closure $fn): void
    {
        DB::afterCommit($fn);
    }
}
