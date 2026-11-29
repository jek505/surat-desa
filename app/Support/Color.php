<?php

namespace App\Support;

/** Hitung kontras warna sesuai rumus WCAG 2.x. */
class Color
{
    public static function isHex(?string $hex): bool
    {
        return (bool) preg_match('/^#[0-9a-fA-F]{6}$/', (string) $hex);
    }

    public static function luminance(string $hex): float
    {
        $channels = array_map(function (string $pair): float {
            $c = hexdec($pair) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    public static function contrast(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /** Warna utama harus cukup gelap agar teks putih di atasnya terbaca (WCAG AA). */
    public static function readableWithWhite(string $hex): bool
    {
        return self::contrast($hex, '#FFFFFF') >= 4.5;
    }
}
