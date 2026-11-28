@php
    use App\Enums\Relationship;
    $isSelf = $person->exists && $person->relationship === Relationship::Self;
    $v = $person->exists ? $person->toPersonData() : ['nationality' => 'WNI'];
@endphp
<x-layouts.app :title="$person->exists ? 'Ubah data' : 'Tambah orang'">
    <a href="{{ route('citizen.persons.index') }}" class="link text-sm">← Kembali</a>
    <h1 class="mt-2 text-2xl font-bold">{{ $person->exists ? 'Ubah data '.$person->name : 'Tambah anggota keluarga' }}</h1>
    <form method="POST" action="{{ $person->exists ? route('citizen.persons.update', $person) : route('citizen.persons.store') }}" class="mt-6 card space-y-4 p-5">
        @csrf
        @if ($person->exists) @method('PUT') @endif
        @unless ($isSelf)
            <x-field label="Hubungan dengan Anda" name="relationship" required>
                <select id="relationship" name="relationship" class="input" required>
                    @foreach (Relationship::cases() as $rel)
                        @continue($rel === Relationship::Self)
                        <option value="{{ $rel->value }}" @selected(old('relationship', $person->relationship?->value) === $rel->value)>{{ $rel->label() }}</option>
                    @endforeach
                </select>
            </x-field>
        @else
            <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600">Nama dan NIK pemilik akun hanya dapat diubah oleh petugas desa.</p>
        @endunless
        @include('partials.person-fields', ['v' => $v, 'lockIdentity' => $isSelf])
        <div class="flex justify-end gap-3">
            <a href="{{ route('citizen.persons.index') }}" class="btn-secondary">Batal</a>
            <button class="btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.app>
