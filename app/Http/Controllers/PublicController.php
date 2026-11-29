<?php

namespace App\Http\Controllers;

use App\Enums\LetterStatus;
use App\Models\Announcement;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Setting;
use App\Services\BrandingService;
use App\Support\Name;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PublicController extends Controller
{
    public function home(): View
    {
        $active = Letter::query()->where('status', LetterStatus::Active);

        return view('public.home', [
            'types' => LetterType::query()->active()->with('requirements')->get(),
            'announcements' => Announcement::query()->visible()->take(2)->get(),
            'issuedThisMonth' => (clone $active)->whereBetween('issued_on', [now()->startOfMonth(), now()->endOfMonth()])->count(),
        ]);
    }

    public function requirements(): View
    {
        return view('public.requirements', [
            'types' => LetterType::query()->active()->with(['fields', 'requirements'])->get(),
        ]);
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }

    public function verifyForm(): View
    {
        return view('public.verify');
    }

    /**
     * Cek keaslian: jawab apakah nomor terdaftar, sah (sudah ditandatangani), atau dibatalkan.
     * Nama hanya ditampilkan tersamar agar pemeriksa bisa mencocokkan dengan surat fisik
     * tanpa membocorkan data pribadi.
     */
    public function verify(Request $request): View
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:100'],
            'issued_on' => ['required', 'date'],
        ], [], ['number' => 'nomor surat', 'issued_on' => 'tanggal surat']);

        $letter = Letter::query()->with('letterType')
            ->where('number', trim($data['number']))
            ->whereDate('issued_on', $data['issued_on'])
            ->first();

        $result = match (true) {
            $letter === null => 'not_found',
            $letter->isCancelled() => 'cancelled',
            $letter->is_manual || $letter->signed_at !== null => 'valid',
            default => 'unsigned',
        };

        return view('public.verify', [
            'letter' => $letter,
            'result' => $result,
            'maskedName' => $letter ? Name::mask($letter->subject_name) : null,
            'checked' => true,
        ]);
    }

    /** Logo desa untuk header, favicon, dan halaman publik. */
    public function logo(BrandingService $branding): Response
    {
        $path = Setting::get('logo_path');
        if ($path && Storage::disk('local')->exists($path)) {
            return response()->file(Storage::disk('local')->path($path), [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        return response($branding->fallbackSvg(), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
