<?php

namespace App\Services\Telegram;

use App\Exceptions\DealException;
use App\Models\Deal;
use App\Models\KycSubmission;
use App\Models\PhoneRequest;
use App\Models\SupportChat;
use App\Services\Support\SupportChatService;
use App\Models\User;
use App\Services\Deals\DealService;
use App\Services\Kyc\KycService;
use App\Services\Settings\SettingsService;
use App\Services\Users\PhoneRequestService;
use Illuminate\Support\Facades\Cache;

/**
 * What the admin does from Telegram: buttons under an alert (approve, reject) and replies (a reason, or an answer for a deal chat).
 * Safety: the webhook has a secret in its address and in a header (TelegramWebhookController); here every update must also
 * come from the admin's own chat; the actions run as the admin account that connected the bot, through the same services
 * as the website, so all the normal rules and history entries apply. A payment can only be approved after a second tap.
 */
class TelegramBot
{
    public function __construct(
        private TelegramNotifier $tg,
        private DealService $deals,
        private KycService $kyc,
        private PhoneRequestService $phones,
        private SettingsService $settings,
    ) {}

    /** @param array<string, mixed> $update */
    public function handle(array $update): void
    {
        if (! $this->tg->configured()) {
            return;
        }
        // Telegram may send the same update again: do it once.
        if (isset($update['update_id']) && ! Cache::add('tg:upd:'.$update['update_id'], 1, now()->addDay())) {
            return;
        }

        if (isset($update['callback_query'])) {
            $this->callback($update['callback_query']);
        } elseif (isset($update['message'])) {
            $this->message($update['message']);
        }
    }

    /** @param array<string, mixed> $cb */
    private function callback(array $cb): void
    {
        $id = (string) ($cb['id'] ?? '');
        $chat = (string) ($cb['message']['chat']['id'] ?? '');
        $from = (string) ($cb['from']['id'] ?? '');
        if ($chat !== $this->tg->chatId() || $from !== $this->tg->chatId()) {
            return; // not the admin: ignore silently
        }
        $messageId = (int) ($cb['message']['message_id'] ?? 0);
        $admin = $this->admin();
        if (! $admin) {
            $this->answer($id, __('telegram.toast_no_admin', [], 'bn'));

            return;
        }

        [$kind, $act, $target] = array_pad(explode(':', (string) ($cb['data'] ?? '')), 3, '');
        $targetId = (int) $target;

        try {
            match ($kind.':'.$act) {
                'pay:ok' => $this->sure($id, $messageId, $targetId),
                'pay:back' => $this->restore($id, $messageId, AdminAlerts::paymentButtons($targetId)),
                'pay:yes' => $this->payYes($id, $messageId, $admin, $targetId),
                'pay:no', 'kyc:no', 'ph:no' => $this->askReason($id, $messageId, $kind, $targetId),
                'kyc:ok' => $this->kycOk($id, $messageId, $admin, $targetId),
                'ph:ok' => $this->phoneOk($id, $messageId, $admin, $targetId),
                default => $this->answer($id, ''),
            };
        } catch (DealException $e) {
            $this->answer($id, '');
            $this->tg->sendNow(__('telegram.failed', ['why' => htmlspecialchars($e->userMessage(), ENT_QUOTES | ENT_HTML5)], 'bn'));
        }
    }

    // ------------------------------------------------------------------ button actions

    private function sure(string $cb, int $messageId, int $dealId): void
    {
        $this->setButtons($messageId, [[
            ['text' => "\u{2705} ".__('telegram.btn_yes', [], 'bn'), 'callback_data' => "pay:yes:{$dealId}"],
            ['text' => "\u{21A9} ".__('telegram.btn_back', [], 'bn'), 'callback_data' => "pay:back:{$dealId}"],
        ]]);
        $this->answer($cb, __('telegram.sure_pay', [], 'bn'), true);
    }

    /** @param list<list<array{text: string, callback_data: string}>> $buttons */
    private function restore(string $cb, int $messageId, array $buttons): void
    {
        $this->setButtons($messageId, $buttons);
        $this->answer($cb, '');
    }

    private function payYes(string $cb, int $messageId, User $admin, int $dealId): void
    {
        $deal = Deal::find($dealId) ?? throw new DealException('wrong_state');
        $this->deals->confirmPayment($deal, $admin);
        $this->setButtons($messageId, []);
        $this->answer($cb, __('telegram.toast_done', [], 'bn'));
    }

    private function kycOk(string $cb, int $messageId, User $admin, int $id): void
    {
        $sub = KycSubmission::find($id) ?? throw new DealException('kyc_not_pending');
        $this->kyc->approve($admin, $sub);
        $this->setButtons($messageId, []);
        $this->answer($cb, __('telegram.toast_done', [], 'bn'));
    }

