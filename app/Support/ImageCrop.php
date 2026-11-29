<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Membuka gambar unggahan dengan aman lalu memotongnya menjadi persegi sesuai posisi
 * yang diatur pengguna di browser. Hasilnya selalu digambar ulang di kanvas baru,
 * sehingga metadata (EXIF/GPS) dan isi tersembunyi ikut terbuang.
 *
 * Koordinat potongan (x, y, size) memakai piksel gambar SETELAH diputar sesuai EXIF,
 * sama seperti yang ditampilkan browser.
 */
final class ImageCrop
{
    /** PNG 2 MB bisa berisi 20.000×20.000 piksel (decompression bomb). */
    public const MAX_PIXELS = 25_000_000;

    public static function load(UploadedFile $file): GdImage
    {
        Gd::ensure();

        $path = $file->getRealPath();
        $info = @getimagesize($path);
        if (! $info || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw new RuntimeException('Gambar tidak dapat dibaca atau resolusinya terlalu besar (maks. 25 megapiksel).');
        }

        $image = @imagecreatefromstring((string) file_get_contents($path));
        if (! $image) {
            throw new RuntimeException('Berkas bukan gambar yang dapat dibaca.');
        }

        // Foto HP menyimpan piksel apa adanya + tag EXIF Orientation; karena EXIF dibuang,
        // rotasinya diterapkan dulu agar hasil tidak miring.
        return $info[2] === IMAGETYPE_JPEG ? self::applyExifOrientation($image, $path) : $image;
    }

    /**
     * @param  array{x?: mixed, y?: mixed, size?: mixed}|null  $rect  null = potong tengah
     * @param  bool  $allowOutside  true untuk logo: boleh diperkecil sehingga ada ruang kosong (transparan)
     */
    public static function square(GdImage $source, ?array $rect, int $maxOutput, bool $transparent, bool $allowOutside): GdImage
    {
        $w = imagesx($source);
        $h = imagesy($source);
        [$x, $y, $size] = self::normalize($rect, $w, $h, $allowOutside);

        $out = max(16, (int) min($maxOutput, round($size)));
        $canvas = imagecreatetruecolor($out, $out);
        if ($transparent) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
            imagealphablending($canvas, true);
        } else {
            // JPEG tidak punya transparansi; tanpa ini bagian transparan menjadi hitam.
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        }

        // Salin hanya bagian potongan yang benar-benar ada di gambar (logo boleh keluar batas).
        $sx = max(0.0, $x);
        $sy = max(0.0, $y);
        $ex = min((float) $w, $x + $size);
        $ey = min((float) $h, $y + $size);
        if ($ex > $sx && $ey > $sy) {
            $k = $out / $size;
            imagecopyresampled(
                $canvas, $source,
                (int) round(($sx - $x) * $k), (int) round(($sy - $y) * $k),
                (int) round($sx), (int) round($sy),
                max(1, (int) round(($ex - $sx) * $k)), max(1, (int) round(($ey - $sy) * $k)),
                max(1, (int) round($ex - $sx)), max(1, (int) round($ey - $sy)),
            );
        }
        if ($transparent) {
            imagesavealpha($canvas, true);
        }

        return $canvas;
    }

    /** @return array{0: float, 1: float, 2: float} */
    public static function normalize(?array $rect, int $w, int $h, bool $allowOutside): array
    {
        $short = min($w, $h);
        $long = max($w, $h);

        if (! $rect || ! is_numeric($rect['size'] ?? null) || ! is_numeric($rect['x'] ?? null) || ! is_numeric($rect['y'] ?? null)) {
            // Bawaan: foto dipotong di tengah; logo dimuat utuh (contain) di tengah.
            $size = $allowOutside ? (float) $long : (float) $short;

            return [($w - $size) / 2, ($h - $size) / 2, $size];
        }

        $size = (float) $rect['size'];
        $x = (float) $rect['x'];
        $y = (float) $rect['y'];

        if ($allowOutside) {
            $size = max(16.0, min($size, $long * 3.0));

            return [
                max(-$size, min($x, (float) $w)),
                max(-$size, min($y, (float) $h)),
                $size,
            ];
        }

        $size = max(16.0, min($size, (float) $short));

        return [
            max(0.0, min($x, $w - $size)),
            max(0.0, min($y, $h - $size)),
            $size,
        ];
    }

    /** Terapkan tag EXIF Orientation (1–8) ke piksel. imagerotate() berputar berlawanan jarum jam. */
    public static function applyExifOrientation(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => 270,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if ($rotated === false) {
            return $image;
        }
        imagedestroy($image);

        return $rotated;
    }

    /** Aturan validasi untuk kolom crop[x], crop[y], crop[size] (opsional). */
    public static function rules(): array
    {
        return [
            'crop' => ['nullable', 'array'],
            'crop.x' => ['nullable', 'numeric', 'between:-100000,100000'],
            'crop.y' => ['nullable', 'numeric', 'between:-100000,100000'],
            'crop.size' => ['nullable', 'numeric', 'between:1,100000'],
        ];
    }
}
