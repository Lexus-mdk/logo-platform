<?php

namespace App\Notifications;

use App\Models\Lesson;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Notifications\Notification;

class LessonReminder extends Notification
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
        $teacher = $this->lesson->teacher->name;

        return TelegramMessage::create()
            ->text(
                "<b>Напоминание о занятии</b>\n\n"
                . "Ребёнок: {$child}\n"
                . "Дата: {$date}\n"
                . "Время: {$time}\n"
                . "Учитель: {$teacher}\n\n"
                . "Пожалуйста, подтвердите или отмените занятие."
            )
            ->inlineKeyboard([[
                ['text' => 'Подтвердить', 'callback_data' => "confirm_lesson_{$this->lesson->id}"],
                ['text' => 'Отменить', 'callback_data' => "cancel_lesson_{$this->lesson->id}"],
            ]]);
    }
}
