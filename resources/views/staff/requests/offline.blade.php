{{-- Mockup "Pengajuan warga datang langsung" --}}
@php
    use Illuminate\Support\Str;
    $input = 'block w-full rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 py-[11px] text-[15px] font-normal text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
@endphp
<x-layouts.staff title="Warga datang langsung" :kepala="false">
    <a href="{{ route('staff.requests.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold no-underline hover:text-ink"><x-icon name="arrow-left" class="size-4" stroke-width="2.2" />Pengajuan</a>
    <h1 class="mt-2.5 text-[28px] leading-tight font-extrabold tracking-[-0.02em]">Warga datang langsung</h1>
    <p class="mt-1 max-w-[640px] text-[15px] text-muted">Untuk warga tanpa HP atau akun. Pengajuan masuk ke alur yang sama dan bisa langsung Anda setujui.</p>

    <div class="mt-5 flex flex-wrap items-start gap-5">
        <nav aria-label="Jenis surat" class="flex max-w-[320px] min-w-0 flex-[1_1_260px] flex-col gap-1.5">
            <span class="pb-2 text-[13px] font-bold tracking-[0.06em] text-muted uppercase">Jenis surat</span>
            @foreach ($types as $t)
                @php $on = $t->is($type); @endphp
                <a href="{{ route('staff.requests.offline.create', $t) }}" @if ($on) aria-current="page" @endif @class([
                    'pilihan flex min-h-12 items-center gap-2.5 rounded-xl border-[1.5px] px-3.5 text-[15px] text-ink no-underline hover:text-ink',
                    'border-brand-700 bg-brand-50 font-bold' => $on,
                    'border-line bg-white font-medium hover:border-line-strong' => ! $on,
                ])>
                    <span @class(['flex size-[18px] flex-none items-center justify-center rounded-full border-2', 'border-brand-700' => $on, 'border-line-strong' => ! $on])>
                        @if ($on)<span class="size-2 rounded-full bg-brand-700"></span>@endif
                    </span>
                    {{ Str::after($t->name, 'Surat ') }}
                </a>
            @endforeach
        </nav>

        <form method="POST" enctype="multipart/form-data" action="{{ route('staff.requests.offline.store', $type) }}" class="flex min-w-0 flex-[999_1_420px] flex-col gap-5 rounded-2xl border-[1.5px] border-line bg-white p-[22px]">
            @csrf
            <div>
                <h2 class="mb-3 text-base font-extrabold">Data diri</h2>
                @include('partials.data-diri-warga', ['v' => ['nationality' => 'WNI'], 'grid' => true])
            </div>
            <div class="border-t border-[#E4E9E5] pt-5">
                <h2 class="mb-3 text-base font-extrabold">{{ $type->name }}</h2>
                @include('partials.kolom-surat-petugas', ['type' => $type, 'v' => []])
            </div>
            <label class="flex flex-col gap-1.5 border-t border-[#E4E9E5] pt-5 text-sm font-semibold">
                <span>Nomor WhatsApp <span class="rounded-full bg-[#E8ECE9] px-2 py-0.5 text-xs font-bold text-[#3B4740]">boleh kosong</span></span>
                <input name="contact_phone" type="tel" inputmode="tel" value="{{ old('contact_phone') }}" placeholder="Untuk kabar surat siap" class="{{ $input }} max-w-[320px] font-mono">
                @error('contact_phone')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
            </label>
            <label class="flex items-start gap-2.5 rounded-[10px] bg-kuning-50 px-3.5 py-3 text-sm leading-normal">
                <input type="checkbox" required class="size-5 flex-none accent-brand-700" data-required-message="Cocokkan dulu nama dan NIK dengan KTP asli.">
                Saya sudah mencocokkan nama dan NIK dengan KTP asli yang dibawa warga.
            </label>
            <div class="flex flex-wrap justify-end gap-2.5">
                <button class="tekan min-h-[46px] rounded-[10px] border-[1.5px] border-brand-700 bg-white px-[18px] text-sm font-bold text-brand-700 hover:bg-brand-50">Simpan sebagai diajukan</button>
                <button name="approve" value="1" class="tekan min-h-[46px] rounded-[10px] bg-brand-700 px-[18px] text-sm font-bold text-white hover:bg-brand-800">Simpan dan setujui</button>
            </div>
        </form>
    </div>
</x-layouts.staff>
