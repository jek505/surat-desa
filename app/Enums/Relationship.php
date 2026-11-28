<?php

namespace App\Enums;

enum Relationship: string
{
    case Self = 'self';
    case Spouse = 'spouse';
    case Child = 'child';
    case Parent = 'parent';
    case Sibling = 'sibling';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Self => 'Diri sendiri',
            self::Spouse => 'Suami/Istri',
            self::Child => 'Anak',
            self::Parent => 'Orang tua',
            self::Sibling => 'Saudara',
            self::Other => 'Lainnya',
        };
    }
}
