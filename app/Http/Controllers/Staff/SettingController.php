<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\LetterCounter;
use App\Models\LetterType;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\LetterNumberService;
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
            'number_pattern' => ['required', 'string', 'max:150', 'regex:/\{urut\}/'],
            'number_padding' => ['required', 'integer', 'min:1', 'max:6'],
            'counter_mode' => ['required', Rule::in(['single', 'per_type'])],
            'revision_expiry_days' => ['required', 'integer', 'min:3', 'max:7'],
            'max_requests_per_day' => ['required', 'integer', 'min:0', 'max:100'],
            'data_retention_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'pickup_reminder_days' => ['required', 'integer', 'min:1', 'max:365'],
        ], ['number_pattern.regex' => 'Pola nomor wajib memuat {urut}.']);

        Setting::put($data);
        ActivityLogger::log('settings.updated', 'Pengaturan desa diubah');

        return back()->with('success', 'Pengaturan disimpan.');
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
