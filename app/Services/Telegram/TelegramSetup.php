<?php

namespace App\Services\Telegram;

use App\Exceptions\DealException;
use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Throwable;

/** What the admin Telegram page does: check a bot token, find the admin's chat, save both (token encrypted). */
class TelegramSetup
{
    public function __construct(private SettingsService $settings, private TelegramNotifier $notifier) {}

    public function hasSavedToken(): bool
    {
        return (string) $this->settings->get('telegram_token_enc') !== '' || filled(config('services.telegram.token'));
    }

    /** Ask Telegram who this bot is. Returns the bot's username, or null when the token is wrong. */
    public function botName(string $token): ?string
    {
        $json = $this->call($token, 'getMe');

        return ($json['ok'] ?? false) ? (string) ($json['result']['username'] ?? '') : null;
    }

    /** The chat of the last person who wrote to the bot (the admin pressing Start). */
    public function findChatId(string $token): ?string
    {
        $json = $this->call($token, 'getUpdates');
        $id = null;
        foreach (($json['result'] ?? []) as $update) {
            $chat = $update['message']['chat'] ?? null;
            if ($chat && ($chat['type'] ?? '') === 'private') {
                $id = (string) $chat['id'];
            }
        }

        return $id;
    }

    /**
     * Save the token (only when a new one is typed; it is checked with Telegram first) and the chat id.
     *
     * @throws DealException reason `tg_bad_token`
     */
    public function save(?string $newToken, ?string $chatId): void
    {
        $values = ['telegram_chat_id' => trim((string) $chatId)];

        if (filled($newToken)) {
            $token = trim((string) $newToken);
            if (! preg_match('/^\d+:[A-Za-z0-9_-]+$/', $token) || $this->botName($token) === null) {
                throw new DealException('tg_bad_token');
            }
            $values['telegram_token_enc'] = Crypt::encryptString($token);
        }

        $this->settings->update($values);
    }

    /** The token to use for "find my chat": the typed one, else the saved one. */
    public function tokenToUse(?string $typed): string
    {
        return filled($typed) ? trim((string) $typed) : $this->notifier->token();
    }

    /** @return array<string, mixed> */
    private function call(string $token, string $method): array
    {
        try {
            return Http::timeout(8)->get("https://api.telegram.org/bot{$token}/{$method}")->json() ?? [];
        } catch (Throwable $e) {
            return [];
        }
    }
}
