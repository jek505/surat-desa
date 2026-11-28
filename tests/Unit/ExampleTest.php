<?php

use App\Support\Nik;
use App\Support\Phone;

it('menormalkan nomor WhatsApp', function (string $input) {
    expect(Phone::normalize($input))->toBe('6281234567890');
})->with(['081234567890', '+62 812-3456-7890', '6281234567890', '81234567890']);

it('menyamarkan NIK', function () {
    expect(Nik::mask('1208010101900001'))->toBe('1208xxxxxxxx0001');
});
