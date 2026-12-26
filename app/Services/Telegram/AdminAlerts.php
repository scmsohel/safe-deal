<?php

namespace App\Services\Telegram;

use App\Models\Deal;
use App\Models\User;
use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Cache;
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
        if (! $this->on('signup')) {
            return;
        }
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
        if (! $this->on($needsAdmin ? 'deal_admin' : 'deal_events')) {
            return;
        }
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
        if ($event === 'payment_submitted' && (int) $deal->amount >= (int) config('safedeal.alert_big_amount')) {
            $box[] = __('telegram.big_deal', [], 'bn');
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

        $buttons = $event === 'payment_submitted' ? self::paymentButtons($deal->id) : [];
        // The admin can answer a call for help from Telegram: a reply to this message goes into the deal chat.
        $replyable = in_array($event, ['dispute_opened', 'seller_cannot_deliver'], true);
        if ($replyable) {
            $lines[] = '<i>'.__('telegram.reply_hint', [], 'bn').'</i>';
        }

        $text = implode("\n", $lines);
        $dealId = $deal->id;
        $this->afterCommit(fn () => $this->telegram->send($text, $buttons, $replyable ? fn (int $id) => Cache::put('tg:deal:'.$id, $dealId, now()->addDays(14)) : null));
    }

    /** A person wrote in a deal that is waiting for the admin: show it, and let the admin answer from Telegram. */
    public function chatMessage(Deal $deal, User $author, string $body): void
    {
        if (! $this->on('deal_admin')) {
            return;
        }
        if (! $this->telegram->configured()) {
            return;
        }
        $text = __('telegram.chat_message', [
            'code' => $this->e($deal->code), 'title' => $this->e($deal->title), 'who' => $this->who($author), 'body' => $this->e(mb_substr($body, 0, 800)),
        ], 'bn')."\n<i>".__('telegram.reply_hint', [], 'bn').'</i>'."\n".'<a href="'.route('deals.show', $deal->code).'">'.__('telegram.open_deal', [], 'bn').'</a>';
        $dealId = $deal->id;
        $this->afterCommit(fn () => $this->telegram->send($text, [], fn (int $id) => Cache::put('tg:deal:'.$id, $dealId, now()->addDays(14))));
    }

    /** @return list<list<array{text: string, callback_data: string}>> */
    public static function paymentButtons(int $dealId): array
    {
        return [[
            ['text' => "\u{2705} ".__('telegram.btn_pay_ok', [], 'bn'), 'callback_data' => "pay:ok:{$dealId}"],
            ['text' => "\u{274C} ".__('telegram.btn_pay_no', [], 'bn'), 'callback_data' => "pay:no:{$dealId}"],
        ]];
    }

    /** @return list<list<array{text: string, callback_data: string}>> */
    public static function decisionButtons(string $kind, int $id): array
    {
        return [[
            ['text' => "\u{2705} ".__('telegram.btn_approve', [], 'bn'), 'callback_data' => "{$kind}:ok:{$id}"],
            ['text' => "\u{274C} ".__('telegram.btn_reject', [], 'bn'), 'callback_data' => "{$kind}:no:{$id}"],
        ]];
    }

    public function kycSubmitted(User $user, \App\Models\KycSubmission $sub): void
    {
        if (! $this->on('kyc')) {
            return;
        }
        $this->plain('kyc_submitted', ['who' => $this->who($user)], route('kyc.review.show', $sub), 'open_kyc', self::decisionButtons('kyc', $sub->id));
    }

    public function kycDecided(User $admin, \App\Models\KycSubmission $sub, string $status, ?string $reason): void
    {
        if (! $this->on('kyc')) {
            return;
        }
        $key = $status === 'verified' ? 'kyc_approved' : 'kyc_rejected';
        $this->plain($key, ['who' => $this->who($sub->user), 'by' => $this->who($admin), 'reason' => $this->e((string) $reason)], route('kyc.review.show', $sub), 'open_kyc');
    }

    public function phoneAsked(User $user, \App\Models\PhoneRequest $request): void
    {
        if (! $this->on('phone')) {
            return;
        }
        $this->plain('phone_asked', ['who' => $this->who($user)], route('phone.review'), 'open_phone', self::decisionButtons('ph', $request->id));
    }

    public function phoneDecided(User $admin, \App\Models\PhoneRequest $request, string $status, ?string $reason): void
    {
        if (! $this->on('phone')) {
            return;
        }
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
        if (! $this->on('profile')) {
            return;
        }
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
    // ------------------------------------------------------------------ step 4: system and safety alerts

    /** The site broke (HTTP 500 or a failed job). The same problem is reported once per 15 minutes. Never the query string, never user data. */
    public function serverError(\Throwable $e, ?string $path): void
    {
        if (! $this->on('error')) {
            return;
        }
        if (! $this->telegram->configured()) {
            return;
        }
        $where = basename($e->getFile()).':'.$e->getLine();
        if (! Cache::add('tg:err:'.md5(get_class($e).$where), 1, now()->addMinutes(15))) {
            return;
        }
        $text = __('telegram.server_error', [
            'page' => $this->e($path ?? '-'),
            'type' => $this->e(class_basename($e)),
            'why' => $this->e($this->telegram->clean(mb_substr($e->getMessage(), 0, 300))),
            'where' => $this->e($where),
        ], 'bn');
        $this->telegram->send($text);
    }

    public function diskFull(int $percent, string $freeText): void
    {
        if (! $this->on('disk')) {
            return;
        }
        $this->once('tg:disk', 1440, __('telegram.disk_full', ['percent' => $percent, 'free' => $freeText], 'bn'));
    }

    /** Free text from a script (for example a backup that failed): `php artisan safedeal:telegram-notify "..."`. */
    public function custom(string $message): void
    {
        $this->telegram->send('<b>'.$this->e($this->telegram->clean($message)).'</b>');
    }

    /** A low rating (1 or 2 stars) deserves a look: it may be a scam or a fight. */
    public function lowRating(Deal $deal, User $rater, float $stars, ?string $comment): void
    {
        if (! $this->on('rating')) {
            return;
        }
        if (! $this->telegram->configured() || $stars > 2) {
            return;
        }
        $text = __('telegram.low_rating', [
            'stars' => rtrim(rtrim(number_format($stars, 1), '0'), '.'),
            'code' => $this->e($deal->code),
            'who' => $this->who($rater),
            'comment' => filled($comment) ? $this->e(mb_substr($comment, 0, 400)) : '-',
        ], 'bn')."\n\n".'<a href="'.route('deals.show', $deal->code).'">'.__('telegram.open_deal', [], 'bn').'</a>';
        $this->afterCommit(fn () => $this->telegram->send($text));
    }

    /** Things that look like cheating: a used TrxID, a NID number that another account already holds. Sent at once (the action itself is refused). */
    public function suspicious(string $kind, User $user, ?Deal $deal = null): void
    {
        if (! $this->on('suspicious')) {
            return;
        }
        if (! $this->telegram->configured()) {
            return;
        }
        $text = __('telegram.suspicious_'.$kind, ['who' => $this->who($user), 'code' => $deal ? $this->e($deal->code) : '-'], 'bn');
        if ($deal) {
            $text .= "\n\n".'<a href="'.route('deals.show', $deal->code).'">'.__('telegram.open_deal', [], 'bn').'</a>';
        }
        $this->telegram->send($text);
    }

    /** @param array<string, int> $n */
    public function dailySummary(array $n): void
    {
        if (! $this->on('daily')) {
            return;
        }
        $this->telegram->send(__('telegram.daily', $n + ['date' => now()->format('d/m/Y')], 'bn'));
    }

    /** A visitor wrote in the help bot's live chat. The admin answers by replying to this Telegram message. */
    public function supportMessage(\App\Models\SupportChat $chat, string $body, bool $first): void
    {
        if (! $this->telegram->configured() || ! $this->on('support')) {
            return;
        }
        $who = $chat->user ? $this->who($chat->user) : __('telegram.support_guest', [], 'bn');
        $text = __($first ? 'telegram.support_new' : 'telegram.support_more', [
            'who' => $who, 'body' => $this->e(mb_substr($body, 0, 800)),
        ], 'bn')."\n<i>".__('telegram.support_hint', [], 'bn').'</i>';
        $chatId = $chat->id;
        // Not after-commit: a chat message has no transaction to wait for, and the visitor is waiting.
        $this->telegram->send($text, [], fn (int $id) => Cache::put('tg:support:'.$id, $chatId, now()->addDays(14)));
    }

    private function once(string $key, int $minutes, string $text): void
    {
        if ($this->telegram->configured() && Cache::add($key, 1, now()->addMinutes($minutes))) {
            $this->telegram->send($text);
        }
    }

    private function plain(string $key, array $params, string $url, string $linkKey, array $buttons = []): void
    {
        if (! $this->telegram->configured()) {
            return;
        }
        $text = __('telegram.'.$key, $params, 'bn')."\n\n".'<a href="'.$url.'">'.__('telegram.'.$linkKey, [], 'bn').'</a>';
        $this->afterCommit(fn () => $this->telegram->send($text, $buttons));
    }

    private function who(?User $u): string
    {
        return $u ? '@'.$this->e((string) ($u->username ?: $u->name)) : '-';
    }

    private function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** Has the admin switched this kind of alert on? (admin page "Telegram alerts"; on by default) */
    private function on(string $group): bool
    {
        return (int) app(SettingsService::class)->get('tg_alert_'.$group) === 1;
    }

    private function afterCommit(\Closure $fn): void
    {
        DB::afterCommit($fn);
    }
}
