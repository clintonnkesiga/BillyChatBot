<?php

namespace App\Services\Bot;

use App\Models\ChatSession;

class BillyNotificationService
{
    public function __construct(
        private readonly ChannelMessageDispatcher $dispatcher,
    ) {
    }

    public function notifyAll(string $message): void
    {
        ChatSession::query()
            ->orderBy('id')
            ->get()
            ->unique(fn (ChatSession $session): string => $session->channel.':'.$session->external_chat_id)
            ->each(function (ChatSession $session) use ($message): void {
                try {
                    $this->dispatcher->send($session, $message);
                } catch (\Throwable) {
                    // Notification failures should not break the primary flow.
                }
            });
    }
}
