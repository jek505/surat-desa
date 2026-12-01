{{-- Mockup "Keluarga tersimpan" --}}
@php
    use App\Enums\Relationship;
    $warna = ['bg-[#FFE9A8]', 'bg-[#E3DCF3]', 'bg-brand-200'];
    $inisial = fn ($nama) => collect(preg_split('/\s+/', trim($nama)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
@endphp
<x-layouts.warga title="Keluarga" nav="keluarga" :merek="false">
    <x-slot:kepala>
        <header class="border-b-[1.5px] border-line bg-white">
            <div class="mx-auto max-w-[560px] px-[18px] pt-[18px] pb-3.5">
                <h1 class="text-2xl font-extrabold tracking-[-0.02em]">Keluarga</h1>
                <p class="mt-1 text-sm leading-normal text-muted">Simpan data orang yang sering Anda ajukan suratnya, supaya tidak mengetik ulang.</p>
            </div>
        </header>
    </x-slot:kepala>

    <div class="-mt-1 flex flex-col gap-2.5">
        @foreach ($persons as $i => $p)
            @php $self = $p->relationship === Relationship::Self; @endphp
            <article class="baris rounded-2xl border-[1.5px] border-line bg-white p-3.5" style="animation-delay: {{ $i * 60 }}ms">
                <div class="flex items-center gap-3">
                    @if ($self && auth()->user()->hasPhoto())
                        <x-avatar :user="auth()->user()" size="size-[46px]" text="text-[15px]" class="ring-0!" />
                    @else
                        <span class="flex size-[46px] flex-none items-center justify-center rounded-full text-[15px] font-extrabold text-brand-700 {{ $self ? 'bg-brand-700 text-white!' : $warna[$i % 3] }}" aria-hidden="true">{{ $inisial($p->name) }}</span>
                    @endif
                    <span class="min-w-0 flex-1">
                        <strong class="block truncate text-base">{{ $p->name }}</strong>
                        <span class="mt-[3px] flex items-center gap-2">
                            <span class="rounded-full bg-[#E4ECE6] px-2 py-0.5 text-xs font-bold text-brand-700">{{ $self ? 'Saya' : $p->relationship->label() }}</span>
                            <span class="font-mono text-[13px] text-[#3B4740]">{{ $p->maskedNik() }}</span>
                        </span>
                    </span>
                    <a href="{{ route('citizen.persons.edit', $p) }}" aria-label="Ubah data {{ $p->name }}" class="tekan flex size-11 flex-none items-center justify-center rounded-[10px] text-brand-700 hover:bg-page"><x-icon name="edit" class="size-5" stroke-width="2" /></a>
                </div>
                @unless ($p->isComplete())
                    <a href="{{ route('citizen.persons.edit', $p) }}" class="mt-3 flex items-center gap-2 rounded-[10px] bg-kuning-50 px-3 py-2 text-[13px] font-semibold text-kuning-900 no-underline hover:text-ink"><x-icon name="alert" class="size-4" stroke-width="2" />Data belum lengkap. Lengkapi agar formulir terisi otomatis.</a>
                @endunless
            </article>
        @endforeach

        @if ($persons->hasPages())
            <div class="py-1">{{ $persons->links() }}</div>
        @endif

        <a href="{{ route('citizen.persons.create') }}" class="tekan flex min-h-[54px] items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-line-strong text-[15px] font-bold text-brand-700 no-underline hover:border-brand-700 hover:bg-white">
            <x-icon name="plus" class="size-5" stroke-width="2.2" />Tambah orang
        </a>
        <p class="mt-1.5 text-[13px] leading-normal text-muted">Pastikan orang yang Anda simpan sudah mengizinkan datanya dipakai untuk pengajuan surat.</p>
    </div>
</x-layouts.warga>
