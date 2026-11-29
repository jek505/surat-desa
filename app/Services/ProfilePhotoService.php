<?php

namespace App\Services;

use App\Models\User;
use App\Support\Gd;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Foto profil warga: dipotong persegi di tengah, diperkecil 256x256, disimpan ulang
 * sebagai JPEG lewat GD. Metadata (termasuk lokasi GPS dari HP) dan isi tersembunyi
 * ikut terbuang. Disimpan di disk privat; hanya pemilik dan petugas yang bisa melihat.
 */
class ProfilePhotoService
{
    public const MAX_PIXELS = 25_000_000;

    public const SIZE = 256;

    public function store(User $user, UploadedFile $file): string
    {
        Gd::ensure();

        // Cek dimensi sebelum decode: PNG 2 MB bisa berisi 20.000×20.000 piksel
        // (decompression bomb) yang menghabiskan memori saat dibuka GD.
        $info = @getimagesize($file->getRealPath());
        if (! $info || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw new RuntimeException('Foto tidak dapat dibaca atau resolusinya terlalu besar (maks. 25 megapiksel).');
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source) {
            throw new RuntimeException('Berkas bukan foto yang dapat dibaca.');
        }

        // Foto HP menyimpan piksel apa adanya + tag EXIF "Orientation". Karena EXIF dibuang,
        // rotasinya harus diterapkan dulu; kalau tidak, foto potret tersimpan miring.
        if ($info[2] === IMAGETYPE_JPEG) {
            $source = $this->applyExifOrientation($source, $file->getRealPath());
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $side = min($w, $h);
        $canvas = imagecreatetruecolor(self::SIZE, self::SIZE);
        // JPEG tidak punya transparansi; tanpa ini bagian transparan PNG/WebP jadi hitam.
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2), self::SIZE, self::SIZE, $side, $side);

        ob_start();
        imagejpeg($canvas, null, 85);
        $jpeg = (string) ob_get_clean();
        imagedestroy($source);
        imagedestroy($canvas);

        $path = 'avatars/'.Str::random(24).'.jpg';
        Storage::disk('local')->put($path, $jpeg);

        $old = $user->photo_path;
        $user->forceFill(['photo_path' => $path])->save();
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return $path;
    }

    /** Terapkan tag EXIF Orientation (1–8) ke piksel. imagerotate() berputar berlawanan jarum jam. */
    private function applyExifOrientation(\GdImage $image, string $path): \GdImage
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

    public function remove(User $user): void
    {
        if ($user->photo_path) {
            Storage::disk('local')->delete($user->photo_path);
        }
        $user->forceFill(['photo_path' => null])->save();
    }
}
