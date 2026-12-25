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

        $none = __('telegram.not_joined', [], 'bn');
        $box = [
            __('telegram.deal_title', ['title' => $this->e($deal->title)], 'bn'),
            __('telegram.deal_amount', ['amount' => number_format((int) $deal->amount)], 'bn'),
            __('telegram.deal_buyer', ['who' => $deal->buyer ? $this->who($deal->buyer) : $none], 'bn'),
            __('telegram.deal_seller', ['who' => $deal->seller ? $this->who($deal->seller) : $none], 'bn'),
        ];
        if ($actor) {
            $box[] = __('telegram.deal_actor', ['who' => $actor->is_admin ? __('room.admin', [], 'bn') : $this->who($actor)], 'bn');
        }
        if (filled($note)) {
            $box[] = __('telegram.note_line', ['note' => $this->e(mb_substr((string) $note, 0, 600))], 'bn');
        }
        $box[] = __('telegram.deal_code', ['code' => $this->e($deal->code)], 'bn');

        $lines = [
            $icon.' <b>'.$this->e(__('room.events.'.$event, [], 'bn')).'</b>',
            '',
            '<blockquote>'.implode("\n", $box).'</blockquote>',
        ];
        if ($needsAdmin) {
            $lines[] = __('telegram.needs_admin', [], 'bn');
        }
        $lines[] = '<a href="'.route('deals.show', $deal->code).'">'.__('telegram.open_deal', [], 'bn').'</a>';

        $text = implode("\n", $lines);
        $this->afterCommit(fn () => $this->telegram->send($text));
    }

    public function kycSubmitted(User $user, \App\Models\KycSubmission $sub): void
    {
        $this->plain('kyc_submitted', ['who' => $this->who($user)], route('kyc.review.show', $sub), 'open_kyc');
    }

    public function kycDecided(User $admin, \App\Models\KycSubmission $sub, string $status, ?string $reason): void
    {
        $key = $status === 'verified' ? 'kyc_approved' : 'kyc_rejected';
        $this->plain($key, ['who' => $this->who($sub->user), 'by' => $this->who($admin), 'reason' => $this->e((string) $reason)], route('kyc.review.show', $sub), 'open_kyc');
    }

    public function phoneAsked(User $user): void
    {
        $this->plain('phone_asked', ['who' => $this->who($user)], route('phone.review'), 'open_phone');
    }

    public function phoneDecided(User $admin, \App\Models\PhoneRequest $request, string $status, ?string $reason): void
    {
        $key = $status === 'approved' ? 'phone_approved' : 'phone_rejected';
        $this->plain($key, ['who' => $this->who($request->user), 'by' => $this->who($admin), 'reason' => $this->e((string) $reason)], route('phone.review'), 'open_phone');
    }

    /**
     * A person changed something that matters for safety (name, username, where money is paid).
     *
     * @param  array<string, array{0: ?string, 1: ?string}>  $changes  field => [old, new]
     */
    public function profileChanged(User $user, array $changes): void
    {
        $lines = [];
        foreach ($changes as $field => [$old, $new]) {
            $lines[] = '• '.__('telegram.field_'.$field, [], 'bn').': '.$this->shown($field, $old).' → '.$this->shown($field, $new);
        }
        $this->plain('profile_changed', ['who' => $this->who($user), 'changes' => implode("\n", $lines)], \App\Filament\Resources\UserResource::getUrl('edit', ['record' => $user]), 'open_user');
    }

    /** Payout numbers are masked in a message: the admin sees them on the site, not in a chat history. */
    private function shown(string $field, ?string $value): string
    {
        $value = (string) $value;
        if ($value === '') {
            return '-';
        }
        if ($field === 'payout_number' && mb_strlen($value) > 5) {
            return $this->e(mb_substr($value, 0, 2).str_repeat('*', mb_strlen($value) - 4).mb_substr($value, -2));
        }

        return $this->e($value);
    }

    /** @param array<string, string> $params */
    private function plain(string $key, array $params, string $url, string $linkKey): void
    {
        if (! $this->telegram->configured()) {
            return;
        }
        $text = __('telegram.'.$key, $params, 'bn')."\n\n".'<a href="'.$url.'">'.__('telegram.'.$linkKey, [], 'bn').'</a>';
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
