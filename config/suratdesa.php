<?php

return [
    // Lokasi LibreOffice. Windows biasanya:
    // "C:\\Program Files\\LibreOffice\\program\\soffice.exe"
    'soffice' => env('LIBREOFFICE_PATH', 'soffice'),

    // Kunci khusus untuk hash NIK (cek satu NIK satu akun). Dipisah dari APP_KEY
    // agar rotasi APP_KEY tidak merusak keunikan NIK. Kosong = memakai APP_KEY (lama).
    // Buat dengan: php -r "echo 'base64:'.base64_encode(random_bytes(32));"
    'nik_hash_key' => env('NIK_HASH_KEY'),

    // Batas waktu konversi dokumen (detik).
    'convert_timeout' => (int) env('LIBREOFFICE_TIMEOUT', 120),

    // Ukuran maksimum berkas pendukung (KB) dan template (KB).
    'max_attachment_kb' => 2048,
    'max_template_kb' => 5120,
];
