{{-- Mockup "Tambah keluarga" (juga untuk mengubah data) --}}
@php
    use App\Enums\Relationship;
    $isSelf = $person->exists && $person->relationship === Relationship::Self;
    $v = $person->exists ? $person->toPersonData() : ['nationality' => 'WNI'];
    $judul = $isSelf ? 'Data diri saya' : ($person->exists ? 'Ubah data' : 'Tambah orang');
@endphp
<x-layouts.warga :title="$judul">
    <x-slot:kepala>
        <x-warga.kepala :back="route('citizen.persons.index')" back-label="Keluarga" :title="$judul" />
    </x-slot:kepala>

    <form method="POST" id="form-orang" action="{{ $person->exists ? route('citizen.persons.update', $person) : route('citizen.persons.store') }}" class="flex flex-col gap-4">
        @csrf
        @if ($person->exists) @method('PUT') @endif

        @unless ($isSelf)
            <fieldset>
                <legend class="text-[15px] font-semibold">Hubungan dengan Anda</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach (Relationship::cases() as $rel)
                        @continue($rel === Relationship::Self)
                        <label class="cursor-pointer">
                            <input type="radio" name="relationship" value="{{ $rel->value }}" class="peer sr-only" required data-label="Hubungan dengan Anda" data-required-message="Pilih hubungan orang ini dengan Anda." @checked(old('relationship', $person->relationship?->value) === $rel->value)>
                            <span class="tekan flex min-h-11 items-center rounded-full border-[1.5px] border-line-strong bg-white px-4 text-sm font-semibold peer-checked:border-brand-700 peer-checked:bg-brand-700 peer-checked:text-white peer-focus-visible:outline-3 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-kuning">{{ $rel->label() }}</span>
                        </label>
                    @endforeach
                </div>
                @error('relationship')<span class="mt-1 block text-[13px] font-semibold text-bahaya-800">{{ $message }}</span>@enderror
            </fieldset>
        @endunless

        @include('partials.data-diri-warga', ['v' => $v, 'lockIdentity' => $isSelf])

        @if (! $isSelf && ! $person->consent_at)
            <label class="flex cursor-pointer items-start gap-3 rounded-xl bg-kuning-50 p-3.5 text-sm leading-normal">
                <input type="checkbox" name="consent" value="1" required class="size-[22px] flex-none accent-brand-700" data-required-message="Centang untuk menyatakan orang ini sudah mengizinkan." @checked(old('consent'))>
                <span>Orang ini sudah mengizinkan saya menyimpan datanya untuk mengajukan surat.</span>
            </label>
            @error('consent')<span class="-mt-2 text-[13px] font-semibold text-bahaya-800">{{ $message }}</span>@enderror
        @endif
    </form>

    @if ($person->exists && ! $isSelf)
        <form method="POST" action="{{ route('citizen.persons.destroy', $person) }}" x-data="{ yakin: false }" class="mt-2">
            @csrf @method('DELETE')
            <button type="button" x-show="! yakin" @click="yakin = true" class="min-h-11 text-sm font-bold text-bahaya-800 underline underline-offset-4">Hapus data {{ $person->name }}</button>
            <div x-show="yakin" x-cloak class="buka rounded-xl border-[1.5px] border-bahaya bg-bahaya-50 p-3.5">
                <p class="text-sm font-bold text-bahaya-800">Hapus data {{ $person->name }} dari Keluarga?</p>
                <p class="mt-0.5 text-[13px] text-bahaya-800">Pengajuan yang sudah dikirim tidak ikut terhapus.</p>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button type="button" @click="yakin = false" class="min-h-11 rounded-[10px] border-[1.5px] border-line bg-white text-sm font-bold">Tidak jadi</button>
                    <button class="min-h-11 rounded-[10px] bg-bahaya text-sm font-bold text-white hover:bg-bahaya-800">Ya, hapus</button>
                </div>
            </div>
        </form>
    @endif

    <x-slot:aksi>
        <button form="form-orang" class="tekan min-h-[54px] w-full rounded-[14px] bg-brand-700 text-base font-bold text-white hover:bg-brand-800">Simpan</button>
    </x-slot:aksi>
</x-layouts.warga>
