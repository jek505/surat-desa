{{-- Mockup "1 · Pilih jenis surat" --}}
@php
    use Illuminate\Support\Str;
    $berkas = function ($type) {
        $reqs = $type->needs_attachments ? $type->requirements : collect();
        $teks = $reqs->isEmpty()
            ? 'Tanpa berkas'
            : Str::ucfirst(Str::lower($reqs->pluck('name')->join(', '))).($reqs->contains('is_required', true) ? '' : ', boleh dilewati');

        return $teks.' · ± '.$type->estimated_days.' hari';
    };
@endphp
<x-layouts.warga title="Ajukan surat">
    <x-slot:kepala>
        <x-warga.kepala :back="route('citizen.dashboard')" back-label="Beranda" step="Langkah 1 dari 3" title="Surat apa yang Anda perlukan?" />
    </x-slot:kepala>

    <div x-data="{ pick: null }" class="contents">
        @if ($types->isEmpty())
            <div class="pt-4 text-center">
                <div class="mx-auto h-[130px] w-[150px]"><x-pati pose="bingung" /></div>
                <p class="mt-2 font-bold">Belum ada jenis surat yang tersedia.</p>
                <p class="text-sm text-muted">Silakan hubungi kantor desa.</p>
            </div>
        @else
            <fieldset class="-mt-1 flex flex-col gap-2.5">
                <legend class="sr-only">Jenis surat</legend>
                @foreach ($types as $type)
                    <label class="pilihan flex cursor-pointer items-center gap-3.5 rounded-2xl border-2 p-3.5 has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-kuning"
                        :class="pick === @js($type->code) ? 'border-brand-700 bg-brand-50' : 'border-line bg-white hover:border-line-strong'">
                        <input type="radio" name="jenis" value="{{ $type->code }}" class="sr-only" x-model="pick" data-href="{{ route('citizen.requests.create', $type) }}">
                        <span class="flex size-[46px] flex-none items-center justify-center rounded-xl transition-colors"
                            :class="pick === @js($type->code) ? 'bg-brand-700 text-white' : 'bg-[#E4ECE6] text-brand-700'">
                            <x-icon :name="'surat-'.$type->code" class="size-6" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <strong class="block text-base">{{ $type->name }}</strong>
                            <span class="mt-0.5 block text-[13px] text-muted">{{ $berkas($type) }}</span>
                        </span>
                        <span class="flex size-6 flex-none items-center justify-center rounded-full border-2 text-white transition-colors"
                            :class="pick === @js($type->code) ? 'border-brand-700 bg-brand-700' : 'border-line-strong bg-transparent'">
                            <span x-show="pick === @js($type->code)" x-cloak><x-icon name="check" class="size-[13px]" stroke-width="3.4" /></span>
                        </span>
                    </label>
                @endforeach
            </fieldset>
            @if ($types->hasPages())
                <div class="mt-3">{{ $types->links() }}</div>
            @endif
        @endif

        @if ($types->isNotEmpty())
            <template x-teleport="#aksi-pilih">
                <div>
                    <a :href="pick ? document.querySelector(`input[name=jenis][value='${pick}']`).dataset.href : null"
                        :aria-disabled="pick ? 'false' : 'true'"
                        @click="if (! pick) { $event.preventDefault(); $refs.pesan.hidden = false }"
                        class="tekan flex min-h-[54px] items-center justify-center gap-2 rounded-[14px] text-base font-bold no-underline"
                        :class="pick ? 'bg-brand-700 text-white hover:bg-brand-800 hover:text-white' : 'bg-[#E4E9E5] text-muted cursor-not-allowed'">
                        Lanjut: isi data<x-icon name="arrow-right" class="size-[18px]" stroke-width="2.2" />
                    </a>
                    <p x-ref="pesan" hidden x-show="! pick" class="mt-2 text-center text-[13px] font-semibold text-bahaya-800" role="alert">Pilih salah satu jenis surat dulu.</p>
                </div>
            </template>
        @endif
    </div>

    @if ($types->isNotEmpty())
        <x-slot:aksi><div id="aksi-pilih"></div></x-slot:aksi>
    @endif
</x-layouts.warga>
