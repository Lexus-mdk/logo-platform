<?php

namespace App\Notifications;

use App\Models\Lesson;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Notifications\Notification;

class LessonFinalWarning extends Notification
{
    public function __construct(private Lesson $lesson)
    {
    }

    public function via(object $notifiable): array
    {
        return [TelegramChannel::class];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        $child = $this->lesson->child->name;
        $date = $this->lesson->date->format('d.m.Y');
        $time = substr($this->lesson->start_time, 0, 5);

        return TelegramMessage::create()
            ->text(
                "⚠️ <b>Занятие не подтверждено!</b>\n\n"
                . "Ребёнок: {$child}\n"
                . "Дата: {$date}\n"
                . "Время: {$time}\n\n"
                . "Если вы не подтвердите занятие в течение часа, оно будет автоматически отменено."
            )
            ->inlineKeyboard([[
                ['text' => 'Подтвердить', 'callback_data' => "confirm_lesson_{$this->lesson->id}"],
                ['text' => 'Отменить', 'callback_data' => "cancel_lesson_{$this->lesson->id}"],
            ]]);
    }
}
