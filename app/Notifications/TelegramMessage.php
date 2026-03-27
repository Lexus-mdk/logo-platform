<?php

namespace App\Notifications;

class TelegramMessage
{
    public string $text = '';
    public ?array $replyMarkup = null;

    public static function create(): static
    {
        return new static();
    }

    public function text(string $text): static
    {
        $this->text = $text;

        return $this;
    }

    public function inlineKeyboard(array $buttons): static
    {
        $this->replyMarkup = [
            'inline_keyboard' => $buttons,
        ];

        return $this;
    }
}
