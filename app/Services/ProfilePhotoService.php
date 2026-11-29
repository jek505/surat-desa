<?php

namespace App\Services;

use App\Models\User;
use App\Support\ImageCrop;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Foto profil warga: dipotong persegi sesuai posisi yang diatur warga (bawaan: tengah),
 * diperkecil 256x256, disimpan ulang sebagai JPEG lewat GD. Metadata (termasuk lokasi GPS
 * dari HP) dan isi tersembunyi ikut terbuang. Disimpan di disk privat; hanya pemilik dan
 * petugas yang bisa melihat.
 */
class ProfilePhotoService
{
    public const SIZE = 256;

    /** @param  array{x?: mixed, y?: mixed, size?: mixed}|null  $crop */
    public function store(User $user, UploadedFile $file, ?array $crop = null): string
    {
        $source = ImageCrop::load($file);
        $canvas = ImageCrop::square($source, $crop, self::SIZE, transparent: false, allowOutside: false);

        // Foto lebih kecil dari 256 px tetap disimpan 256 px agar tampil seragam.
        if (imagesx($canvas) !== self::SIZE) {
            $resized = imagescale($canvas, self::SIZE, self::SIZE, IMG_BICUBIC);
            imagedestroy($canvas);
            $canvas = $resized;
        }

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

    public function remove(User $user): void
    {
        if ($user->photo_path) {
            Storage::disk('local')->delete($user->photo_path);
        }
        $user->forceFill(['photo_path' => null])->save();
    }
}
