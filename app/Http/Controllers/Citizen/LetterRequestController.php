<?php

namespace App\Http\Controllers\Citizen;

use App\Enums\Relationship;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\SavedPerson;
use App\Models\Setting;
use App\Services\DocumentRenderer;
use App\Services\RequestWorkflow;
use App\Support\LetterForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LetterRequestController extends Controller
{
    public function __construct(private RequestWorkflow $workflow) {}

    public function choose(): View
    {
        return view('citizen.requests.choose', ['types' => LetterType::query()->active()->get()]);
    }

    public function create(Request $request, LetterType $type): View
    {
        abort_unless($type->is_active && $type->current_version_id, 404);
        $user = $request->user();
        $type->load(['fields', 'requirements']);

        $prefill = [];
        if ($from = $request->query('dari')) {
            $source = $user->letterRequests()->where('code', $from)->first();
            if ($source && ! $source->isPurged()) {
                $prefill = $source->data + ['relationship' => $source->relationship->value, 'notes' => $source->notes];
            }
        }

        return view('citizen.requests.form', [
            'type' => $type,
            'persons' => $user->savedPersons()->orderByRaw("relationship = 'self' desc")->orderBy('name')->get(),
            'prefill' => $prefill,
            'letterRequest' => null,
        ]);
    }

    public function store(Request $request, LetterType $type): RedirectResponse
    {
        abort_unless($type->is_active && $type->current_version_id, 404);
        $user = $request->user();
        $type->load(['fields', 'requirements']);

        $limit = Setting::int('max_requests_per_day');
        if ($limit > 0 && $user->letterRequests()->whereDate('created_at', today())->count() >= $limit) {
            throw ValidationException::withMessages(['limit' => "Batas pengajuan hari ini ({$limit} pengajuan) sudah tercapai. Silakan coba lagi besok."]);
        }

        $request->validate(LetterForm::rules($type), [], LetterForm::attributes($type));
        $data = LetterForm::data($request, $type);
        $relationship = Relationship::from($request->input('relationship'));

        if ($request->boolean('save_person')) {
            $this->savePerson($request, $relationship, $data);
        }

        $letterRequest = $this->workflow->submit($user, $type, $relationship, $data, $request->input('notes'), LetterForm::files($request, $type));

        return redirect()->route('citizen.requests.show', $letterRequest)
            ->with('success', 'Pengajuan terkirim dengan kode '.$letterRequest->code.'. Pantau progresnya di halaman ini.');
    }

    public function show(Request $request, LetterRequest $letterRequest): View
    {
        $this->authorizeOwner($request, $letterRequest);
        $letterRequest->load(['letterType', 'letter', 'histories', 'attachments']);

        return view('citizen.requests.show', ['letterRequest' => $letterRequest]);
    }

    public function preview(Request $request, LetterRequest $letterRequest, DocumentRenderer $renderer): BinaryFileResponse|Response
    {
        $this->authorizeOwner($request, $letterRequest);
        abort_if($letterRequest->isPurged(), 404);

        $version = $letterRequest->version ?? $letterRequest->letterType->currentVersion;
        // Pratinjau warga tidak pernah menampilkan nomor surat.
        try {
            $png = $renderer->previewImage($version, $renderer->values($letterRequest));
        } catch (\RuntimeException $e) {
            report($e);

            return response('Pratinjau belum dapat dibuat.', 503);
        }

        return response()->file($png, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store',
            'Content-Disposition' => 'inline',
        ])->deleteFileAfterSend();
    }

    public function edit(Request $request, LetterRequest $letterRequest): View
    {
        $this->authorizeOwner($request, $letterRequest);
        abort_unless($letterRequest->status === RequestStatus::NeedsRevision, 403);
        $type = $letterRequest->letterType->load(['fields', 'requirements']);

        return view('citizen.requests.form', [
            'type' => $type,
            'persons' => collect(),
            'prefill' => $letterRequest->data + ['relationship' => $letterRequest->relationship->value, 'notes' => $letterRequest->notes],
            'letterRequest' => $letterRequest->load('attachments'),
        ]);
    }

    public function update(Request $request, LetterRequest $letterRequest): RedirectResponse
    {
        $this->authorizeOwner($request, $letterRequest);
        abort_unless($letterRequest->status === RequestStatus::NeedsRevision, 403);
        $type = $letterRequest->letterType->load(['fields', 'requirements']);

        $existing = $letterRequest->attachments()->pluck('letter_type_requirement_id')->filter()->all();
        $request->validate(LetterForm::rules($type, $existing, false), [], LetterForm::attributes($type));

        $this->workflow->resubmit($letterRequest, $request->user(), LetterForm::data($request, $type), $request->input('notes'), LetterForm::files($request, $type));

        return redirect()->route('citizen.requests.show', $letterRequest)->with('success', 'Perbaikan terkirim. Pengajuan akan diperiksa kembali.');
    }

    public function cancel(Request $request, LetterRequest $letterRequest): RedirectResponse
    {
        $this->authorizeOwner($request, $letterRequest);

        try {
            $this->workflow->cancelByCitizen($letterRequest, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('citizen.requests.show', $letterRequest)->with('success', 'Pengajuan dibatalkan.');
    }

    private function authorizeOwner(Request $request, LetterRequest $letterRequest): void
    {
        abort_unless($letterRequest->user_id === $request->user()->id, 404);
    }

    private function savePerson(Request $request, Relationship $relationship, array $data): void
    {
        $user = $request->user();
        $attributes = collect($data)->only(SavedPerson::PERSON_FIELDS)->all();

        if ($relationship === Relationship::Self) {
            $user->selfPerson()->updateOrCreate(['relationship' => Relationship::Self], $attributes);

            return;
        }

        $existing = $user->savedPersons()->get()->first(fn (SavedPerson $p) => $p->nik === $data['nik']);
        // Mencentang "simpan" untuk orang lain = pernyataan izin (lihat teks checkbox di form).
        $person = $existing ?? $user->savedPersons()->make();
        $person->forceFill($attributes + ['relationship' => $relationship, 'consent_at' => now()])->save();
    }
}
