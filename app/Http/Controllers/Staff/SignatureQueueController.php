<?php

namespace App\Http\Controllers\Staff;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\LetterRequest;
use App\Services\RequestWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SignatureQueueController extends Controller
{
    public function index(): View
    {
        return view('staff.signature-queue', [
            'requests' => LetterRequest::query()->with(['letterType', 'letter'])
                ->whereIn('status', [RequestStatus::Approved, RequestStatus::AwaitingSignature])
                ->orderBy('approved_at')->get(),
            'ready' => LetterRequest::query()->with(['letterType', 'letter'])
                ->where('status', RequestStatus::Ready)->latest('updated_at')->get(),
        ]);
    }

    public function sign(Request $request, RequestWorkflow $workflow): RedirectResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']], ['ids.required' => 'Pilih minimal satu surat.'])['ids'];

        $count = 0;
        LetterRequest::query()->whereIn('id', $ids)
            ->whereIn('status', [RequestStatus::Approved, RequestStatus::AwaitingSignature])
            ->each(function (LetterRequest $r) use ($workflow, $request, &$count) {
                $workflow->markSigned($r, $request->user());
                $count++;
            });

        return back()->with('success', "{$count} surat ditandai sudah ditandatangani.");
    }
}
