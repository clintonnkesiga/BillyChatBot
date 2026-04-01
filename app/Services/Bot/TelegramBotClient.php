<?php

namespace App\Services\Bot;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramBotClient
{
    public function sendMessage(string $chatId, string $text): void
    {
        $token = (string) config('services.telegram.bot_token');

        if ($token === '') {
            throw new RuntimeException('Telegram bot token is not configured.');
        }

        Http::baseUrl("https://api.telegram.org/bot{$token}")
            ->asJson()
            ->post('/sendMessage', [
                'chat_id' => $chatId,
                'text' => $text,
            ])
            ->throw();
    }
}
