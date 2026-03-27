<?php

namespace App\Notifications\Channels;

use App\Notifications\TelegramMessage;
use App\Services\TelegramService;
use Illuminate\Notifications\Notification;

class TelegramChannel
{
    public function __construct(private TelegramService $telegram)
    {
    }

    public function send(object $notifiable, Notification $notification): void
    {
        $chatId = $notifiable->telegram_chat_id;

        if (! $chatId) {
            return;
        }

        /** @var TelegramMessage $message */
        $message = $notification->toTelegram($notifiable);

        $this->telegram->sendMessage($chatId, $message->text, $message->replyMarkup);
    }
}
