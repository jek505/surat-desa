<?php

namespace App\Support;

class Phone
{
    /** Aturan validasi nomor WhatsApp setelah dinormalisasi. */
    public const RULE = 'regex:/^628\d{7,12}$/';

    /** Ubah 08xx / +628xx / 628xx / 8xx menjadi format 628xx. */
    public static function normalize(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    public static function display(?string $phone): string
    {
        if (! $phone) {
            return '-';
        }

        // 0812-3456-7890: dikelompokkan agar mudah dibaca dan didiktekan.
        $local = '0'.substr($phone, 2);

        return implode('-', array_filter([substr($local, 0, 4), substr($local, 4, 4), substr($local, 8)], 'strlen'));
    }
}
