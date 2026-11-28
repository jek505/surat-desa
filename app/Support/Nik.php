<?php

namespace App\Support;

class Nik
{
    /** Hash NIK (blind index) untuk mengecek keunikan tanpa mendekripsi. */
    public static function hash(string $nik): string
    {
        return hash_hmac('sha256', preg_replace('/\D/', '', $nik), config('app.key'));
    }

    public static function mask(?string $nik): string
    {
        if (! $nik) {
            return '-';
        }

        return substr($nik, 0, 4).str_repeat('x', max(strlen($nik) - 8, 0)).substr($nik, -4);
    }
}
