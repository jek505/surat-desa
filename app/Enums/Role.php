<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Operator = 'operator';
    case Kades = 'kades';
    case Warga = 'warga';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Operator => 'Operator',
            self::Kades => 'Kepala Desa / Sekretaris',
            self::Warga => 'Warga',
        };
    }

    public function isStaff(): bool
    {
        return $this !== self::Warga;
    }

    /** @return array<int, self> */
    public static function staff(): array
    {
        return [self::Admin, self::Operator, self::Kades];
    }
}
