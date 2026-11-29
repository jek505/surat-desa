<?php

namespace App\Http\Controllers\Staff;

use App\Enums\Relationship;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\RequestAttachment;
use App\Services\ActivityLogger;
use App\Services\DocumentRenderer;
use App\Services\RequestWorkflow;
use App\Support\LetterForm;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RequestController extends Controller
{
    public function __construct(private RequestWorkflow $workflow) {}

    public function index(Request $request): View
    {
        $status = $request->query('status') ?: 'all';
        $search = trim((string) $request->query('q'));

        $requests = LetterRequest::query()->with(['letterType', 'letter', 'user'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->query('type'), fn ($q, $type) => $q->where('letter_type_id', $type))
            ->when($request->query('date'), fn ($q, $date) => $q->whereDate('created_at', $date))
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('subject_name', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            }))
            ->orderBy($status === RequestStatus::Submitted->value ? 'created_at' : 'updated_at', $status === RequestStatus::Submitted->value ? 'asc' : 'desc')
            ->paginate(20)->withQueryString();

        return view('staff.requests.index', [
            'requests' => $requests,
            'status' => $status,
            'search' => $search,
            'types' => LetterType::query()->orderBy('name')->get(),
        ]);
    }

    public function show(LetterRequest $letterRequest): View
    {
        $letterRequest->load(['letterType.fields', 'letterType.requirements', 'letter', 'histories.user', 'attachments', 'user', 'creator']);

        return view('staff.requests.show', ['r' => $letterRequest]);
    }

    public function chooseOffline(): View
    {
        $type = LetterType::query()->active()->whereNotNull('current_version_id')->firstOrFail();

        return $this->createOffline($type);
    }

    public function createOffline(LetterType $type): View
    {
        abort_unless($type->is_active && $type->current_version_id, 404);

        return view('staff.requests.offline', [
            'type' => $type->load(['fields', 'requirements']),
            'types' => LetterType::query()->active()->whereNotNull('current_version_id')->get(),
        ]);
    }

    public function storeOffline(Request $request, LetterType $type): RedirectResponse
    {
        $type->load(['fields', 'requirements']);
        if ($request->filled('contact_phone')) {
            $request->merge(['contact_phone' => Phone::normalize($request->input('contact_phone'))]);
        }
        $request->validate(LetterForm::rules($type, [], false) + ['contact_phone' => ['nullable', Phone::RULE]],
            ['contact_phone.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.'],
            LetterForm::attributes($type) + ['contact_phone' => 'nomor WhatsApp']);

        $data = LetterForm::data($request, $type);
        if ($request->filled('contact_phone')) {
            $data['contact_phone'] = $request->input('contact_phone');
        }

        $letterRequest = $this->workflow->submit(null, $type, Relationship::Self, $data,
            $request->input('notes'), LetterForm::files($request, $type), $request->user());

        if ($request->boolean('approve')) {
            return $this->run(fn () => $this->workflow->approve($letterRequest, $request->user()),
                $letterRequest, 'Pengajuan '.$letterRequest->code.' dibuat dan disetujui.');
        }

        return redirect()->route('staff.requests.show', $letterRequest)->with('success', 'Pengajuan offline dibuat: '.$letterRequest->code);
    }

    public function edit(LetterRequest $letterRequest): View
    {
        abort_unless($letterRequest->status->isEditableByStaff() && ! $letterRequest->isPurged(), 403);

        return view('staff.requests.form', [
            'type' => $letterRequest->letterType->load(['fields', 'requirements']),
            'r' => $letterRequest,
            'prefill' => $letterRequest->data + ['notes' => $letterRequest->notes],
        ]);
    }

    public function update(Request $request, LetterRequest $letterRequest): RedirectResponse
    {
        $type = $letterRequest->letterType->load(['fields', 'requirements']);
        $existing = $letterRequest->attachments()->pluck('letter_type_requirement_id')->filter()->all();
        $request->validate(LetterForm::rules($type, $existing, false), [], LetterForm::attributes($type));

        // Nomor WA kontak (warga datang langsung) tidak ada di formulir koreksi: pertahankan.
        $data = LetterForm::data($request, $type) + array_filter(['contact_phone' => $letterRequest->data['contact_phone'] ?? null]);

        return $this->run(fn () => $this->workflow->updateData($letterRequest, $request->user(), $data, $request->input('notes')),
            $letterRequest, 'Data pengajuan diperbarui.');
    }

    public function revision(Request $request, LetterRequest $letterRequest): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']], [], ['note' => 'catatan perbaikan']);

        return $this->run(fn () => $this->workflow->requestRevision($letterRequest, $request->user(), $data['note']),
            $letterRequest, 'Pengajuan dikembalikan ke warga untuk diperbaiki.');
    }

    public function reject(Request $request, LetterRequest $letterRequest): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']], [], ['reason' => 'alasan penolakan']);

        return $this->run(fn () => $this->workflow->reject($letterRequest, $request->user(), $data['reason']),
            $letterRequest, 'Pengajuan ditolak.');
    }

    public function approve(Request $request, LetterRequest $letterRequest): RedirectResponse
    {
        try {
            $letter = $this->workflow->approve($letterRequest, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('staff.requests.show', $letterRequest)->with('success', 'Disetujui. Nomor surat: '.$letter->number);
    }

    public function sign(Request $request, LetterRequest $letterRequest): RedirectResponse
    {
        return $this->run(fn () => $this->workflow->markSigned($letterRequest, $request->user()),
            $letterRequest, 'Surat ditandai sudah ditandatangani dan siap diambil.');
    }

    public function handOver(Request $request, LetterRequest $letterRequest): RedirectResponse
    {
        $data = $request->validate(
            ['recipient' => ['required', 'string', 'max:120'], 'relation' => ['nullable', 'string', 'max:40']],
            [], ['recipient' => 'nama penerima', 'relation' => 'hubungan penerima']
        );
        $recipient = trim($data['recipient']).(filled($data['relation'] ?? null) ? ' ('.trim($data['relation']).')' : '');

        return $this->run(fn () => $this->workflow->handOver($letterRequest, $request->user(), $recipient),
            $letterRequest, 'Surat diserahkan. Pengajuan selesai.');
    }

    public function cancelLetter(Request $request, LetterRequest $letterRequest): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], [], ['reason' => 'alasan pembatalan']);

        return $this->run(fn () => $this->workflow->cancelLetter($letterRequest, $request->user(), $data['reason']),
            $letterRequest, 'Surat dibatalkan. Nomornya tidak akan dipakai ulang.');
    }

    public function download(Request $request, LetterRequest $letterRequest, string $format, DocumentRenderer $renderer): BinaryFileResponse|RedirectResponse
    {
        abort_unless(in_array($format, ['pdf', 'docx'], true), 404);
        $letter = $letterRequest->letter;
        abort_unless($letter && $letterRequest->status->isNumbered(), 404);

        if ($letterRequest->isPurged()) {
            return back()->with('error', 'Data surat sudah dihapus sesuai masa simpan, sehingga tidak dapat dicetak ulang.');
        }

        try {
            $values = $renderer->values($letterRequest, $letter);
            $path = $format === 'pdf'
                ? $renderer->pdf($letterRequest->version, $values)
                : $renderer->docx($letterRequest->version, $values);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $ulang = $letter->printed_at !== null;
        $this->workflow->markPrinted($letterRequest, $request->user());
        ActivityLogger::log('letter.downloaded', "Surat {$letter->number} diunduh ({$format}".($ulang ? ', cetak ulang' : '').')', $letterRequest);

        $name = Str::slug($letterRequest->letterType->name.'-'.$letterRequest->subject_name).'.'.$format;

        return response()->download($path, $name)->deleteFileAfterSend();
    }

    public function preview(LetterRequest $letterRequest, DocumentRenderer $renderer): BinaryFileResponse|Response
    {
        abort_if($letterRequest->isPurged(), 404);
        $version = $letterRequest->version ?? $letterRequest->letterType->currentVersion;

        try {
            $png = $renderer->previewImage($version, $renderer->values($letterRequest, $letterRequest->letter));
        } catch (\RuntimeException $e) {
            report($e);

            return response($e->getMessage(), 503);
        }

        return response()->file($png, [
            'Content-Type' => 'image/png', 'Cache-Control' => 'no-store',
        ])->deleteFileAfterSend();
    }

    public function attachment(RequestAttachment $attachment): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);
        ActivityLogger::log('attachment.viewed', "Berkas {$attachment->name} dilihat", $attachment->letterRequest);

        return Storage::disk('local')->response($attachment->path, null, ['Cache-Control' => 'no-store']);
    }

    public function revealNik(LetterRequest $letterRequest): JsonResponse
    {
        ActivityLogger::log('nik.viewed', "NIK pada pengajuan {$letterRequest->code} dilihat", $letterRequest);

        return response()->json(['nik' => $letterRequest->value('nik')]);
    }

    private function run(callable $action, LetterRequest $letterRequest, string $message): RedirectResponse
    {
        try {
            $action();
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('staff.requests.show', $letterRequest)->with('success', $message);
    }
}
