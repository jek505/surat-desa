{{-- Koreksi data pengajuan oleh petugas (gaya mengikuti formulir "datang langsung") --}}
@php use Illuminate\Support\Str; @endphp
<x-layouts.staff :title="'Koreksi data '.$r->code" :kepala="false">
    <a href="{{ route('staff.requests.show', $r) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold no-underline hover:text-ink"><x-icon name="arrow-left" class="size-4" stroke-width="2.2" />{{ $r->code }}</a>
    <h1 class="mt-2.5 text-[28px] leading-tight font-extrabold tracking-[-0.02em]">Koreksi data · {{ Str::after($type->name, 'Surat ') }}</h1>
    @if ($r->letter)
        <p class="mt-3 max-w-3xl rounded-xl bg-kuning-50 px-4 py-3 text-sm text-[#3D3300]">Surat sudah bernomor <strong class="font-mono">{{ $r->letter->number }}</strong>. Koreksi tetap memakai nomor yang sama dan dicatat di log. Cetak ulang surat setelah koreksi.</p>
    @endif
    <form method="POST" enctype="multipart/form-data" action="{{ route('staff.requests.update', $r) }}" class="mt-5 flex max-w-4xl flex-col gap-5 rounded-2xl border-[1.5px] border-line bg-white p-[22px]">
        @csrf @method('PUT')
        <div>
            <h2 class="mb-3 text-base font-extrabold">Data diri</h2>
            @include('partials.data-diri-warga', ['v' => $prefill, 'grid' => true])
        </div>
        <div class="border-t border-[#E4E9E5] pt-5">
            <h2 class="mb-3 text-base font-extrabold">Keterangan surat</h2>
            @include('partials.kolom-surat-petugas', ['type' => $type, 'v' => $prefill, 'letterRequest' => $r])
        </div>
        <div class="flex flex-wrap justify-end gap-2.5">
            <a href="{{ route('staff.requests.show', $r) }}" class="tekan inline-flex min-h-[46px] items-center rounded-[10px] border-[1.5px] border-line px-[18px] text-sm font-bold text-ink no-underline">Batal</a>
            <button class="tekan min-h-[46px] rounded-[10px] bg-brand-700 px-[18px] text-sm font-bold text-white hover:bg-brand-800">Simpan koreksi</button>
        </div>
    </form>
</x-layouts.staff>
