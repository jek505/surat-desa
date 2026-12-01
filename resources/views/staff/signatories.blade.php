{{-- Mockup "Penandatangan" --}}
@php
    use Illuminate\Support\Str;
    $ctl = 'block w-full min-h-[46px] rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 text-[15px] font-normal text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
@endphp
<x-layouts.staff title="Penandatangan" subtitle="Nama dan jabatan ini tercetak di surat. Surat yang sudah terbit tidak berubah bila data diganti.">
    <div class="flex flex-wrap items-start gap-5">
        <section class="flex min-w-0 flex-[2_1_460px] flex-col gap-3">
            @foreach ($signatories as $i => $s)
                <article class="baris rounded-2xl border-[1.5px] border-line bg-white p-[18px] {{ $s->is_active ? '' : 'opacity-75' }}" style="animation-delay: {{ $i * 50 }}ms" x-data="{ ubah: false }">
                    <div class="flex flex-wrap items-center gap-3.5" x-show="! ubah">
                        <span class="flex size-12 flex-none items-center justify-center rounded-xl bg-[#E4ECE6] text-brand-700"><x-icon name="signature" class="size-6" stroke-width="2" /></span>
                        <span class="min-w-[200px] flex-1">
                            <strong class="block text-[17px]">{{ $s->name }}</strong>
                            <span class="text-sm text-[#3B4740]">{{ $s->title }}@unless ($s->is_active) · <span class="font-bold">nonaktif</span>@endunless</span>
                            <span class="mt-1 block text-[13px] text-muted">Menandatangani: {{ $s->letterTypes->isNotEmpty() ? $s->letterTypes->map(fn ($t) => Str::after($t->name, 'Surat '))->join(', ') : 'belum ditetapkan untuk surat apa pun' }}</span>
                        </span>
                        <button type="button" @click="ubah = true" class="tekan min-h-10 rounded-[10px] border-[1.5px] border-brand-700 bg-white px-3.5 text-sm font-bold text-brand-700 hover:bg-brand-50">Ubah</button>
                    </div>
                    <form x-show="ubah" x-cloak method="POST" action="{{ route('staff.signatories.update', $s) }}" class="buka flex flex-col gap-3">
                        @csrf @method('PUT')
                        <label class="flex flex-col gap-1.5 text-sm font-semibold">Nama lengkap dan gelar<input name="name" value="{{ $s->name }}" required class="{{ $ctl }}"></label>
                        <label class="flex flex-col gap-1.5 text-sm font-semibold">Jabatan<input name="title" value="{{ $s->title }}" required class="{{ $ctl }}"></label>
                        <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="is_active" value="1" @checked($s->is_active) class="size-5 accent-brand-700">Aktif, bisa dipilih di jenis surat</label>
                        <div class="flex gap-2">
                            <button class="tekan min-h-11 rounded-[10px] bg-brand-700 px-4 text-sm font-bold text-white hover:bg-brand-800">Simpan</button>
                            <button type="button" @click="ubah = false" class="min-h-11 rounded-[10px] border-[1.5px] border-line px-4 text-sm font-bold">Batal</button>
                        </div>
                    </form>
                </article>
            @endforeach
            @if ($signatories->hasPages())
                <div class="mt-2">{{ $signatories->links() }}</div>
            @endif
        </section>
        <form method="POST" action="{{ route('staff.signatories.store') }}" class="flex min-w-0 flex-[1_1_300px] flex-col gap-3.5 rounded-2xl border-[1.5px] border-line bg-white p-[22px]">
            @csrf
            <input type="hidden" name="is_active" value="1">
            <h2 class="text-base font-extrabold">Tambah penandatangan</h2>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">Nama lengkap dan gelar<input name="name" value="{{ old('name') }}" required data-label="Nama" class="{{ $ctl }}">@error('name')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror</label>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">Jabatan<input name="title" value="{{ old('title') }}" placeholder="Contoh: Sekretaris Desa" required data-label="Jabatan" class="{{ $ctl }}">@error('title')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror</label>
            <button class="tekan min-h-[46px] self-start rounded-[10px] bg-brand-700 px-[18px] text-[15px] font-bold text-white hover:bg-brand-800">Simpan</button>
        </form>
    </div>
</x-layouts.staff>
