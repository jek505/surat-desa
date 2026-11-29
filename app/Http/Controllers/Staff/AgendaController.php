<?php

namespace App\Http\Controllers\Staff;

use App\Enums\LetterStatus;
use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterCounter;
use App\Models\LetterType;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\LetterNumberService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgendaController extends Controller
{
    public function index(Request $request): View
    {
        return view('staff.agenda.index', [
            'letters' => $this->query($request)->paginate(25)->withQueryString(),
            'types' => LetterType::query()->orderBy('name')->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $letters = $this->query($request)->get();
        ActivityLogger::log('agenda.exported', 'Buku agenda diekspor ('.$letters->count().' surat)');

        return response()->streamDownload(function () use ($letters) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['No', 'Nomor Surat', 'Tanggal', 'Jenis Surat', 'Nama', 'Penandatangan', 'Status', 'Manual', 'Diserahkan', 'Penerima'], ';');
            foreach ($letters as $i => $l) {
                fputcsv($out, [
                    $i + 1, $l->number, $l->issued_on->format('d/m/Y'), $l->letterType->name, $l->subject_name,
                    $l->signatory_name, $l->status->label(), $l->is_manual ? 'Ya' : '', $l->handed_over_at?->format('d/m/Y'), $l->recipient_name,
                ], ';');
            }
            fclose($out);
        }, 'buku-agenda-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function createManual(LetterNumberService $numbers): View
    {
        $types = LetterType::query()->orderBy('name')->get();
        $year = now()->year;
        $counters = LetterCounter::query()->where('year', $year)->pluck('last_number', 'scope');

        return view('staff.agenda.manual', [
            'types' => $types,
            'year' => $year,
            // Nomor urut terakhir per jenis surat (bila penghitung per jenis) atau satu penghitung bersama.
            'last' => $types->mapWithKeys(fn ($t) => [$t->id => (int) ($counters[$numbers->scope($t)] ?? 0)]),
            'pattern' => [
                'pola' => Setting::get('number_pattern'),
                'padding' => max(1, Setting::int('number_padding')),
                'kode_desa' => Setting::get('village_code'),
                'kode' => $types->mapWithKeys(fn ($t) => [$t->id => $t->classification_code]),
            ],
        ]);
    }

    public function storeManual(Request $request, LetterNumberService $numbers): RedirectResponse
    {
        $data = $request->validate([
            'letter_type_id' => ['required', 'exists:letter_types,id'],
            'number' => ['nullable', 'string', 'max:100', 'unique:letters,number'],
            'sequence' => ['required', 'integer', 'min:1'],
            'issued_on' => ['required', 'date', 'before_or_equal:today'],
            'subject_name' => ['required', 'string', 'max:150'],
            'signatory_name' => ['nullable', 'string', 'max:150'],
            'signatory_title' => ['nullable', 'string', 'max:150'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], ['number.unique' => 'Nomor surat ini sudah ada di buku agenda.'], [
            'letter_type_id' => 'jenis surat', 'number' => 'nomor surat', 'sequence' => 'nomor urut',
            'issued_on' => 'tanggal surat', 'subject_name' => 'nama',
        ]);

        $type = LetterType::query()->with('signatory')->findOrFail($data['letter_type_id']);
        $date = Carbon::parse($data['issued_on']);
        // Nomor lengkap disusun dari pola penomoran bila tidak diisi sendiri.
        $data['number'] = filled($data['number'] ?? null) ? $data['number'] : $numbers->format($type, (int) $data['sequence'], $date);
        if (Letter::query()->where('number', $data['number'])->exists()) {
            return back()->withInput()->withErrors(['number' => 'Nomor surat '.$data['number'].' sudah ada di buku agenda.']);
        }
        $data['signatory_name'] = $data['signatory_name'] ?? $type->signatory?->name;
        $data['signatory_title'] = $data['signatory_title'] ?? $type->signatory?->title;
        $reason = $data['reason'] ?? null;
        unset($data['reason']);

        try {
            $numbers->registerManual($type, $data['number'], (int) $data['sequence'], $date);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['number' => $e->getMessage()]);
        }

        $letter = Letter::query()->create($data + [
            'year' => $date->year,
            'status' => LetterStatus::Active,
            'is_manual' => true,
            'created_by' => $request->user()->id,
        ]);
        ActivityLogger::log('letter.manual', "Surat manual {$letter->number} dicatat", $letter, array_filter(['alasan' => $reason]));

        return redirect()->route('staff.agenda.index')->with('success', 'Surat manual dicatat di buku agenda.');
    }

    public function cancelManual(Request $request, Letter $letter): RedirectResponse
    {
        abort_unless($letter->is_manual && ! $letter->isCancelled(), 404);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], [], ['reason' => 'alasan']);
        $letter->update(['status' => LetterStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => $data['reason']]);
        ActivityLogger::log('letter.cancelled', "Surat manual {$letter->number} dibatalkan", $letter);

        return back()->with('success', 'Surat dibatalkan.');
    }

    private function query(Request $request): Builder
    {
        return Letter::query()->with(['letterType', 'letterRequest'])
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('issued_on', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('issued_on', '<=', $d))
            ->when($request->query('type'), fn ($q, $t) => $q->where('letter_type_id', $t))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when(trim((string) $request->query('q')), fn ($q, $s) => $q->where(fn ($q) => $q->where('number', 'like', "%{$s}%")->orWhere('subject_name', 'like', "%{$s}%")))
            ->orderByDesc('issued_on')->orderByDesc('sequence');
    }
}
