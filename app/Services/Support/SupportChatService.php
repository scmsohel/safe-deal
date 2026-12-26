<?php

namespace App\Services\Support;

use App\Exceptions\DealException;
use App\Models\SupportChat;
use App\Models\SupportMessage;
use App\Models\User;
use App\Services\Telegram\AdminAlerts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Live chat from the help bot. The visitor writes on the site, the admin reads and answers in Telegram
 * (a reply to the alert), and the visitor's browser picks the answer up within a couple of seconds.
 * The visitor is known only by a secret token kept in their own browser; nobody can read another chat without it.
 */
class SupportChatService
{
    public const MAX_LENGTH = 500;

    public const MAX_MESSAGES = 200;

    /** The site closes a live chat after this long without a message from either side. */
    public const IDLE_SECONDS = 300;

    /**
     * A visitor writes. Starts a new chat when there is no (valid) token yet.
     *
     * @throws DealException `support_empty`, `support_too_long`, `support_limit`, `support_busy`
     */
    public function visitorSend(?User $user, ?string $token, string $body, string $ip): SupportMessage
    {
        $body = trim($body);
        if ($body === '') {
            throw new DealException('support_empty');
        }
        if (mb_strlen($body) > self::MAX_LENGTH) {
            throw new DealException('support_too_long');
        }

        $chat = $token ? SupportChat::where('token', $token)->first() : null;
        if (! $chat) {
            // New chats are limited per address, so nobody can flood the admin's Telegram.
            $key = 'support-new:'.sha1($ip);
            if (RateLimiter::tooManyAttempts($key, 5)) {
                throw new DealException('support_busy');
            }
            RateLimiter::hit($key, 3600);
            $chat = SupportChat::create(['token' => Str::random(40), 'user_id' => $user?->id]);
        } elseif ($user && ! $chat->user_id) {
            $chat->update(['user_id' => $user->id]);
        }
        if ($chat->messages()->count() >= self::MAX_MESSAGES) {
            throw new DealException('support_limit');
        }

        $message = DB::transaction(function () use ($chat, $body) {
            $m = $chat->messages()->create(['from' => 'visitor', 'body' => $body]);
            $chat->update(['last_message_at' => now()]);

            return $m;
        });
        app(AdminAlerts::class)->supportMessage($chat->fresh('user'), $body, $chat->messages()->count() === 1);

        return $message->setRelation('chat', $chat);
    }

    /** The admin answers (from Telegram). */
    public function agentReply(SupportChat $chat, string $body): SupportMessage
    {
        $body = mb_substr(trim($body), 0, 1000);
        if ($body === '') {
            throw new DealException('support_empty');
        }

        return DB::transaction(function () use ($chat, $body) {
            $m = $chat->messages()->create(['from' => 'agent', 'body' => $body]);
            $chat->update(['last_message_at' => now()]);

            return $m;
        });
    }

    /** How long nobody has written in this chat. */
    public function idleSeconds(string $token): int
    {
        $last = SupportChat::where('token', $token)->first()?->last_message_at;

        return $last ? (int) abs(now()->diffInSeconds($last)) : 0;
    }

    /** The messages of a chat after a given id (0 = all), oldest first. Null when the token is not known. */
    public function messagesAfter(string $token, int $after): ?array
    {
        $chat = SupportChat::where('token', $token)->first();
        if (! $chat) {
            return null;
        }

        return $chat->messages()->where('id', '>', $after)->orderBy('id')->limit(100)->get()
            ->map(fn (SupportMessage $m) => ['id' => $m->id, 'from' => $m->from, 'body' => $m->body])->all();
    }
}
