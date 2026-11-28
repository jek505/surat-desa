<?php

use App\Models\LetterType;
use App\Services\DocumentRenderer;
use App\Services\RetentionService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('suratdesa:perawatan', function (RetentionService $retention) {
    $this->info('Pengajuan kedaluwarsa: '.$retention->expireRevisions());
    $this->info('Berkas pendukung dihapus: '.$retention->purgeAttachments());
    $this->info('Data isian surat dihapus: '.$retention->purgeData());
    DocumentRenderer::cleanup();
})->purpose('Kedaluwarsa pengajuan, hapus berkas pendukung dan data surat sesuai masa simpan');

Artisan::command('suratdesa:cek-libreoffice', function (DocumentRenderer $renderer) {
    $this->line('PHP OS       : '.PHP_OS_FAMILY);
    $this->line('LibreOffice  : '.DocumentRenderer::binary());
    $this->line('GD FreeType  : '.(function_exists('imagettftext') ? 'ada' : 'tidak ada (watermark memakai huruf sederhana)'));
    $this->line('ZipArchive   : '.(class_exists(ZipArchive::class) ? 'ada' : 'TIDAK ADA - aktifkan extension=zip'));

    $type = LetterType::query()->whereNotNull('current_version_id')->first();
    if (! $type) {
        $this->error('Belum ada jenis surat dengan template. Jalankan: php artisan migrate --seed');

        return 1;
    }

    try {
        $start = microtime(true);
        $pdf = $renderer->pdf($type->currentVersion, $renderer->sampleValues($type));
        $this->info('PDF berhasil dibuat ('.round(microtime(true) - $start, 1).' detik).');
        @unlink($pdf);

        $png = $renderer->previewImage($type->currentVersion, $renderer->sampleValues($type));
        $this->info('Gambar pratinjau berhasil dibuat.');
        @unlink($png);
    } catch (Throwable $e) {
        $this->error($e->getMessage());
        $this->line('Isi LIBREOFFICE_PATH di .env, contoh:');
        $this->line("LIBREOFFICE_PATH='C:\\Program Files\\LibreOffice\\program\\soffice.com'");

        return 1;
    }

    return 0;
})->purpose('Periksa apakah LibreOffice dapat membuat PDF dan pratinjau surat');

Schedule::command('suratdesa:perawatan')->hourly()->withoutOverlapping();
