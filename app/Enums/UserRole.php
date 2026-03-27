<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Parent = 'parent';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Администратор',
            self::Teacher => 'Учитель',
            self::Parent => 'Родитель',
        };
    }
}
