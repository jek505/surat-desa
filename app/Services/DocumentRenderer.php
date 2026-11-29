<?php

namespace App\Services;

use App\Models\Letter;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\LetterTypeVersion;
use App\Models\Setting;
use App\Support\Gd;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/** Membuat file Word, PDF, dan gambar pratinjau dari template surat. */
class DocumentRenderer
{
    /** Nilai kode isian untuk sebuah pengajuan. */
    public function values(LetterRequest $request, ?Letter $letter = null): array
    {
        $data = $request->data ?? [];
        $type = $request->letterType;
        $signatory = $type->signatory;

        $birthDate = ! empty($data['birth_date']) ? Carbon::parse($data['birth_date']) : null;
        $birthDateText = $birthDate ? $birthDate->locale('id')->translatedFormat('j F Y') : '';

        $values = [
            'nama' => $data['name'] ?? '',
            'nik' => $data['nik'] ?? '',
            'tempat_lahir' => $data['birth_place'] ?? '',
            'tanggal_lahir' => $birthDateText,
            'ttl' => trim(($data['birth_place'] ?? '').($birthDateText ? ', '.$birthDateText : ''), ', '),
            'jenis_kelamin' => $data['gender'] ?? '',
            'agama' => $data['religion'] ?? '',
            'pekerjaan' => $data['occupation'] ?? '',
            'status_perkawinan' => $data['marital_status'] ?? '',
            'kewarganegaraan' => $data['nationality'] ?? 'WNI',
            'alamat' => $data['address'] ?? '',
            'keperluan' => $data['purpose'] ?? '',
            'nomor_surat' => $letter?->number ?? '…/…/…',
            'tanggal_surat' => ($letter?->issued_on ?? now())->locale('id')->translatedFormat('j F Y'),
            'nama_penandatangan' => $letter?->signatory_name ?? $signatory?->name ?? '',
            'jabatan_penandatangan' => $letter?->signatory_title ?? $signatory?->title ?? '',
        ] + $this->villageValues();

        foreach ($type->fields as $field) {
            $value = $data['fields'][$field->key] ?? '';
            if ($field->type === 'date' && $value) {
                $value = Carbon::parse($value)->locale('id')->translatedFormat('j F Y');
            }
            $values[$field->key] = $value;
        }

        return $values;
    }

    public function villageValues(): array
    {
        return [
            'nama_desa' => Setting::get('village_name'),
            'kecamatan' => Setting::get('district'),
            'kabupaten' => Setting::get('regency'),
            'provinsi' => Setting::get('province'),
            'alamat_desa' => Setting::get('village_address'),
            'kode_pos' => Setting::get('postal_code'),
        ];
    }

    /** Nilai contoh untuk pratinjau template. */
    public function sampleValues(LetterType $type, array $extraKeys = []): array
    {
        $values = collect(PlaceholderCatalog::builtIn())->map(fn ($p) => $p['sample'])->all();
        $values = array_merge($values, array_filter($this->villageValues()));
        foreach ($type->fields as $field) {
            $values[$field->key] = '['.$field->label.']';
        }
        foreach ($extraKeys as $key) {
            $values[$key] ??= '['.PlaceholderCatalog::labelFromKey($key).']';
        }

        return $values;
    }

    /** Isi template dan kembalikan path file .docx sementara. */
    public function docx(LetterTypeVersion $version, array $values): string
    {
        $target = $this->tempPath('docx');
        (new DocxTemplate($version->absolutePath()))->fill($values, $target);

        return $target;
    }

    public function pdf(LetterTypeVersion $version, array $values): string
    {
        return $this->convert($this->docx($version, $values), 'pdf');
    }

    /** Gambar pratinjau halaman pertama dengan watermark DRAFT. */
    public function previewImage(LetterTypeVersion $version, array $values): string
    {
        $png = $this->convert($this->docx($version, $values), 'png');
        $this->watermark($png);

        return $png;
    }

