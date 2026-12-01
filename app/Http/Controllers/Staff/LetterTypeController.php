<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\LetterType;
use App\Models\LetterTypeField;
use App\Models\LetterTypeRequirement;
use App\Models\LetterTypeVersion;
use App\Models\Signatory;
use App\Services\ActivityLogger;
use App\Services\DocumentRenderer;
use App\Services\PlaceholderCatalog;
use App\Services\TemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterTypeController extends Controller
{
    public function index(): View
    {
        return view('staff.letter-types.index', [
            'types' => LetterType::query()->with(['currentVersion', 'signatory', 'requirements'])->withCount(['fields'])->orderBy('sort')->orderBy('name')->paginate(12)->withQueryString(),
        ]);
    }

    public function codes(): View
    {
        return view('staff.letter-types.codes', ['catalog' => PlaceholderCatalog::builtIn()]);
    }

    public function create(): View
    {
        return view('staff.letter-types.form', ['type' => new LetterType(['estimated_days' => 2, 'is_active' => true]), 'signatories' => Signatory::query()->where('is_active', true)->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['code'] = $this->uniqueCode($data['name']);
        $data['sort'] = (int) LetterType::query()->max('sort') + 1;
        $type = LetterType::query()->create($data);
        ActivityLogger::log('letter_type.created', "Jenis surat {$type->name} dibuat", $type);

        return redirect()->route('staff.letter-types.edit', $type)->with('success', 'Jenis surat dibuat. Sekarang unggah template Word-nya.');
    }

    public function edit(LetterType $letterType): View
    {
        $letterType->load(['fields', 'requirements', 'currentVersion']);

        return view('staff.letter-types.edit', [
            'type' => $letterType,
            'versions' => $letterType->versions()->with('uploader')->paginate(10)->fragment('template'),
            'signatories' => Signatory::query()->where('is_active', true)->get(),
        ]);
    }

    public function update(Request $request, LetterType $letterType): RedirectResponse
    {
        $letterType->update($this->validated($request));
        ActivityLogger::log('letter_type.updated', "Jenis surat {$letterType->name} diubah", $letterType);

        return back()->with('success', 'Pengaturan jenis surat disimpan.');
    }

    public function destroy(LetterType $letterType): RedirectResponse
    {
        if ($letterType->requests()->exists() || $letterType->letters()->exists()) {
            return back()->with('error', 'Jenis surat tidak bisa dihapus karena sudah memiliki pengajuan atau surat keluar. Nonaktifkan saja.');
        }

        $name = $letterType->name;
        DB::transaction(function () use ($letterType) {
            foreach ($letterType->versions as $version) {
                Storage::disk('local')->delete($version->file_path);
            }
            $letterType->update(['current_version_id' => null]);
            $letterType->delete();
        });

        ActivityLogger::log('letter_type.deleted', "Jenis surat {$name} dihapus");

        return redirect()->route('staff.letter-types.index')->with('success', "Jenis surat {$name} dihapus.");
    }

    public function duplicate(LetterType $letterType, TemplateService $templates): RedirectResponse
    {
        $copy = DB::transaction(function () use ($letterType, $templates) {
            $copy = $letterType->replicate(['current_version_id']);
            $copy->name = $letterType->name.' (salinan)';
            $copy->code = $this->uniqueCode($copy->name);
            $copy->is_active = false;
            $copy->save();

            foreach ($letterType->fields as $field) {
                $copy->fields()->create($field->only(['key', 'label', 'type', 'is_required', 'sort']));
            }
            foreach ($letterType->requirements as $req) {
                $copy->requirements()->create($req->only(['name', 'is_required', 'sort']));
            }
            if ($letterType->currentVersion) {
                $templates->store($copy, $letterType->currentVersion->absolutePath(), $letterType->currentVersion->original_name, auth()->user());
            }

            return $copy;
        });

        return redirect()->route('staff.letter-types.edit', $copy)->with('success', 'Jenis surat diduplikat (nonaktif). Ubah nama dan templatenya, lalu aktifkan.');
    }

    /** Langkah 1: unggah dan periksa template. */
    public function uploadTemplate(Request $request, LetterType $letterType, TemplateService $templates): RedirectResponse
    {
        $request->validate([
            'template' => ['required', 'file', 'mimes:docx', 'max:'.config('suratdesa.max_template_kb')],
        ], ['template.mimes' => 'Template harus berupa file Word (.docx).'], ['template' => 'file template']);

        $file = $request->file('template');
        $draft = 'template-drafts/'.Str::random(20).'.docx';
        Storage::disk('local')->putFileAs('template-drafts', $file, basename($draft));

        try {
            $report = $templates->inspect(Storage::disk('local')->path($draft), $letterType);
        } catch (RuntimeException $e) {
            Storage::disk('local')->delete($draft);

            return back()->with('error', $e->getMessage());
        }

        $request->session()->put('template_draft.'.$letterType->id, [
            'path' => $draft,
            'name' => $file->getClientOriginalName(),
            'report' => $report,
        ]);

        return redirect()->route('staff.letter-types.review', $letterType);
    }

    /** Langkah 2: tinjau hasil pemeriksaan. */
    public function review(Request $request, LetterType $letterType): View|RedirectResponse
    {
        $draft = $request->session()->get('template_draft.'.$letterType->id);
        if (! $draft) {
            return redirect()->route('staff.letter-types.edit', $letterType);
        }

        return view('staff.letter-types.review', ['type' => $letterType, 'draft' => $draft]);
    }

    public function reviewPreview(Request $request, LetterType $letterType, DocumentRenderer $renderer): BinaryFileResponse|Response
    {
        $draft = $request->session()->get('template_draft.'.$letterType->id);
        abort_unless($draft, 404);

        $version = new LetterTypeVersion(['file_path' => $draft['path']]);
        $values = $renderer->sampleValues($letterType, $draft['report']['custom']);

        return $this->imageResponse(fn () => $renderer->convert($renderer->docx($version, $values), 'png'));
    }

    /** Langkah 3: terbitkan sebagai versi baru. */
    public function publish(Request $request, LetterType $letterType, TemplateService $templates): RedirectResponse
    {
        $draft = $request->session()->pull('template_draft.'.$letterType->id);
        abort_unless($draft, 404);

        if (! empty($draft['report']['typo'])) {
            Storage::disk('local')->delete($draft['path']);

            return redirect()->route('staff.letter-types.edit', $letterType)->with('error', 'Template masih berisi kode isian yang salah ketik. Perbaiki di Word lalu unggah ulang.');
        }

        $templates->store($letterType, Storage::disk('local')->path($draft['path']), $draft['name'], $request->user());
        Storage::disk('local')->delete($draft['path']);

        return redirect()->route('staff.letter-types.edit', $letterType)->with('success', 'Template diterbitkan sebagai versi baru.');
    }

    public function cancelReview(Request $request, LetterType $letterType): RedirectResponse
    {
        $draft = $request->session()->pull('template_draft.'.$letterType->id);
        if ($draft) {
            Storage::disk('local')->delete($draft['path']);
        }

        return redirect()->route('staff.letter-types.edit', $letterType);
    }

    public function preview(LetterType $letterType, DocumentRenderer $renderer): BinaryFileResponse|Response
    {
        $version = $letterType->currentVersion;
        abort_unless($version, 404);

        return $this->imageResponse(fn () => $renderer->convert($renderer->docx($version, $renderer->sampleValues($letterType->load('fields'))), 'png'));
    }

    private function imageResponse(callable $make): BinaryFileResponse|Response
    {
        try {
            $png = $make();
        } catch (RuntimeException $e) {
            report($e);

            return response($e->getMessage(), 503);
        }

        return response()->file($png, ['Content-Type' => 'image/png', 'Cache-Control' => 'no-store'])->deleteFileAfterSend();
    }

    public function downloadVersion(LetterTypeVersion $version): StreamedResponse
    {
        $name = Str::slug($version->letterType->name).'-v'.$version->version.'.docx';

        return Storage::disk('local')->download($version->file_path, $name);
    }

    public function restoreVersion(LetterTypeVersion $version): RedirectResponse
    {
        $type = $version->letterType;
        $type->update(['current_version_id' => $version->id]);
        ActivityLogger::log('template.restored', "Template {$type->name} dikembalikan ke versi {$version->version}", $type);

        return back()->with('success', "Template dikembalikan ke versi {$version->version}.");
    }

    public function destroyVersion(LetterTypeVersion $version): RedirectResponse
    {
        $type = $version->letterType;
        if ($version->id === $type->current_version_id) {
            return back()->with('error', 'Versi template yang sedang dipakai tidak bisa dihapus.');
        }

        $num = $version->version;
        Storage::disk('local')->delete($version->file_path);
        $version->delete();
        ActivityLogger::log('template.deleted', "Template {$type->name} versi {$num} dihapus", $type);

        return back()->with('success', "Template versi {$num} dihapus.");
    }

    public function storeField(Request $request, LetterType $letterType): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'regex:/^[a-z0-9_]+$/', 'max:50', Rule::notIn(array_keys(PlaceholderCatalog::builtIn())),
                Rule::unique('letter_type_fields')->where('letter_type_id', $letterType->id)],
            'label' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(array_keys(LetterTypeField::TYPES))],
            'is_required' => ['boolean'],
        ], ['key.regex' => 'Kode hanya boleh huruf kecil, angka, dan garis bawah.', 'key.not_in' => 'Kode ini sudah menjadi kode bawaan.'], ['key' => 'kode']);

        $letterType->fields()->create($data + ['is_required' => false, 'sort' => (int) $letterType->fields()->max('sort') + 1]);

        return back()->with('success', 'Kolom isian ditambahkan. Pakai {{'.$data['key'].'}} di template Word.');
    }

    public function updateField(Request $request, LetterTypeField $field): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(array_keys(LetterTypeField::TYPES))],
            'is_required' => ['boolean'],
            'sort' => ['nullable', 'integer'],
        ]);
        $field->update($data + ['is_required' => false]);

        return back()->with('success', 'Kolom isian diperbarui.');
    }

    public function destroyField(LetterTypeField $field): RedirectResponse
    {
        $field->delete();

        return back()->with('success', 'Kolom isian dihapus.');
    }

    public function storeRequirement(Request $request, LetterType $letterType): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], 'is_required' => ['boolean']], [], ['name' => 'nama berkas']);
        $letterType->requirements()->create($data + ['is_required' => false, 'sort' => (int) $letterType->requirements()->max('sort') + 1]);

        return back()->with('success', 'Berkas pendukung ditambahkan.');
    }

    public function updateRequirement(Request $request, LetterTypeRequirement $requirement): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], 'is_required' => ['boolean']]);
        $requirement->update($data + ['is_required' => false]);

        return back()->with('success', 'Berkas pendukung diperbarui.');
    }

    public function destroyRequirement(LetterTypeRequirement $requirement): RedirectResponse
    {
        $requirement->delete();

        return back()->with('success', 'Berkas pendukung dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'classification_code' => ['required', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:500'],
            'estimated_days' => ['required', 'integer', 'min:1', 'max:30'],
            'signatory_id' => ['nullable', 'exists:signatories,id'],
            'second_signatory_id' => ['nullable', 'exists:signatories,id', 'different:signatory_id'],
            'needs_attachments' => ['boolean'],
            'is_active' => ['boolean'],
        ], ['second_signatory_id.different' => 'Penandatangan 2 harus berbeda dari Penandatangan 1.'], [
            'name' => 'nama surat',
            'classification_code' => 'kode klasifikasi',
            'estimated_days' => 'perkiraan lama proses',
            'signatory_id' => 'penandatangan',
            'second_signatory_id' => 'penandatangan 2',
        ]);

        return $data + ['needs_attachments' => false, 'is_active' => false];
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::limit(Str::slug($name, '_'), 30, '');
        $code = $base;
        $i = 2;
        while (LetterType::query()->where('code', $code)->exists()) {
            $code = $base.'_'.$i++;
        }

        return $code;
    }
}
