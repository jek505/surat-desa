<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\Gd;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Logo desa: diunggah admin, disimpan ulang lewat GD agar metadata dan isi berbahaya terbuang. */
class BrandingService
{
    public const MAX_SIZE = 512;

    public function storeLogo(UploadedFile $file): string
    {
        Gd::ensure();
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source) {
            throw new RuntimeException('Berkas bukan gambar yang dapat dibaca.');
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $scale = min(1, self::MAX_SIZE / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $canvas = imagecreatetruecolor($nw, $nh);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagepng($canvas, null, 9);
        $png = (string) ob_get_clean();
        imagedestroy($source);
        imagedestroy($canvas);

        $path = 'branding/logo-'.Str::random(16).'.png';
        Storage::disk('local')->put($path, $png);

        $old = Setting::get('logo_path');
        Setting::put(['logo_path' => $path]);
        if ($old && $old !== $path) {
            Storage::disk('local')->delete($old);
        }

        return $path;
    }

    public function removeLogo(): void
    {
        if ($old = Setting::get('logo_path')) {
            Storage::disk('local')->delete($old);
        }
        Setting::put(['logo_path' => null]);
    }

    /** Lambang pengganti: lingkaran warna desa dengan huruf awal nama desa. */
    public function fallbackSvg(): string
    {
        $name = trim(preg_replace('/^desa\s+/i', '', (string) Setting::get('village_name')));
        $initials = collect(preg_split('/\s+/', $name))->filter()->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'D';
        $color = Setting::get('brand_color');
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $color) ? $color : '#1E4D3A';

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            .'<circle cx="32" cy="32" r="31" fill="'.$color.'"/>'
            .'<circle cx="32" cy="32" r="26" fill="none" stroke="#F2B705" stroke-width="2"/>'
            .'<text x="32" y="40" text-anchor="middle" font-family="Georgia, serif" font-size="22" font-weight="700" fill="#FFFFFF">'
            .e($initials).'</text></svg>';
    }
}
