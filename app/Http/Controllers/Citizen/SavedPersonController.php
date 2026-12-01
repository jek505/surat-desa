<?php

namespace App\Http\Controllers\Citizen;

use App\Enums\Relationship;
use App\Http\Controllers\Controller;
use App\Models\SavedPerson;
use App\Support\LetterForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SavedPersonController extends Controller
{
    public function index(Request $request): View
    {
        return view('citizen.persons.index', [
            'persons' => $request->user()->savedPersons()->orderByRaw("relationship = 'self' desc")->orderBy('name')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('citizen.persons.form', ['person' => new SavedPerson(['nationality' => 'WNI'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $request->user()->savedPersons()->make($data)->forceFill(['consent_at' => now()])->save();

        return redirect()->route('citizen.persons.index')->with('success', 'Data tersimpan.');
    }

    public function edit(Request $request, SavedPerson $person): View
    {
        $this->authorizeOwner($request, $person);

        return view('citizen.persons.form', ['person' => $person]);
    }

    public function update(Request $request, SavedPerson $person): RedirectResponse
    {
        $this->authorizeOwner($request, $person);
        $person->fill($this->validated($request, $person));
        if ($person->relationship !== Relationship::Self && ! $person->consent_at) {
            $person->consent_at = now();
        }
        $person->save();

        return redirect()->route('citizen.persons.index')->with('success', 'Data diperbarui.');
    }

    public function destroy(Request $request, SavedPerson $person): RedirectResponse
    {
        $this->authorizeOwner($request, $person);
        abort_if($person->relationship === Relationship::Self, 403, 'Data diri pemilik akun tidak dapat dihapus.');
        $person->delete();

        return redirect()->route('citizen.persons.index')->with('success', 'Data dihapus.');
    }

    private function validated(Request $request, ?SavedPerson $person): array
    {
        $isSelf = $person?->relationship === Relationship::Self;
        $rules = LetterForm::personRules();

        if ($isSelf) {
            // Nama dan NIK pemilik akun hanya dapat diubah petugas.
            unset($rules['name'], $rules['nik']);
        } else {
            $rules['relationship'] = ['required', Rule::enum(Relationship::class)->except([Relationship::Self])];
            // UU PDP: data orang lain hanya disimpan dengan izin orang tersebut.
            if (! $person?->consent_at) {
                $rules['consent'] = ['accepted'];
            }
        }

        $data = $request->validate($rules, [], [
            'name' => 'nama', 'birth_place' => 'tempat lahir', 'birth_date' => 'tanggal lahir', 'gender' => 'jenis kelamin',
            'religion' => 'agama', 'occupation' => 'pekerjaan', 'marital_status' => 'status perkawinan',
            'nationality' => 'kewarganegaraan', 'address' => 'alamat', 'relationship' => 'hubungan',
        ]);
        unset($data['consent']);

        return $data;
    }

    private function authorizeOwner(Request $request, SavedPerson $person): void
    {
        abort_unless($person->user_id === $request->user()->id, 404);
    }
}
