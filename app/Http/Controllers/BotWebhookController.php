<?php

namespace App\Http\Controllers;

use App\Services\Bot\BotCommandHandler;
use App\Services\Bot\ChannelMessageDispatcher;
use App\Services\Bot\IncomingChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BotWebhookController extends Controller
{
    public function __construct(
        private readonly BotCommandHandler $handler,
        private readonly ChannelMessageDispatcher $dispatcher,
    ) {
    }

    public function telegram(Request $request): JsonResponse
    {
        $secret = (string) config('services.telegram.webhook_secret');
        $providedSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

        if ($secret !== '' && $providedSecret !== $secret) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $message = $request->input('message');
        $text = trim((string) data_get($message, 'text', ''));

        if ($text === '') {
            return response()->json(['ignored' => true]);
        }

        $incoming = new IncomingChatMessage(
            'telegram',
            (string) data_get($message, 'chat.id'),
            data_get($message, 'from.id') !== null ? (string) data_get($message, 'from.id') : null,
            data_get($message, 'from.first_name') !== null ? (string) data_get($message, 'from.first_name') : null,
            $text,
        );

        $reply = $this->handler->handle($incoming);
        $session = \App\Models\ChatSession::query()
            ->where('channel', 'telegram')
            ->where('external_chat_id', $incoming->chatId)
            ->firstOrFail();

        $this->dispatcher->send($session, $reply);

        return response()->json(['ok' => true]);
    }

    public function whatsappVerify(Request $request): Response
    {
        $verifyToken = (string) config('services.whatsapp.verify_token');

        if (
            $request->query('hub_mode') === 'subscribe' ||
            $request->query('hub.mode') === 'subscribe'
        ) {
            $mode = (string) ($request->query('hub_mode') ?? $request->query('hub.mode'));
            $token = (string) ($request->query('hub_verify_token') ?? $request->query('hub.verify_token'));

            if ($mode === 'subscribe' && hash_equals($verifyToken, $token)) {
                return response((string) ($request->query('hub_challenge') ?? $request->query('hub.challenge')), Response::HTTP_OK);
            }
        }

        abort(Response::HTTP_FORBIDDEN);
    }

    public function whatsapp(Request $request): JsonResponse
    {
        $message = data_get($request->all(), 'entry.0.changes.0.value.messages.0');
        $text = trim((string) data_get($message, 'text.body', ''));

        if ($text === '') {
            return response()->json(['ignored' => true]);
        }

        $incoming = new IncomingChatMessage(
            'whatsapp',
            (string) data_get($message, 'from'),
            (string) data_get($message, 'from'),
            data_get($request->all(), 'entry.0.changes.0.value.contacts.0.profile.name') !== null
                ? (string) data_get($request->all(), 'entry.0.changes.0.value.contacts.0.profile.name')
                : null,
            $text,
        );

        $reply = $this->handler->handle($incoming);
        $session = \App\Models\ChatSession::query()
            ->where('channel', 'whatsapp')
            ->where('external_chat_id', $incoming->chatId)
            ->firstOrFail();

        $this->dispatcher->send($session, $reply);

        return response()->json(['ok' => true]);
    }
}
