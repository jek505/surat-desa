<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Signatory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SignatoryController extends Controller
{
    public function index(): View
    {
        return view('staff.signatories', ['signatories' => Signatory::query()->with('letterTypes:id,name,signatory_id')->orderByDesc('is_active')->orderBy('title')->paginate(20)->withQueryString()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Signatory::query()->create($this->validated($request));

        return back()->with('success', 'Penandatangan ditambahkan.');
    }

    public function update(Request $request, Signatory $signatory): RedirectResponse
    {
        $signatory->update($this->validated($request));

        return back()->with('success', 'Penandatangan diperbarui. Surat yang sudah bernomor tetap memakai nama lama.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:150'],
            'is_active' => ['boolean'],
        ], [], ['name' => 'nama', 'title' => 'jabatan']) + ['is_active' => false];
    }
}
