<?php

namespace App\Http\Controllers;

use App\Services\Telegram\TelegramBot;
use App\Services\Telegram\TelegramNotifier;
use App\Services\Telegram\TelegramSetup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Telegram calls this address when the admin presses a button or replies. Two secrets must match: the one in the address
 * and the one in the X-Telegram-Bot-Api-Secret-Token header (both set by "Connect two-way" on the admin Telegram page).
 * A wrong secret gets a plain 404, like a page that does not exist.
 */
class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, string $secret, TelegramBot $bot, TelegramSetup $setup, TelegramNotifier $tg): JsonResponse
    {
        $saved = $setup->webhookSecret();
        abort_if($saved === '' || ! hash_equals($saved, $secret) || ! hash_equals($saved, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 404);

        try {
            $bot->handle($request->json()->all());
        } catch (Throwable $e) {
            Log::warning('Telegram webhook problem: '.$tg->clean($e->getMessage()));
        }

        // Always 200: otherwise Telegram sends the same update again and again.
        return response()->json(['ok' => true]);
    }
}
