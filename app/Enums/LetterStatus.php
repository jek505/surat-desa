<?php

namespace App\Enums;

enum LetterStatus: string
{
    case Active = 'active';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Berlaku',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
