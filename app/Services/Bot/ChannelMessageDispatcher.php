<?php

namespace App\Services\Bot;

use App\Models\ChatSession;
use InvalidArgumentException;

class ChannelMessageDispatcher
{
    public function __construct(
        private readonly TelegramBotClient $telegram,
        private readonly WhatsAppBotClient $whatsApp,
    ) {
    }

    public function send(ChatSession $session, string $text): void
    {
        match ($session->channel) {
            'telegram' => $this->telegram->sendMessage($session->external_chat_id, $text),
            'whatsapp' => $this->whatsApp->sendMessage($session->external_chat_id, $text),
            default => throw new InvalidArgumentException("Unsupported channel [{$session->channel}]."),
        };
    }
}
