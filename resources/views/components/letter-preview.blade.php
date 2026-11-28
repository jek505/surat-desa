@props(['src', 'staff' => false])
<div x-data="{
        state: 'idle', url: '', msg: '',
        load() { this.state = 'loading'; this.msg = ''; this.url = @js($src) + '?t=' + Date.now(); },
        failed() {
            this.state = 'error';
            fetch(this.url).then(r => r.text()).then(t => this.msg = t.length < 400 ? t : '').catch(() => {});
        },
    }">
    <button type="button" x-show="state === 'idle'" @click="load()" class="btn-secondary w-full sm:w-auto">
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/><path fill-rule="evenodd" d="M.66 10.59a1.65 1.65 0 0 1 0-1.18C2.07 5.6 5.7 3 10 3s7.93 2.6 9.34 6.41c.15.38.15.8 0 1.18C17.93 14.4 14.3 17 10 17s-7.93-2.6-9.34-6.41ZM14 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" clip-rule="evenodd"/></svg>
        Tampilkan pratinjau
    </button>

    <div x-show="state === 'loading'" x-cloak class="flex items-center gap-3 rounded-lg bg-slate-50 p-4 text-sm text-slate-600">
        <svg class="size-5 animate-spin text-brand-600" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
        Menyiapkan pratinjau, mohon tunggu beberapa detik…
    </div>

    <div x-show="state === 'error'" x-cloak class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
        <p class="font-semibold">Pratinjau belum dapat ditampilkan.</p>
        @if ($staff)
            <p class="mt-1" x-show="msg" x-text="msg"></p>
            <p class="mt-1 text-xs">Periksa LibreOffice dengan perintah <code>php artisan suratdesa:cek-libreoffice</code>.</p>
        @else
            <p class="mt-1">Data Anda tetap tersimpan. Coba lagi nanti atau hubungi kantor desa.</p>
        @endif
        <button type="button" @click="load()" class="btn-secondary btn-sm mt-3">Coba lagi</button>
    </div>

    <template x-if="url">
        <div x-show="state === 'loading' || state === 'ready'" class="mt-3 select-none overflow-hidden rounded-lg border border-slate-200 bg-white" @contextmenu.prevent>
            <img :src="url" alt="Pratinjau surat" class="pointer-events-none w-full" draggable="false"
                x-on:load="state = 'ready'" x-on:error="failed()" :class="state === 'ready' ? '' : 'h-0'">
        </div>
    </template>
</div>
