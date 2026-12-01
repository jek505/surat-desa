<?php

namespace App\Http\Controllers\Staff;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\LetterRequest;
use App\Services\ActivityLogger;
use App\Services\DocumentRenderer;
use App\Services\RequestWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class SignatureQueueController extends Controller
{
    public function index(): View
    {
        return view('staff.signature-queue', [
            // Disetujui (belum dicetak) dan Menunggu TTD (sudah dicetak). Hanya yang sudah dicetak bisa ditandai ditandatangani.
            'requests' => LetterRequest::query()->with(['letterType', 'letter'])
                ->whereIn('status', [RequestStatus::Approved, RequestStatus::AwaitingSignature])
                ->orderBy('approved_at')->paginate(20, ['*'], 'halaman')->withQueryString(),
            'ready' => LetterRequest::query()->with(['letterType', 'letter'])
                ->where('status', RequestStatus::Ready)->latest('updated_at')->paginate(20, ['*'], 'siap')->withQueryString(),
        ]);
    }

    /** Cetak beberapa surat sekaligus: satu berkas ZIP berisi PDF (bila LibreOffice ada) atau Word. */
    public function print(Request $request, RequestWorkflow $workflow, DocumentRenderer $renderer): BinaryFileResponse|RedirectResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']], ['ids.required' => 'Pilih minimal satu surat.'])['ids'];
        $format = DocumentRenderer::isAvailable() ? 'pdf' : 'docx';
        $items = LetterRequest::query()->with(['letterType', 'letter', 'version'])->whereIn('id', $ids)
            ->whereIn('status', [RequestStatus::Approved, RequestStatus::AwaitingSignature])->get()
            ->reject(fn (LetterRequest $r) => $r->isPurged() || ! $r->letter || $r->letter->isCancelled());

        if ($items->isEmpty()) {
            return back()->with('error', 'Tidak ada surat yang bisa dicetak dari pilihan itu.');
        }

        $zipPath = $renderer->tempPath('zip');
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $files = [];
        try {
            foreach ($items as $r) {
                $values = $renderer->values($r, $r->letter);
                $path = $format === 'pdf' ? $renderer->pdf($r->version, $values) : $renderer->docx($r->version, $values);
                $files[] = $path;
                $zip->addFile($path, Str::slug($r->letter->number.'-'.$r->subject_name).'.'.$format);
            }
            $zip->close();
        } catch (\RuntimeException $e) {
            @unlink($zipPath);

            return back()->with('error', $e->getMessage());
        } finally {
            foreach ($files as $f) {
                @unlink($f);
            }
        }

        foreach ($items as $r) {
            $workflow->markPrinted($r, $request->user());
            ActivityLogger::log('letter.downloaded', "Surat {$r->letter->number} diunduh ({$format}, cetak sekaligus)", $r);
        }

        return response()->download($zipPath, 'surat-'.now()->format('Ymd-His').'.zip')->deleteFileAfterSend();
    }

    public function sign(Request $request, RequestWorkflow $workflow): RedirectResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']], ['ids.required' => 'Pilih minimal satu surat.'])['ids'];

        $items = LetterRequest::query()->with('letter')->whereIn('id', $ids)
            ->whereIn('status', [RequestStatus::Approved, RequestStatus::AwaitingSignature])->get();
        [$printed, $notPrinted] = $items->partition(fn (LetterRequest $r) => $r->status === RequestStatus::AwaitingSignature);

        foreach ($printed as $r) {
            $workflow->markSigned($r, $request->user());
        }

        if ($printed->isEmpty()) {
            return back()->with('error', 'Surat yang dipilih belum dicetak. Cetak dulu, baru tandai sudah ditandatangani.');
        }

        $message = $printed->count().' surat ditandai sudah ditandatangani.';

        return $notPrinted->isEmpty()
            ? back()->with('success', $message)
            : back()->with('warning', $message.' '.$notPrinted->count().' surat dilewati karena belum dicetak.');
    }
}
