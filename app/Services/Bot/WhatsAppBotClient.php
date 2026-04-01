<?php

namespace App\Services\Bot;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class WhatsAppBotClient
{
    public function sendMessage(string $chatId, string $text): void
    {
        $token = (string) config('services.whatsapp.token');
        $phoneNumberId = (string) config('services.whatsapp.phone_number_id');

        if ($token === '' || $phoneNumberId === '') {
            throw new RuntimeException('WhatsApp credentials are not configured.');
        }

        Http::withToken($token)
            ->baseUrl('https://graph.facebook.com')
            ->asJson()
            ->post('/v22.0/'.$phoneNumberId.'/messages', [
                'messaging_product' => 'whatsapp',
                'to' => $chatId,
                'type' => 'text',
                'text' => [
                    'preview_url' => false,
                    'body' => $text,
                ],
            ])
            ->throw();
    }
}
