<?php

use App\Models\LetterType;
use App\Models\User;
use App\Services\DocumentRenderer;
use App\Services\RetentionService;
use App\Services\SystemStatus;
use App\Support\Nik;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('suratdesa:perawatan', function (RetentionService $retention) {
    $this->info('Pengajuan kedaluwarsa: '.$retention->expireRevisions());
    $this->info('Berkas pendukung dihapus: '.$retention->purgeAttachments());
    $this->info('Data isian surat dihapus: '.$retention->purgeData());
    DocumentRenderer::cleanup();
    SystemStatus::markSchedulerRan();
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

Artisan::command('suratdesa:hash-ulang-nik', function () {
    // Jalankan setelah mengisi atau mengganti NIK_HASH_KEY di .env.
    $count = 0;
    User::query()->whereNotNull('nik')->each(function ($user) use (&$count) {
        $user->forceFill(['nik_hash' => Nik::hash($user->nik)])->saveQuietly();
        $count++;
    });
    $this->info("Hash NIK dihitung ulang untuk {$count} akun.");
    $this->line(Nik::usesDedicatedKey() ? 'Memakai NIK_HASH_KEY.' : 'PERINGATAN: NIK_HASH_KEY kosong, masih memakai APP_KEY.');
})->purpose('Hitung ulang hash NIK setelah NIK_HASH_KEY diisi atau diganti');

Artisan::command('suratdesa:enkripsi-ulang', function () {
    // Pakai saat mengganti APP_KEY: isi APP_PREVIOUS_KEYS dengan kunci lama, APP_KEY dengan kunci baru,
    // lalu jalankan perintah ini. Data dibuka dengan kunci lama dan dikunci ulang dengan kunci baru.
    $columns = ['users' => 'nik', 'saved_persons' => 'nik', 'letter_requests' => 'data'];
    foreach ($columns as $table => $column) {
        $count = 0;
        DB::table($table)->whereNotNull($column)->orderBy('id')->chunkById(200, function ($rows) use ($table, $column, &$count) {
            foreach ($rows as $row) {
                $plain = Crypt::decryptString($row->{$column});
                DB::table($table)->where('id', $row->id)->update([$column => Crypt::encryptString($plain)]);
                $count++;
            }
        });
        $this->info("{$table}.{$column}: {$count} baris dienkripsi ulang.");
    }
    $this->line('Selesai. Setelah yakin semua data terbuka, hapus APP_PREVIOUS_KEYS dari .env.');
})->purpose('Enkripsi ulang NIK dan data surat dengan APP_KEY yang baru');

Schedule::command('suratdesa:perawatan')->hourly()->withoutOverlapping();
