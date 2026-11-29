{{-- Mockup "Pengumuman" --}}
@php
    $ctl = 'block w-full rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 text-[15px] font-normal text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
@endphp
<x-layouts.staff title="Pengumuman" subtitle="Tampil di beranda warga dan landing page selama aktif.">
    <div class="flex flex-wrap items-start gap-5">
        <form method="POST" action="{{ route('staff.announcements.store') }}" class="flex min-w-0 flex-[1_1_360px] flex-col gap-3.5 rounded-2xl border-[1.5px] border-line bg-white p-[22px]">
            @csrf
            <input type="hidden" name="is_active" value="1">
            <h2 class="text-base font-extrabold">Pengumuman baru</h2>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">Judul
                <input name="title" value="{{ old('title') }}" maxlength="150" required data-label="Judul" placeholder="Misalnya Kepala Desa dinas luar" class="{{ $ctl }} min-h-[46px]">
                @error('title')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
            </label>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">Isi
                <textarea name="body" rows="4" maxlength="2000" required data-label="Isi" class="{{ $ctl }} resize-y py-2.5">{{ old('body') }}</textarea>
                @error('body')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
            </label>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">Tampil sampai <span class="text-xs font-normal text-muted">Kosongkan bila tanpa batas waktu.</span>
                <input type="date" name="ends_on" value="{{ old('ends_on') }}" class="{{ $ctl }} min-h-[46px] max-w-[220px]">
            </label>
            <button class="tekan min-h-[46px] self-start rounded-[10px] bg-brand-700 px-[18px] text-[15px] font-bold text-white hover:bg-brand-800">Terbitkan</button>
        </form>

        <section class="flex min-w-0 flex-[1_1_420px] flex-col gap-3">
            @forelse ($announcements as $i => $a)
                @php
                    $lewat = $a->ends_on && $a->ends_on->lt(today());
                    $tampil = $a->is_active && ! $lewat;
                    $waktu = $lewat ? 'Berakhir '.$a->ends_on->translatedFormat('j M Y') : ($a->ends_on ? 'Tampil sampai '.$a->ends_on->translatedFormat('j M Y') : 'Tanpa batas waktu');
                @endphp
                <article class="baris rounded-2xl border-[1.5px] border-line bg-white p-[18px] transition-opacity {{ $tampil ? '' : 'opacity-75' }}" style="animation-delay: {{ $i * 50 }}ms" x-data="{ ubah: false, hapus: false }">
                    <div class="flex items-start gap-3.5">
                        <x-icon name="megaphone" class="mt-0.5 size-[22px] flex-none {{ $tampil ? 'text-kuning-700' : 'text-muted' }}" stroke-width="2" />
                        <div class="min-w-0 flex-1">
                            <strong class="text-base">{{ $a->title }}</strong>
                            <p class="mt-1 text-sm leading-[1.55] whitespace-pre-line text-[#3B4740]">{{ $a->body }}</p>
                            <p class="mt-1.5 text-xs text-muted">{{ $waktu }} · <button type="button" @click="ubah = ! ubah" class="font-bold text-brand-700 hover:underline">Ubah</button> · <button type="button" @click="hapus = true" class="font-bold text-bahaya-800 hover:underline">Hapus</button></p>
                        </div>
                        <form method="POST" action="{{ route('staff.announcements.toggle', $a) }}">
                            @csrf @method('PATCH')
                            <button role="switch" aria-checked="{{ $a->is_active ? 'true' : 'false' }}" aria-label="Tampilkan {{ $a->title }}" @class(['flex h-[30px] w-[52px] flex-none rounded-full p-[3px]', 'bg-brand-700' => $a->is_active, 'bg-line-strong' => ! $a->is_active])>
                                <span @class(['knop size-6 rounded-full bg-white', 'translate-x-[22px]' => $a->is_active])></span>
                            </button>
                        </form>
                    </div>
                    <form x-show="hapus" x-cloak method="POST" action="{{ route('staff.announcements.destroy', $a) }}" class="buka mt-3 flex flex-wrap items-center gap-2 rounded-[10px] bg-bahaya-50 px-3 py-2 text-sm">
                        @csrf @method('DELETE')
                        <span class="flex-1 font-semibold text-bahaya-800">Hapus pengumuman ini?</span>
                        <button type="button" @click="hapus = false" class="min-h-9 rounded-lg border-[1.5px] border-line bg-white px-3 font-bold">Tidak</button>
                        <button class="min-h-9 rounded-lg bg-bahaya px-3 font-bold text-white">Ya, hapus</button>
                    </form>
                    <form x-show="ubah" x-cloak method="POST" action="{{ route('staff.announcements.update', $a) }}" class="buka mt-3 flex flex-col gap-2.5 border-t border-[#E4E9E5] pt-3">
                        @csrf @method('PUT')
                        <input type="hidden" name="is_active" value="{{ $a->is_active ? 1 : 0 }}">
                        <input name="title" value="{{ $a->title }}" required aria-label="Judul" class="{{ $ctl }} min-h-11">
                        <textarea name="body" rows="3" required aria-label="Isi" class="{{ $ctl }} resize-y py-2.5">{{ $a->body }}</textarea>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <input type="date" name="ends_on" value="{{ $a->ends_on?->toDateString() }}" aria-label="Tampil sampai" class="{{ $ctl }} min-h-11 max-w-[200px]">
                            <button class="tekan min-h-11 rounded-[10px] bg-brand-700 px-4 text-sm font-bold text-white hover:bg-brand-800">Simpan</button>
                            <button type="button" @click="ubah = false" class="min-h-11 rounded-[10px] border-[1.5px] border-line px-4 text-sm font-bold">Batal</button>
                        </div>
                    </form>
                </article>
            @empty
                <div class="rounded-2xl border-[1.5px] border-dashed border-line-strong p-8 text-center text-sm text-muted">Belum ada pengumuman.</div>
            @endforelse
            @if ($announcements->hasPages())<div>{{ $announcements->links() }}</div>@endif
        </section>
    </div>
</x-layouts.staff>
