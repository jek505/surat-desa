<?php

return [
    // Lokasi LibreOffice. Windows biasanya:
    // "C:\\Program Files\\LibreOffice\\program\\soffice.exe"
    'soffice' => env('LIBREOFFICE_PATH', 'soffice'),

    // Batas waktu konversi dokumen (detik).
    'convert_timeout' => (int) env('LIBREOFFICE_TIMEOUT', 120),

    // Ukuran maksimum berkas pendukung (KB) dan template (KB).
    'max_attachment_kb' => 2048,
    'max_template_kb' => 5120,
];
