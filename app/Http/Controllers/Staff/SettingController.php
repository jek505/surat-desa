<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\LetterCounter;
use App\Models\LetterType;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\BrandingService;
use App\Services\LetterNumberService;
use App\Support\Color;
use App\Support\ImageCrop;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(LetterNumberService $numbers): View
    {
        $types = LetterType::query()->orderBy('name')->get();
        $sample = $types->first() ? $numbers->format($types->first(), 12, now()) : null;

        return view('staff.settings', [
            'settings' => collect(Setting::DEFAULTS)->map(fn ($v, $k) => Setting::get($k)),
            'counters' => LetterCounter::query()->where('year', now()->year)->get()->keyBy('scope'),
            'types' => $types,
            'sample' => $sample,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'village_name' => ['required', 'string', 'max:100'],
            'village_code' => ['required', 'string', 'max:30'],
            'district' => ['required', 'string', 'max:100'],
            'regency' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'village_address' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'service_hours' => ['nullable', 'string', 'max:150'],
            'village_whatsapp' => ['nullable', 'string', 'max:20', 'regex:/^(\+?62|0)?8[0-9 \-]{7,14}$/'],
            'brand_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/', function ($attribute, $value, $fail) {
                if (Color::isHex($value) && ! Color::readableWithWhite($value)) {
                    $fail('Warna utama terlalu terang: kontras dengan teks putih hanya '.number_format(Color::contrast($value, '#FFFFFF'), 1, ',', '').':1, minimal 4,5:1. Pilih warna yang lebih gelap.');
                }
            }],
            'number_pattern' => ['required', 'string', 'max:150', 'regex:/\{urut\}/'],
            'number_padding' => ['required', 'integer', 'min:1', 'max:6'],
            'counter_mode' => ['required', Rule::in(['single', 'per_type'])],
            'revision_expiry_days' => ['required', 'integer', 'min:3', 'max:7'],
            'max_requests_per_day' => ['required', 'integer', 'min:0', 'max:100'],
            'data_retention_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'pickup_reminder_days' => ['required', 'integer', 'min:1', 'max:365'],
        ], [
            'number_pattern.regex' => 'Pola nomor wajib memuat {urut}.',
            'village_whatsapp.regex' => 'Nomor WhatsApp desa tidak valid. Contoh: 0812 3456 7890.',
            'brand_color.regex' => 'Warna utama harus berupa kode warna, contoh #1E4D3A.',
        ], ['village_whatsapp' => 'WhatsApp desa', 'brand_color' => 'warna utama']);

        $data['village_whatsapp'] = filled($data['village_whatsapp'] ?? null) ? Phone::normalize($data['village_whatsapp']) : null;
        $data['brand_color'] = strtoupper($data['brand_color']);

        Setting::put($data);
        ActivityLogger::log('settings.updated', 'Pengaturan desa diubah');

        return back()->with('success', 'Pengaturan disimpan.');
    }

    public function uploadLogo(Request $request, BrandingService $branding): RedirectResponse
    {
        $request->validate([
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:min_width=64,min_height=64,max_width=6000,max_height=6000'],
            ...ImageCrop::rules(),
        ], [], ['logo' => 'logo desa']);

        try {
            $branding->storeLogo($request->file('logo'), $request->input('crop'));
        } catch (\RuntimeException $e) {
            return back()->withErrors(['logo' => $e->getMessage()]);
        }
        ActivityLogger::log('settings.logo', 'Logo desa diganti');

        return back()->with('success', 'Logo desa diperbarui.');
    }

    public function removeLogo(BrandingService $branding): RedirectResponse
    {
        $branding->removeLogo();
        ActivityLogger::log('settings.logo', 'Logo desa dihapus');

        return back()->with('success', 'Logo desa dihapus. Lambang huruf awal desa dipakai sebagai gantinya.');
    }

    public function updateCounter(Request $request, LetterNumberService $numbers): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'scope' => ['required', 'string'],
            'last_number' => ['required', 'integer', 'min:0'],
        ], [], ['last_number' => 'nomor urut terakhir']);

        $numbers->setLast($data['year'], $data['scope'], $data['last_number']);
        ActivityLogger::log('counter.updated', "Counter {$data['scope']} tahun {$data['year']} diatur ke {$data['last_number']}");

        return back()->with('success', 'Nomor urut terakhir disimpan. Surat berikutnya mendapat nomor '.($data['last_number'] + 1).'.');
    }
}
