@php
    use App\Enums\Relationship;
    $isSelf = $person->exists && $person->relationship === Relationship::Self;
    $v = $person->exists ? $person->toPersonData() : ['nationality' => 'WNI'];
@endphp
<x-layouts.app :title="$person->exists ? 'Ubah data' : 'Tambah orang'" :back="route('citizen.persons.index')" :nav="false">
    <a href="{{ route('citizen.persons.index') }}" class="link hidden items-center gap-1 text-sm sm:inline-flex"><x-icon name="arrow-left" class="size-4" /> Keluarga</a>
    <h1 class="text-2xl font-extrabold tracking-tight sm:mt-3">{{ $person->exists ? 'Ubah data '.$person->name : 'Tambah orang' }}</h1>
    <form method="POST" action="{{ $person->exists ? route('citizen.persons.update', $person) : route('citizen.persons.store') }}" class="mt-4 card space-y-4 p-4 sm:p-5">
        @csrf
        @if ($person->exists) @method('PUT') @endif
        @unless ($isSelf)
            <fieldset>
                <legend class="label">Hubungan dengan Anda <span class="text-bahaya">*</span></legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (Relationship::cases() as $rel)
                        @continue($rel === Relationship::Self)
                        <label class="pill">
                            <input type="radio" name="relationship" value="{{ $rel->value }}" class="sr-only" required data-required-message="Pilih hubungan orang ini dengan Anda." @checked(old('relationship', $person->relationship?->value) === $rel->value)>
                            {{ $rel->label() }}
                        </label>
                    @endforeach
                </div>
                @error('relationship')<p class="mt-1 text-xs text-bahaya">{{ $message }}</p>@enderror
            </fieldset>
        @else
            <p class="rounded-lg bg-page p-3 text-sm text-muted">Nama dan NIK pemilik akun hanya dapat diubah oleh petugas desa.</p>
        @endunless
        @include('partials.person-fields', ['v' => $v, 'lockIdentity' => $isSelf])
        @if (! $isSelf && ! $person->consent_at)
            <label class="flex cursor-pointer items-start gap-3 rounded-xl bg-kuning-50 p-4 text-sm leading-relaxed text-[#3d3300]">
                <input type="checkbox" name="consent" value="1" required class="mt-0.5 size-5 shrink-0 accent-brand-700" data-required-message="Centang untuk menyatakan orang ini sudah mengizinkan." @checked(old('consent'))>
                <span>Orang ini sudah mengizinkan saya menyimpan datanya untuk mengajukan surat. Data bisa saya hapus kapan saja.</span>
            </label>
            @error('consent')<p class="-mt-2 text-xs font-semibold text-bahaya-800">{{ $message }}</p>@enderror
        @endif
        <div class="grid gap-2 sm:flex sm:justify-end">
            <button class="btn-primary sm:order-2">Simpan</button>
            <a href="{{ route('citizen.persons.index') }}" class="btn-secondary sm:order-1">Batal</a>
        </div>
    </form>
</x-layouts.app>
