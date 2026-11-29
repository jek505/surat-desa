@props([
    'action',                 // URL unggah (POST)
    'name' => 'photo',        // nama kolom berkas
    'mode' => 'cover',        // cover = foto profil; contain = logo (boleh diperkecil, sisi transparan)
    'keluaran' => 'image/jpeg',
    'adaGambar' => false,     // sudah ada gambar tersimpan?
    'hapusAction' => null,    // URL hapus (DELETE)
    'objek' => 'foto',        // kata benda untuk teks tombol: foto / logo
    'pratinjau' => [],        // [[ukuran px, label], ...] contoh tampilan
    'catatanHapus' => null,   // penjelasan saat konfirmasi hapus
])
@php
    $ObjekKapital = ucfirst($objek);
    $pratinjau = $pratinjau ?: [[96, 'Ukuran besar'], [40, 'Ukuran kecil']];
@endphp
<div x-data="pemotongGambar({ mode: @js($mode), keluaran: @js($keluaran) })" {{ $attributes->merge(['class' => '']) }}>
    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" @submit="kirim()">
        @csrf
        <input type="hidden" name="crop[x]" :value="tahap !== 'awal' ? potongan.x : ''">
        <input type="hidden" name="crop[y]" :value="tahap !== 'awal' ? potongan.y : ''">
        <input type="hidden" name="crop[size]" :value="tahap !== 'awal' ? potongan.size : ''">

        {{-- ── Tahap awal: gambar sekarang + kotak pilih ─────────────────────────── --}}
        <div x-show="tahap === 'awal'" class="flex flex-col gap-4 sm:flex-row sm:items-stretch">
            <div class="flex shrink-0 flex-col items-center justify-center gap-2 sm:w-36">
                {{ $slot }}
                <span class="text-xs font-semibold text-muted">{{ $adaGambar ? $ObjekKapital.' saat ini' : 'Belum ada '.$objek }}</span>
            </div>

            <label class="group flex min-h-36 flex-1 cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed p-5 text-center transition"
                :class="seretMasuk ? 'border-brand-700 bg-brand-50' : 'border-line-strong bg-page/60 hover:border-brand-700 hover:bg-brand-50'"
                @dragover.prevent="seretMasuk = true" @dragleave.prevent="seretMasuk = false"
                @drop.prevent="seretMasuk = false; pilih($event.dataTransfer.files[0])">
                <span class="flex size-12 items-center justify-center rounded-full bg-brand-700 text-white transition group-hover:scale-105"><x-icon name="upload" class="size-6" /></span>
                <span class="font-bold text-ink">{{ $adaGambar ? 'Ganti '.$objek : 'Pilih '.$objek }}</span>
                <span class="text-sm text-muted">Ketuk untuk memilih dari galeri atau kamera<span class="hidden sm:inline">, atau seret gambar ke sini</span></span>
                <span class="text-xs text-muted">JPG, PNG, atau WebP · minimal 64 × 64 piksel</span>
                <input x-ref="input" type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pilih($event.target.files[0])">
            </label>
        </div>

        {{-- ── Tahap edit: atur letak + pratinjau ───────────────────────────────── --}}
        <div x-show="tahap !== 'awal'" x-cloak class="grid gap-5 md:grid-cols-[18rem_1fr] md:items-start">
            <div class="mx-auto w-full max-w-72">
                <div x-ref="bingkai" tabindex="0" role="application"
                    aria-label="Atur letak {{ $objek }}: seret untuk menggeser, tombol panah untuk menggeser, plus atau minus untuk memperbesar"
                    class="relative aspect-square w-full touch-none select-none overflow-hidden rounded-2xl outline-none ring-offset-2 focus-visible:ring-3 focus-visible:ring-kuning"
                    :class="[tarik ? 'cursor-grabbing' : 'cursor-grab', @js($mode) === 'contain' ? 'papan-catur' : 'bg-ink']"
                    @pointerdown="mulaiTarik($event)" @pointermove="geser($event)" @pointerup="selesaiTarik()" @pointercancel="selesaiTarik()"
                    @wheel.prevent="roda($event)" @keydown="tombol($event)">
                    <img :src="src" alt="" draggable="false" class="pointer-events-none absolute left-0 top-0 max-w-none origin-top-left" :style="gaya()">
                    {{-- Area di luar lingkaran digelapkan: bagian itu tidak terlihat saat ditampilkan --}}
                    <div class="pointer-events-none absolute inset-0 rounded-full shadow-[0_0_0_999px_rgba(22,32,27,0.55)] ring-2 ring-white/90"></div>
                </div>
                <p class="mt-2 flex items-center justify-center gap-1.5 text-xs text-muted"><x-icon name="arrow-right" class="size-3.5 rotate-[-45deg]" /> Seret gambar untuk mengatur letaknya</p>

                <div class="mt-3 flex items-center gap-2">
                    <button type="button" class="flex size-10 shrink-0 items-center justify-center rounded-lg border-[1.5px] border-line bg-white text-lg font-bold hover:border-brand-700" @click="setZoom(zoom - 0.25)" aria-label="Perkecil">−</button>
                    <input type="range" min="1" max="4" step="0.01" :value="zoom" @input="setZoom($event.target.value)" class="h-2 flex-1 cursor-pointer accent-brand-700" aria-label="Perbesar atau perkecil">
                    <button type="button" class="flex size-10 shrink-0 items-center justify-center rounded-lg border-[1.5px] border-line bg-white text-lg font-bold hover:border-brand-700" @click="setZoom(zoom + 0.25)" aria-label="Perbesar">+</button>
                </div>
                <button type="button" class="link mt-2 w-full text-center text-xs" @click="aturUlang()">Atur ulang ke tengah</button>
            </div>

            <div class="space-y-5">
                <div>
                    <p class="label">Pratinjau</p>
                    <div class="flex items-end gap-5 rounded-2xl bg-page p-4">
                        @foreach ($pratinjau as [$ukuran, $label])
                            <div class="flex flex-col items-center gap-1.5">
                                <span class="relative block overflow-hidden rounded-full bg-white ring-2 ring-white {{ $mode === 'contain' ? 'papan-catur' : '' }}" style="width: {{ $ukuran }}px; height: {{ $ukuran }}px">
                                    <img :src="src" alt="" class="absolute left-0 top-0 max-w-none origin-top-left" :style="gaya({{ $ukuran }})">
                                </span>
                                <span class="text-[11px] text-muted">{{ $label }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button class="btn-primary" :disabled="tahap === 'kirim'">
                        <x-icon name="check" class="size-4" x-show="tahap !== 'kirim'" />
                        <svg x-show="tahap === 'kirim'" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25" /><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round" /></svg>
                        <span x-text="tahap === 'kirim' ? 'Menyimpan…' : 'Simpan {{ $objek }}'">Simpan {{ $objek }}</span>
                    </button>
                    <button type="button" class="btn-ghost" @click="batal()" :disabled="tahap === 'kirim'"><x-icon name="x" class="size-4" /> Batal</button>
                </div>
                <button type="button" class="link text-sm" @click="$refs.input.click()" x-show="tahap === 'edit'">Pilih gambar lain</button>
                <p class="text-xs text-muted">Gambar disimpan ulang otomatis; data lokasi dan informasi kamera di dalam berkas ikut dibuang.</p>
            </div>
        </div>

        <p x-show="galat" x-text="galat" x-cloak class="mt-3 flex items-center gap-2 rounded-xl bg-bahaya-50 px-3.5 py-2.5 text-sm font-semibold text-bahaya-800" role="alert"></p>
        @error($name)<p class="mt-3 rounded-xl bg-bahaya-50 px-3.5 py-2.5 text-sm font-semibold text-bahaya-800" role="alert">{{ $message }}</p>@enderror
    </form>

    {{-- ── Hapus dengan konfirmasi yang jelas ──────────────────────────────────── --}}
    @if ($adaGambar && $hapusAction)
        <div x-show="tahap === 'awal'" class="mt-4 border-t border-line pt-4">
            <button type="button" x-show="! konfirmasiHapus" @click="konfirmasiHapus = true"
                class="inline-flex min-h-11 items-center gap-2 rounded-xl border-[1.5px] border-bahaya/40 px-4 text-sm font-bold text-bahaya hover:border-bahaya hover:bg-bahaya-50">
                <x-icon name="trash" class="size-4" /> Hapus {{ $objek }}
            </button>
            <div x-show="konfirmasiHapus" x-cloak x-transition.opacity class="rounded-xl border-l-4 border-bahaya bg-bahaya-50 p-4">
                <p class="font-bold text-bahaya-800">Hapus {{ $objek }} ini?</p>
                @if ($catatanHapus)<p class="mt-1 text-sm text-muted">{{ $catatanHapus }}</p>@endif
                <form method="POST" action="{{ $hapusAction }}" class="mt-3 flex flex-wrap gap-2">
                    @csrf @method('DELETE')
                    <button class="btn-danger btn-sm"><x-icon name="trash" class="size-4" /> Ya, hapus {{ $objek }}</button>
                    <button type="button" class="btn-ghost btn-sm" @click="konfirmasiHapus = false">Batal</button>
                </form>
            </div>
        </div>
    @endif
</div>
