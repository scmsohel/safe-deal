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
     * Queue a message (HTML: only <b>, <i>, <code>, <a>, <blockquote>). On a web request it is sent after the page has been answered,
     * so the visitor never waits for Telegram. Elsewhere (commands, tests) it is sent at once.
     */
    public function send(string $html): void
    {
        if (! $this->configured()) {
            return;
        }
        if (app()->runningInConsole()) {
            $this->sendNow($html);

            return;
        }
        app()->terminating(fn () => $this->sendNow($html));
    }

    public function sendNow(string $html): bool
    {
        if (! $this->configured()) {
            return false;
        }
        $token = $this->token();

        try {
            $response = Http::timeout(8)->asJson()->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $this->chatId(),
                'text' => mb_substr($html, 0, 3800),
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ]);
            if (! $response->successful()) {
                Log::warning('Telegram alert not sent: HTTP '.$response->status().' '.str_replace($token, '***', mb_substr($response->body(), 0, 200)));

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('Telegram alert not sent: '.str_replace($token, '***', $e->getMessage()));

            return false;
        }
    }
}
