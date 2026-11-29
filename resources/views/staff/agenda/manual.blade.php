{{-- Mockup "Catat surat manual" --}}
@php
    use Illuminate\Support\Str;
    $ctl = 'min-h-[46px] rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 text-[15px] font-normal text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
    $first = old('letter_type_id', $types->first()?->id);
@endphp
<x-layouts.staff title="Catat surat manual" :kepala="false">
    <a href="{{ route('staff.agenda.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold no-underline hover:text-ink"><x-icon name="arrow-left" class="size-4" stroke-width="2.2" />Buku agenda</a>
    <h1 class="mt-2.5 text-[28px] leading-tight font-extrabold tracking-[-0.02em]">Catat surat manual</h1>
    <p class="mt-1 max-w-[620px] text-[15px] text-muted">Untuk surat yang diketik di luar sistem, misalnya saat listrik atau internet padam. Nomor yang sudah ada akan ditolak.</p>

    <div class="mt-5 flex flex-wrap items-start gap-5" x-data="{
            p: @js($pattern), last: @js($last),
            jenis: @js((string) $first), tanggal: @js(old('issued_on', today()->toDateString())), urut: @js(old('sequence', '')), manual: @js(old('number', '')),
            romawi: ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'],
            nomor() {
                if (this.manual) return this.manual;
                const d = new Date(this.tanggal + 'T00:00:00');
                if (! this.urut || isNaN(d)) return '…';
                const m = d.getMonth();
                return Object.entries({
                    '{kode}': this.p.kode[this.jenis] ?? '', '{urut}': String(this.urut).padStart(this.p.padding, '0'),
                    '{kode_desa}': this.p.kode_desa, '{bulan_romawi}': this.romawi[m], '{bulan}': String(m + 1).padStart(2, '0'), '{tahun}': String(d.getFullYear()),
                }).reduce((s, [k, v]) => s.split(k).join(v), this.p.pola);
            },
        }">
        <form method="POST" action="{{ route('staff.agenda.manual.store') }}" class="grid min-w-0 flex-[2_1_460px] grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-4 rounded-2xl border-[1.5px] border-line bg-white p-[22px]">
            @csrf
            <label class="flex flex-col gap-1.5 text-sm font-semibold">Jenis surat
                <select name="letter_type_id" x-model="jenis" required class="{{ $ctl }}">
                    @foreach ($types as $t)<option value="{{ $t->id }}" @selected($first == $t->id)>{{ Str::after($t->name, 'Surat ') }}</option>@endforeach
                </select>
                @error('letter_type_id')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
            </label>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">Tanggal surat
                <input type="date" name="issued_on" x-model="tanggal" max="{{ today()->toDateString() }}" required data-label="Tanggal surat" class="{{ $ctl }}">
                @error('issued_on')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
            </label>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">Nomor urut
                <input type="number" name="sequence" min="1" x-model="urut" required data-label="Nomor urut" class="{{ $ctl }} font-mono text-[17px] font-bold">
                @error('sequence')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
            </label>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">Atas nama
                <input name="subject_name" value="{{ old('subject_name') }}" required data-label="Atas nama" class="{{ $ctl }}">
                @error('subject_name')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
            </label>
            <div class="col-span-full rounded-xl bg-page px-4 py-3.5">
                <span class="block text-[13px] text-muted">Nomor surat yang akan tercatat</span>
                <span class="font-mono text-[22px] font-bold break-all" x-text="nomor()">…</span>
                @error('number')<span class="mt-1 block text-sm font-semibold text-bahaya-800">{{ $message }}</span>@enderror
                <details class="mt-2 text-[13px]" @if (old('number')) open @endif>
                    <summary class="cursor-pointer font-semibold text-brand-700">Nomor di kertas berbeda dari pola?</summary>
                    <input name="number" x-model="manual" placeholder="Ketik nomor lengkap persis seperti di kertas" class="{{ $ctl }} mt-2 w-full font-mono">
                </details>
            </div>
            <label class="col-span-full flex flex-col gap-1.5 text-sm font-semibold">Alasan dicatat manual
                <textarea name="reason" rows="2" maxlength="255" placeholder="Misalnya listrik padam pukul 09.00–12.00" class="{{ $ctl }} resize-y py-2.5">{{ old('reason') }}</textarea>
            </label>
            <div class="col-span-full flex justify-end">
                <button class="tekan min-h-12 rounded-[10px] bg-brand-700 px-5 text-[15px] font-bold text-white hover:bg-brand-800">Catat di buku agenda</button>
            </div>
        </form>

        <aside class="min-w-0 flex-[1_1_260px] rounded-2xl border-[1.5px] border-line bg-white p-5 text-sm leading-[1.6] text-[#3B4740]">
            <h2 class="text-[15px] font-extrabold text-ink">Penomoran tahun {{ $year }}</h2>
            <p class="mt-2.5">Nomor urut terakhir: <strong class="font-mono text-lg text-ink" x-text="String(last[jenis] ?? 0).padStart(p.padding, '0')"></strong></p>
            <p class="mt-2">Nomor manual yang lebih kecil dari angka ini tidak mengubah penghitung. Nomor yang lebih besar akan menaikkan penghitung.</p>
        </aside>
    </div>
</x-layouts.staff>
