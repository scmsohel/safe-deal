<?php

namespace App\Http\Controllers;

use App\Exceptions\DealException;
use App\Services\Support\SupportChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The two calls the help bot's live chat uses: send a message, and ask for new ones. */
class SupportChatController extends Controller
{
    public function send(Request $request, SupportChatService $support): JsonResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'token' => ['nullable', 'string', 'size:40'],
        ]);

        try {
            $message = $support->visitorSend($request->user(), $data['token'] ?? null, $data['body'], (string) $request->ip());
        } catch (DealException $e) {
            return response()->json(['error' => __('help.errors.'.$e->reason)], 422);
        }

        return response()->json(['token' => $message->chat->token, 'id' => $message->id])->header('Cache-Control', 'no-store');
    }

    public function poll(Request $request, SupportChatService $support): JsonResponse
    {
        $token = (string) $request->header('X-Support-Token');
        $list = strlen($token) === 40 ? $support->messagesAfter($token, (int) $request->query('after', 0)) : null;

        return response()->json(['known' => $list !== null, 'messages' => $list ?? [],
            'idle' => $list !== null ? $support->idleSeconds($token) : 0])->header('Cache-Control', 'no-store');
    }
}
