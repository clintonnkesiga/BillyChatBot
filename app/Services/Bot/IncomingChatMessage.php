<?php

namespace App\Services\Bot;

class IncomingChatMessage
{
    public function __construct(
        public readonly string $channel,
        public readonly string $chatId,
        public readonly ?string $userId,
        public readonly ?string $displayName,
        public readonly string $text,
    ) {
    }
}
