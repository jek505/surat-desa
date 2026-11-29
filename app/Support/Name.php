<?php

namespace App\Support;

class Name
{
    /**
     * Samarkan nama untuk halaman publik: huruf pertama tiap kata tetap,
     * sisanya bintang dengan panjang yang sama. "Ahmad Syahputra" -> "A**** S*********".
     */
    public static function mask(?string $name): string
    {
        $words = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);

        return implode(' ', array_map(
            fn (string $w) => mb_substr($w, 0, 1).str_repeat('*', max(mb_strlen($w) - 1, 0)),
            $words,
        ));
    }
}
