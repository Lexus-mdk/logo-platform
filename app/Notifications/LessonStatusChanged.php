<?php

namespace App\Notifications;

use App\Models\Lesson;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Notifications\Notification;

class LessonStatusChanged extends Notification
{
    public function __construct(
        private Lesson $lesson,
        private string $action,
    ) {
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
        $statusText = $this->action === 'confirmed' ? 'подтвердил' : 'отменил';
        $parentName = $this->lesson->child->parent?->name ?? 'Родитель';

        return TelegramMessage::create()
            ->text(
                "<b>Изменение статуса занятия</b>\n\n"
                . "{$parentName} <b>{$statusText}</b> занятие.\n\n"
                . "Ребёнок: {$child}\n"
                . "Дата: {$date}\n"
                . "Время: {$time}"
            );
    }
}