    private function phoneOk(string $cb, int $messageId, User $admin, int $id): void
    {
        $request = PhoneRequest::find($id);
        if (! $request || ! $this->phones->approve($admin, $request)) {
            throw new DealException('wrong_state');
        }
        $this->setButtons($messageId, []);
        $this->answer($cb, __('telegram.toast_done', [], 'bn'));
    }

    /** A rejection needs a reason: ask for it, and remember what the answer is for. */
    private function askReason(string $cb, int $messageId, string $kind, int $targetId): void
    {
        $this->answer($cb, __('telegram.toast_ask', [], 'bn'));
        $this->tg->sendNow(__('telegram.ask_reason', [], 'bn'), [], fn (int $promptId) => Cache::put(
            'tg:prompt:'.$promptId, ['kind' => $kind, 'id' => $targetId, 'orig' => $messageId], now()->addDay(),
        ), forceReply: true);
    }

    // ------------------------------------------------------------------ replies

    /** @param array<string, mixed> $m */
    private function message(array $m): void
    {
        $chat = (string) ($m['chat']['id'] ?? '');
        $from = (string) ($m['from']['id'] ?? '');
        if ($chat !== $this->tg->chatId() || $from !== $this->tg->chatId()) {
            return;
        }
        $text = trim((string) ($m['text'] ?? ''));
        $replyTo = (int) ($m['reply_to_message']['message_id'] ?? 0);

        if ($text === '/start') {
            $this->tg->sendNow(__('telegram.connected', [], 'bn'));

            return;
        }
        if ($text === '' || $replyTo === 0) {
            return;
        }
        $admin = $this->admin();
        if (! $admin) {
            $this->tg->sendNow(__('telegram.toast_no_admin', [], 'bn'));

            return;
        }

        try {
            if ($prompt = Cache::pull('tg:prompt:'.$replyTo)) {
                $this->rejectWithReason($admin, $prompt, $text);
            } elseif ($supportId = Cache::get('tg:support:'.$replyTo)) {
                $chat = SupportChat::find($supportId) ?? throw new DealException('wrong_state');
                app(SupportChatService::class)->agentReply($chat, $text);
                $this->tg->confirm(__('telegram.sent_to_visitor', [], 'bn'), (int) ($m['message_id'] ?? 0));
            } elseif ($dealId = Cache::get('tg:deal:'.$replyTo)) {
                $deal = Deal::find($dealId) ?? throw new DealException('wrong_state');
                $this->deals->postMessage($deal, $admin, $text);
                $this->tg->confirm(__('telegram.sent_to_chat', [], 'bn'), (int) ($m['message_id'] ?? 0));
            }
        } catch (DealException $e) {
            $this->tg->sendNow(__('telegram.failed', ['why' => htmlspecialchars($e->userMessage(), ENT_QUOTES | ENT_HTML5)], 'bn'));
        }
    }

    /** @param array{kind: string, id: int, orig: int} $prompt */
    private function rejectWithReason(User $admin, array $prompt, string $reason): void
    {
        match ($prompt['kind']) {
            'pay' => $this->deals->rejectPayment(Deal::find($prompt['id']) ?? throw new DealException('wrong_state'), $admin, $reason),
            'kyc' => $this->kyc->reject($admin, KycSubmission::find($prompt['id']) ?? throw new DealException('kyc_not_pending'), $reason),
            'ph' => ($p = PhoneRequest::find($prompt['id'])) && $this->phones->reject($admin, $p, $reason) ? null : throw new DealException('wrong_state'),
        };
        $this->setButtons((int) $prompt['orig'], []);
        $this->tg->sendNow(__('telegram.rejected_by_reply', [], 'bn'));
    }

    // ------------------------------------------------------------------ helpers

    /** The website account the Telegram actions run as: the admin who connected the bot. */
    private function admin(): ?User
    {
        $id = (int) $this->settings->get('telegram_admin_user_id');
        $user = $id ? User::find($id) : null;

        return $user && $user->is_admin && ! $user->blocked_at ? $user : null;
    }

    /** @param list<list<array{text: string, callback_data: string}>> $buttons */
    private function setButtons(int $messageId, array $buttons): void
    {
        $this->tg->call('editMessageReplyMarkup', [
            'chat_id' => $this->tg->chatId(), 'message_id' => $messageId, 'reply_markup' => ['inline_keyboard' => $buttons],
        ]);
    }

    private function answer(string $callbackId, string $text, bool $alert = false): void
    {
        if ($callbackId !== '') {
            $this->tg->call('answerCallbackQuery', ['callback_query_id' => $callbackId, 'text' => $text, 'show_alert' => $alert]);
        }
    }
}
