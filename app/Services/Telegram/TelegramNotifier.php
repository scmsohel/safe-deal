<?php

namespace App\Services\Telegram;

use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends a message to the admin's Telegram chat. It never throws: a Telegram problem must not break a deal.
 * The bot token is a secret: it is never logged (error texts are cleaned) and never put in a message.
 */
class TelegramNotifier
{
    /** The token saved on the admin Telegram page (encrypted), else the .env one. */
    public function token(): string
    {
        try {
            $saved = (string) app(SettingsService::class)->get('telegram_token_enc');
            if ($saved !== '') {
                return Crypt::decryptString($saved);
            }
        } catch (Throwable $e) {
            // No database yet, or the key changed: fall back to .env.
        }

        return (string) config('services.telegram.token');
    }

    public function chatId(): string
    {
        try {
            $saved = (string) app(SettingsService::class)->get('telegram_chat_id');
            if ($saved !== '') {
                return $saved;
            }
        } catch (Throwable $e) {
        }

        return (string) config('services.telegram.admin_chat_id');
    }

    public function configured(): bool
    {
        return $this->token() !== '' && $this->chatId() !== '';
    }

    /**
     * Queue a message (HTML: only <b>, <i>, <code>, <a>). On a web request it is sent after the page has been answered,
     * so the visitor never waits for Telegram. Elsewhere (commands, tests) it is sent at once.
     *
     * @param  list<list<array{text: string, callback_data: string}>>  $buttons  rows of inline buttons under the message
     * @param  \Closure|null  $onSent  called with the Telegram message id once the message is sent (to remember what it was about)
     */
    public function send(string $html, array $buttons = [], ?\Closure $onSent = null, bool $forceReply = false): void
    {
        if (! $this->configured()) {
            return;
        }
        if (app()->runningInConsole()) {
            $this->sendNow($html, $buttons, $onSent, $forceReply);

            return;
        }
        app()->terminating(fn () => $this->sendNow($html, $buttons, $onSent, $forceReply));
    }

    public function sendNow(string $html, array $buttons = [], ?\Closure $onSent = null, bool $forceReply = false): bool
    {
        if (! $this->configured()) {
            return false;
        }
        $params = [
            'chat_id' => $this->chatId(),
            'text' => mb_substr($html, 0, 3800),
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];
        if ($buttons) {
            $params['reply_markup'] = ['inline_keyboard' => $buttons];
        } elseif ($forceReply) {
            $params['reply_markup'] = ['force_reply' => true];
        }

        $json = $this->call('sendMessage', $params);
        if (! ($json['ok'] ?? false)) {
            return false;
        }
        if ($onSent && isset($json['result']['message_id'])) {
            $onSent((int) $json['result']['message_id']);
        }

        return true;
    }

    /**
     * A short "done" note: sent as a reply to the admin's own message (so it is clear what it is about) and removed after a few seconds,
     * so the chat does not fill up. On the web the waiting happens after the answer was sent, so Telegram is not kept waiting.
     */
    public function confirm(string $html, int $replyTo, int $seconds = 5): void
    {
        if (! $this->configured()) {
            return;
        }
        $params = [
            'chat_id' => $this->chatId(), 'text' => $html, 'parse_mode' => 'HTML',
            'reply_parameters' => ['message_id' => $replyTo, 'allow_sending_without_reply' => true],
        ];
        $json = $this->call('sendMessage', $params);
        $id = (int) ($json['result']['message_id'] ?? 0);
        if ($id === 0) {
            return;
        }
        $delete = function () use ($id, $seconds) {
            if (! app()->runningInConsole()) {
                sleep($seconds);
            }
            $this->call('deleteMessage', ['chat_id' => $this->chatId(), 'message_id' => $id]);
        };
        app()->runningInConsole() ? $delete() : app()->terminating($delete);
    }

    /**
     * Any Telegram bot method. Never throws; returns the answer, or [] when it failed.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function call(string $method, array $params = []): array
    {
        $token = $this->token();
        if ($token === '') {
            return [];
        }

        try {
            $response = Http::timeout(8)->asJson()->post("https://api.telegram.org/bot{$token}/{$method}", $params);
            if (! $response->successful()) {
                Log::warning("Telegram {$method} failed: HTTP ".$response->status().' '.$this->clean(mb_substr($response->body(), 0, 200)));
            }

            return $response->json() ?? [];
        } catch (Throwable $e) {
            Log::warning("Telegram {$method} failed: ".$this->clean($e->getMessage()));

            return [];
        }
    }

    /** Take the secret token out of a text before it is logged. */
    public function clean(string $text): string
    {
        $token = $this->token();

        return $token === '' ? $text : str_replace($token, '***', $text);
    }
}