    public function convert(string $source, string $format): string
    {
        $dir = dirname($source);
        $profile = $this->tempDir('lo-profile');
        $output = $dir.DIRECTORY_SEPARATOR.pathinfo($source, PATHINFO_FILENAME).'.'.$format;

        $process = new Process([
            self::binary(),
            '-env:UserInstallation='.$this->fileUri($profile),
            '--headless', '--norestore', '--nolockcheck', '--nodefault', '--nologo',
            '--convert-to', $format,
            '--outdir', $dir,
            $source,
        ]);
        $process->setTimeout(config('suratdesa.convert_timeout'));

        try {
            $process->run();

            // Di Windows, soffice.exe kadang selesai sebelum file hasil ditulis.
            $deadline = microtime(true) + 15;
            while (! is_file($output) && microtime(true) < $deadline) {
                usleep(250_000);
            }
        } catch (\Throwable $e) {
            Log::error('Konversi LibreOffice gagal dijalankan', ['binary' => self::binary(), 'error' => $e->getMessage()]);
            throw new RuntimeException('LibreOffice tidak dapat dijalankan. Periksa LIBREOFFICE_PATH di file .env. ('.$e->getMessage().')');
        } finally {
            File::deleteDirectory($profile);
        }

        if (! is_file($output)) {
            Log::error('Konversi LibreOffice tidak menghasilkan file', [
                'binary' => self::binary(),
                'exit' => $process->getExitCode(),
                'stdout' => $process->getOutput(),
                'stderr' => $process->getErrorOutput(),
            ]);

            throw new RuntimeException('Konversi dokumen gagal. Pastikan LibreOffice terpasang dan LIBREOFFICE_PATH di .env benar. '.trim($process->getErrorOutput()));
        }

        @unlink($source);

        return $output;
    }

    /**
     * Lokasi LibreOffice. Bila LIBREOFFICE_PATH tidak diisi di Windows,
     * cari di folder instalasi bawaan. Di Windows dipakai soffice.com
     * (versi konsol) karena menunggu konversi selesai.
     */
    /** LibreOffice bisa ditemukan (dipakai Status sistem dan test yang membutuhkannya). */
    public static function isAvailable(): bool
    {
        $binary = self::binary();

        return is_file($binary) || (new ExecutableFinder)->find($binary) !== null;
    }

    public static function binary(): string
    {
        $configured = (string) config('suratdesa.soffice');

        if (PHP_OS_FAMILY !== 'Windows') {
            return $configured;
        }

        if (in_array(strtolower($configured), ['', 'soffice', 'soffice.exe'], true)) {
            foreach ([getenv('ProgramFiles'), getenv('ProgramFiles(x86)'), 'C:\Program Files', 'C:\Program Files (x86)'] as $base) {
                if ($base && is_file($candidate = $base.'\LibreOffice\program\soffice.com')) {
                    return $candidate;
                }
            }

            return $configured ?: 'soffice';
        }

        $console = preg_replace('/soffice\.exe$/i', 'soffice.com', $configured);

        return is_file($console) ? $console : $configured;
    }

    /**
     * Pratinjau TIDAK BOLEH tersaji tanpa watermark (bisa di-screenshot sebagai surat palsu),
     * jadi kegagalan di sini menghentikan pratinjau, bukan dilewati diam-diam.
     */
    private function watermark(string $png): void
    {
        Gd::ensure();
        $image = @imagecreatefrompng($png);
        if (! $image) {
            @unlink($png);
            throw new RuntimeException('Pratinjau gagal diberi watermark, sehingga tidak ditampilkan.');
        }

        $font = resource_path('fonts/DejaVuSans-Bold.ttf');
        $width = imagesx($image);
        $height = imagesy($image);
        $color = imagecolorallocatealpha($image, 220, 38, 38, 85);
        $size = max(14, (int) ($width / 22));
        $text = 'DRAFT - BELUM SAH';

        for ($y = (int) ($height * 0.15); $y < $height; $y += (int) ($height / 4)) {
            if (function_exists('imagettftext')) {
                imagettftext($image, $size, 30, (int) ($width * 0.12), $y, $color, $font, $text);
            } else {
                // GD tanpa FreeType: pakai huruf bawaan.
                imagestring($image, 5, (int) ($width * 0.3), $y, $text, $color);
            }
        }

        imagepng($image, $png);
        imagedestroy($image);
    }

    public function tempPath(string $extension): string
    {
        return $this->tempDir('render').DIRECTORY_SEPARATOR.Str::random(12).'.'.$extension;
    }

    private function tempDir(string $prefix): string
    {
        $dir = storage_path('app/tmp/'.$prefix.'-'.Str::random(10));
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    private function fileUri(string $path): string
    {
        // Spasi dan karakter khusus wajib di-encode (misalnya folder "Project kkn").
        $path = str_replace('\\', '/', $path);
        $parts = array_map(
            fn ($part) => preg_match('/^[A-Za-z]:$/', $part) ? $part : rawurlencode($part),
            explode('/', $path),
        );

        return 'file://'.(str_starts_with($path, '/') ? '' : '/').implode('/', $parts);
    }

    /** Hapus file sementara yang lebih tua dari 1 jam. */
    public static function cleanup(): void
    {
        $base = storage_path('app/tmp');
        if (! is_dir($base)) {
            return;
        }

        foreach (File::directories($base) as $dir) {
            if (filemtime($dir) < time() - 3600) {
                File::deleteDirectory($dir);
            }
        }
    }
}
