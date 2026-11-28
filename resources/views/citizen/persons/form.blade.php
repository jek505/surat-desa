@php
    use App\Enums\Relationship;
    $isSelf = $person->exists && $person->relationship === Relationship::Self;
    $v = $person->exists ? $person->toPersonData() : ['nationality' => 'WNI'];
@endphp
<x-layouts.app :title="$person->exists ? 'Ubah data' : 'Tambah orang'" :back="route('citizen.persons.index')" :nav="false">
    <a href="{{ route('citizen.persons.index') }}" class="link hidden text-sm sm:inline">← Kembali</a>
    <h1 class="text-xl font-bold sm:mt-2">{{ $person->exists ? 'Ubah data '.$person->name : 'Tambah anggota keluarga' }}</h1>
    <form method="POST" action="{{ $person->exists ? route('citizen.persons.update', $person) : route('citizen.persons.store') }}" class="mt-4 card space-y-4 p-4 sm:p-5">
        @csrf
        @if ($person->exists) @method('PUT') @endif
        @unless ($isSelf)
            <fieldset>
                <legend class="label">Hubungan dengan Anda <span class="text-red-600">*</span></legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (Relationship::cases() as $rel)
                        @continue($rel === Relationship::Self)
                        <label class="pill">
                            <input type="radio" name="relationship" value="{{ $rel->value }}" class="sr-only" required data-required-message="Pilih hubungan orang ini dengan Anda." @checked(old('relationship', $person->relationship?->value) === $rel->value)>
                            {{ $rel->label() }}
                        </label>
                    @endforeach
                </div>
                @error('relationship')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </fieldset>
        @else
            <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600">Nama dan NIK pemilik akun hanya dapat diubah oleh petugas desa.</p>
        @endunless
        @include('partials.person-fields', ['v' => $v, 'lockIdentity' => $isSelf])
        <div class="grid gap-2 sm:flex sm:justify-end">
            <button class="btn-primary sm:order-2">Simpan</button>
            <a href="{{ route('citizen.persons.index') }}" class="btn-secondary sm:order-1">Batal</a>
        </div>
    </form>
</x-layouts.app>
