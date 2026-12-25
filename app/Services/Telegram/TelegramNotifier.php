<?php

namespace App\Services\Telegram;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends a message to the admin's Telegram chat. It never throws: a Telegram problem must not break a deal.
 * The bot token is a secret: it is never logged (error texts are cleaned) and never put in a message.
 */
class TelegramNotifier
{
    public function configured(): bool
    {
        return filled(config('services.telegram.token')) && filled(config('services.telegram.admin_chat_id'));
    }

    /**
     * Queue a message (HTML: only <b>, <i>, <code>, <a>). On a web request it is sent after the page has been answered,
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
        $token = (string) config('services.telegram.token');

        try {
            $response = Http::timeout(8)->asJson()->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => config('services.telegram.admin_chat_id'),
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
