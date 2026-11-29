<?php

namespace App\Support;

use RuntimeException;

/** Ekstensi GD dipakai untuk foto profil, logo, dan watermark pratinjau. */
final class Gd
{
    public static function available(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatetruecolor');
    }

    /** Lempar pesan yang jelas, bukan error 500 "Call to undefined function". */
    public static function ensure(): void
    {
        if (! self::available()) {
            throw new RuntimeException('Pengolahan gambar belum bisa dipakai: ekstensi PHP GD belum aktif di server. Hubungi admin.');
        }
    }
}
