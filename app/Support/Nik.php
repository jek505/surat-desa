<?php

namespace App\Support;

class Nik
{
    /** Hash NIK (blind index) untuk mengecek keunikan tanpa mendekripsi. */
    public static function hash(string $nik): string
    {
        return hash_hmac('sha256', preg_replace('/\D/', '', $nik), self::key());
    }

    /** Kunci HMAC: NIK_HASH_KEY bila diisi, selain itu APP_KEY (perilaku lama). */
    public static function key(): string
    {
        return (string) (config('suratdesa.nik_hash_key') ?: config('app.key'));
    }

    public static function usesDedicatedKey(): bool
    {
        return filled(config('suratdesa.nik_hash_key'));
    }

    public static function mask(?string $nik): string
    {
        if (! $nik) {
            return '-';
        }

        return substr($nik, 0, 4).str_repeat('x', max(strlen($nik) - 8, 0)).substr($nik, -4);
    }
}
