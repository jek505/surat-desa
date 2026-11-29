<?php

namespace App\Services;

use App\Support\Gd;
use App\Support\Nik;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Pemeriksaan ringan kesehatan aplikasi untuk halaman Status sistem.
 * Tidak menjalankan konversi dokumen (itu tugas suratdesa:cek-libreoffice).
 */
class SystemStatus
{
    public const SCHEDULER_KEY = 'suratdesa:perawatan_terakhir';

    /** @return array<int, array{key: string, title: string, level: string, status: string, detail: string, command: ?string}> */
    public function checks(): array
    {
        return [
            $this->libreoffice(),
            $this->phpExtensions(),
            $this->scheduler(),
            $this->disk(),
            $this->keys(),
            $this->sessions(),
            [
                'key' => 'backup', 'title' => 'Backup database', 'level' => 'off', 'status' => 'Belum diatur',
                'detail' => 'Dijadwalkan setelah aplikasi dipasang di server desa.', 'command' => null,
            ],
        ];
    }

    /** Ada masalah yang perlu diperhatikan admin? Disimpan 10 menit agar tidak dihitung setiap halaman. */
    public function hasProblem(): bool
    {
        return Cache::remember('suratdesa:status_bermasalah', 600, fn () => collect($this->checks())
            ->contains(fn ($c) => in_array($c['level'], ['error', 'warn'], true)));
    }

    public static function markSchedulerRan(): void
    {
        Cache::forever(self::SCHEDULER_KEY, now()->toIso8601String());
        Cache::forget('suratdesa:status_bermasalah');
    }

    /** Pemutusan sesi (reset sandi, ganti nomor WA, hapus akun) hanya bisa dilakukan bila sesi disimpan di database. */
    private function sessions(): array
    {
        $driver = (string) config('session.driver');
        $ok = $driver === 'database';

        return [
            'key' => 'sessions', 'title' => 'Penyimpanan sesi',
            'level' => $ok ? 'ok' : 'warn',
            'status' => $ok ? 'Database' : 'Driver: '.$driver,
            'detail' => $ok
                ? 'Sesi lama bisa diputus saat kata sandi direset atau nomor WA diganti.'
                : 'Sesi lama TIDAK bisa diputus saat kata sandi direset atau nomor WA diganti. Isi SESSION_DRIVER=database di .env.',
            'command' => null,
        ];
    }

    /** GD wajib (foto, logo, watermark pratinjau); EXIF dianjurkan (memutar foto HP). */
    private function phpExtensions(): array
    {
        $gd = Gd::available();
        $exif = function_exists('exif_read_data');
        $missing = array_keys(array_filter(['gd' => ! $gd, 'exif' => ! $exif]));

        return [
            'key' => 'php_extensions', 'title' => 'Ekstensi PHP',
            'level' => ! $gd ? 'error' : (! $exif ? 'warn' : 'ok'),
            'status' => $missing ? 'Belum aktif: '.implode(', ', $missing) : 'GD dan EXIF aktif',
            'detail' => match (true) {
                ! $gd => 'Foto profil, logo desa, dan pratinjau warga tidak bisa dipakai. Aktifkan extension=gd di php.ini lalu jalankan ulang server.',
                ! $exif => 'Foto dari HP bisa tersimpan miring. Aktifkan extension=exif di php.ini.',
                default => 'Dipakai untuk foto profil, logo desa, dan watermark pratinjau.',
            },
            'command' => 'php --ini',
        ];
    }

    private function libreoffice(): array
    {
        $found = DocumentRenderer::isAvailable();

        return [
            'key' => 'libreoffice', 'title' => 'LibreOffice',
            'level' => $found ? 'ok' : 'error',
            'status' => $found ? 'Ditemukan' : 'Tidak ditemukan',
            'detail' => $found
                ? 'Dipakai untuk pratinjau warga dan PDF surat.'
                : 'Pratinjau warga dan PDF surat tidak bisa dibuat. Pasang LibreOffice lalu isi LIBREOFFICE_PATH di .env.',
            'command' => 'php artisan suratdesa:cek-libreoffice',
        ];
    }

    private function scheduler(): array
    {
        $last = Cache::get(self::SCHEDULER_KEY);
        $at = $last ? Carbon::parse($last) : null;
        $late = ! $at || $at->lt(now()->subHours(2));

        return [
            'key' => 'scheduler', 'title' => 'Tugas terjadwal',
            'level' => $late ? 'warn' : 'ok',
            'status' => $at ? 'Terakhir jalan '.$at->diffForHumans() : 'Belum pernah jalan',
            'detail' => $late
                ? 'Kedaluwarsa pengajuan dan penghapusan data otomatis tertunda. Pastikan cron schedule:run aktif.'
                : 'Kedaluwarsa pengajuan dan penghapusan data berjalan normal.',
            'command' => $late ? 'php artisan schedule:work' : null,
        ];
    }

    private function disk(): array
    {
        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());
        $pct = ($free !== false && $total) ? (int) round($free / $total * 100) : null;
        $level = $pct === null ? 'warn' : ($pct < 10 ? 'error' : ($pct < 20 ? 'warn' : 'ok'));

        return [
            'key' => 'disk', 'title' => 'Ruang penyimpanan', 'level' => $level,
            'status' => $pct === null ? 'Tidak bisa dibaca' : $pct.'% kosong',
            'detail' => 'Berkas pendukung dan file sementara dihapus otomatis.', 'command' => null,
        ];
    }

    private function keys(): array
    {
        $appKey = filled(config('app.key'));
        $nikKey = Nik::usesDedicatedKey();

        return [
            'key' => 'keys', 'title' => 'Kunci enkripsi',
            'level' => $appKey && $nikKey ? 'ok' : ($appKey ? 'warn' : 'error'),
            'status' => match (true) {
                $appKey && $nikKey => 'APP_KEY dan NIK_HASH_KEY terisi',
                $appKey => 'NIK_HASH_KEY belum diisi',
                default => 'APP_KEY kosong',
            },
            'detail' => 'Simpan salinan kedua kunci di luar server. Tanpa kunci, NIK tidak bisa dibuka. Lihat docs/KEAMANAN.md.',
            'command' => $appKey && ! $nikKey ? 'php artisan suratdesa:hash-ulang-nik' : null,
        ];
    }
}
