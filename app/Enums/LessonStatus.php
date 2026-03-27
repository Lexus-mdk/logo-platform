<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LessonStatus: string implements HasLabel, HasColor
{
    case Scheduled = 'scheduled';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Scheduled => 'Запланировано',
            self::Confirmed => 'Подтверждено',
            self::Completed => 'Проведено',
            self::Cancelled => 'Отменено',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Scheduled => 'warning',
            self::Confirmed => 'info',
            self::Completed => 'success',
            self::Cancelled => 'danger',
        };
    }
}
