{{-- Mockup "Ubah jenis surat": tab Detail / Template / Kolom isian tambahan / Berkas pendukung --}}
@php
    use App\Models\LetterTypeField;
    use App\Services\DocumentRenderer;
    use App\Services\PlaceholderCatalog;
    use Illuminate\Support\Str;
    $ctl = 'min-h-10 rounded-lg border-[1.5px] border-line-strong bg-white px-2.5 text-sm text-ink focus:border-brand-700 focus:outline-none';
    $tabs = ['detail' => 'Detail', 'template' => 'Template', 'kolom' => 'Kolom isian tambahan', 'berkas' => 'Berkas pendukung'];
    $awal = $errors->hasAny(['key', 'label', 'type']) ? 'kolom' : ($errors->has('template') ? 'template' : ($type->current_version_id ? 'template' : 'template'));
@endphp
<x-layouts.staff :title="$type->name" :kepala="false">
    <div x-data="{ tab: (['detail','template','kolom','berkas'].includes(location.hash.slice(1)) ? location.hash.slice(1) : @js($awal)) }"
        x-init="$watch('tab', t => history.replaceState(null, '', '#' + t))">
        <a href="{{ route('staff.letter-types.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold no-underline hover:text-ink"><x-icon name="arrow-left" class="size-4" stroke-width="2.2" />Jenis surat</a>
        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-[28px] leading-tight font-extrabold tracking-[-0.02em]">{{ Str::after($type->name, 'Surat ') }}</h1>
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('staff.letter-types.duplicate', $type) }}">
                    @csrf
                    <button class="tekan min-h-[42px] rounded-[10px] border-[1.5px] border-brand-700 bg-white px-3.5 text-sm font-bold text-brand-700 hover:bg-brand-50">Duplikat</button>
                </form>
                <form method="POST" action="{{ route('staff.letter-types.destroy', $type) }}" x-data="{ hapus: false }" class="flex items-center gap-1.5">
                    @csrf @method('DELETE')
                    <button type="button" x-show="! hapus" @click="hapus = true" class="tekan inline-flex min-h-[42px] items-center gap-1.5 rounded-[10px] border-[1.5px] border-bahaya bg-white px-3.5 text-sm font-bold text-bahaya-800 hover:bg-bahaya-50">
                        <x-icon name="trash" class="size-4" stroke-width="2" />Hapus
                    </button>
                    <button type="button" x-show="hapus" x-cloak @click="hapus = false" class="min-h-[42px] rounded-[10px] border-[1.5px] border-line bg-white px-3 text-sm font-bold">Batal</button>
                    <button x-show="hapus" x-cloak class="min-h-[42px] rounded-[10px] bg-bahaya px-3.5 text-sm font-bold text-white hover:bg-bahaya-800">Ya, hapus</button>
                </form>
            </div>
        </div>

        <div role="tablist" aria-label="Bagian" class="mt-4 flex gap-1 overflow-x-auto border-b-[1.5px] border-line">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" :aria-selected="tab === '{{ $key }}'" @click="tab = '{{ $key }}'"
                    class="-mb-[1.5px] border-b-[3px] p-3 text-sm whitespace-nowrap"
                    :class="tab === '{{ $key }}' ? 'border-brand-700 font-bold text-ink' : 'border-transparent font-medium text-muted hover:text-ink'">{{ $label }}</button>
            @endforeach
        </div>

        {{-- Detail --}}
        <form method="POST" id="form-detail" action="{{ route('staff.letter-types.update', $type) }}#detail" role="tabpanel" aria-labelledby="tab-detail"
            x-show="tab === 'detail'" x-cloak class="buka mt-[18px] flex max-w-[760px] flex-col gap-4 rounded-2xl border-[1.5px] border-line bg-white p-[22px]">
            @csrf @method('PUT')
            @include('staff.letter-types._details')
            <button class="tekan min-h-[46px] self-start rounded-[10px] bg-brand-700 px-[18px] text-[15px] font-bold text-white hover:bg-brand-800">Simpan</button>
        </form>

        {{-- Template --}}
        <div id="panel-template" role="tabpanel" aria-labelledby="tab-template" x-show="tab === 'template'" class="mt-[18px] flex flex-wrap items-start gap-[18px]">
            <div class="flex min-w-0 flex-[1_1_360px] flex-col gap-3">
                <form method="POST" action="{{ route('staff.letter-types.upload', $type) }}#template" enctype="multipart/form-data" x-data="{ seret: false }">
                    @csrf
                    <label class="zona relative flex min-h-[200px] cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed bg-white p-5 text-center"
                        :class="seret ? 'border-brand-700 bg-brand-50' : 'border-line-strong'"
                        @dragover.prevent="seret = true" @dragleave.prevent="seret = false"
                        @drop.prevent="seret = false; $refs.berkas.files = $event.dataTransfer.files; $el.closest('form').requestSubmit()">
                        <x-icon name="file-up" class="size-10 text-brand-700" stroke-width="1.8" />
                        <strong class="text-base">Seret file .docx ke sini</strong>
                        <span class="text-[13px] text-muted">atau klik untuk memilih. Tanpa makro, paling besar 2 MB.</span>
                        <input x-ref="berkas" type="file" name="template" accept=".docx" required class="absolute size-px opacity-0" @change="$el.closest('form').requestSubmit()">
                    </label>
                    @error('template')<p class="mt-2 text-sm font-semibold text-bahaya-800">{{ $message }}</p>@enderror
                </form>
                @if ($type->currentVersion)
                    <a href="{{ route('staff.letter-types.version.download', $type->currentVersion) }}" class="text-sm font-bold">Unduh template versi aktif sebagai contoh</a>
                @endif
                <details class="rounded-xl bg-white px-4 py-3 text-sm text-[#3B4740]">
                    <summary class="cursor-pointer font-bold text-ink">Cara membuat template</summary>
                    <ol class="mt-2 list-inside list-decimal space-y-1">
                        <li>Unduh template versi aktif, lalu ubah kalimatnya di Word.</li>
                        <li>Pakai kode isian seperti <code class="font-mono font-bold">@{{nama}}</code>. Lihat <a href="{{ route('staff.letter-types.codes') }}">daftar kode isian</a>.</li>
                        <li>Kode buatan sendiri (misalnya <code class="font-mono font-bold">@{{nama_usaha}}</code>) otomatis menjadi kolom isian tambahan.</li>
                        <li>Pakai teks dan tabel biasa; hindari kotak teks dan gambar melayang.</li>
                    </ol>
                </details>
                @if ($type->currentVersion)
                    <section class="rounded-2xl border-[1.5px] border-line bg-white p-4">
                        <h2 class="text-[15px] font-extrabold">Pratinjau dengan data contoh</h2>
                        @if (DocumentRenderer::isAvailable())
                            <div class="mt-2.5"><x-letter-preview :src="route('staff.letter-types.preview', $type)" :staff="true" /></div>
                        @else
                            <p class="mt-1.5 text-[13px] text-muted">Butuh LibreOffice. Unduh template untuk memeriksanya di Word.</p>
                        @endif
                    </section>
                @endif
            </div>
            <section class="min-w-0 flex-[1_1_360px] overflow-hidden rounded-2xl border-[1.5px] border-line bg-white">
                <h2 class="border-b border-[#E4E9E5] px-[18px] py-4 text-[15px] font-extrabold">Riwayat versi</h2>
                @forelse ($versions as $v)
                    @php $dipakai = $v->id === $type->current_version_id; @endphp
                    <div class="flex items-center gap-3 px-[18px] py-3 {{ $loop->first ? '' : 'border-t border-[#E4E9E5]' }}">
                        <span class="w-9 font-mono text-base font-bold">v{{ $v->version }}</span>
                        <span class="min-w-0 flex-1 text-sm">
                            <span class="block">{{ $v->created_at->translatedFormat('j M Y') }}</span>
                            <span class="block truncate text-xs text-muted">{{ $v->uploader?->name ?? 'Bawaan sistem' }} · {{ $v->original_name }}</span>
                        </span>
                        <a href="{{ route('staff.letter-types.version.download', $v) }}" aria-label="Unduh versi {{ $v->version }}" class="flex size-9 items-center justify-center rounded-lg text-brand-700 hover:bg-page"><x-icon name="download" class="size-[18px]" stroke-width="2" /></a>
                        @if ($dipakai)
                            <span class="rounded-full bg-brand-100 px-2.5 py-[3px] text-xs font-bold text-brand-700">Dipakai</span>
                        @else
                            <form method="POST" action="{{ route('staff.letter-types.version.restore', $v) }}#template" x-data="{ yakin: false }">
                                @csrf
                                <button type="button" x-show="! yakin" @click="yakin = true" class="min-h-9 rounded-lg border-[1.5px] border-line bg-white px-3 text-[13px] font-bold text-brand-700 hover:border-brand-700">Kembalikan</button>
                                <button x-show="yakin" x-cloak class="min-h-9 rounded-lg bg-brand-700 px-3 text-[13px] font-bold text-white">Ya, pakai v{{ $v->version }}</button>
                            </form>
                            <form method="POST" action="{{ route('staff.letter-types.version.destroy', $v) }}#template" x-data="{ hapus: false }" class="flex items-center gap-1">
                                @csrf @method('DELETE')
                                <button type="button" x-show="! hapus" @click="hapus = true" aria-label="Hapus versi {{ $v->version }}" class="flex size-9 items-center justify-center rounded-lg text-bahaya-800 hover:bg-bahaya-50"><x-icon name="trash" class="size-[18px]" stroke-width="2" /></button>
                                <button type="button" x-show="hapus" x-cloak @click="hapus = false" class="min-h-9 rounded-lg border-[1.5px] border-line bg-white px-2.5 text-xs font-bold">Batal</button>
                                <button x-show="hapus" x-cloak class="min-h-9 rounded-lg bg-bahaya px-2.5 text-xs font-bold text-white">Hapus</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="px-[18px] py-4 text-sm text-muted">Belum ada template. Unggah file Word di sebelah kiri.</p>
                @endforelse
                @if ($versions->hasPages())
                    <div class="border-t border-[#E4E9E5] px-[18px] py-3">{{ $versions->links() }}</div>
                @endif
            </section>
        </div>

        {{-- Kolom isian tambahan --}}
        <section id="panel-kolom" role="tabpanel" aria-labelledby="tab-kolom" x-show="tab === 'kolom'" x-cloak class="buka mt-[18px] max-w-[760px] overflow-hidden rounded-2xl border-[1.5px] border-line bg-white" x-data="{ tambah: @js($errors->hasAny(['key', 'label'])) }">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead><tr class="bg-[#F7F9F7] text-left text-xs tracking-[0.04em] text-muted uppercase"><th class="px-4 py-3">Label</th><th class="px-2 py-3">Kode isian</th><th class="px-2 py-3">Tipe</th><th class="px-2 py-3">Wajib</th><th class="px-4 py-3"><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @forelse ($type->fields as $f)
                            <tr class="border-t border-[#E4E9E5]" x-data="{ ubah: false, hapus: false }">
                                <td class="px-4 py-3 font-semibold" x-show="! ubah">{{ $f->label }}</td>
                                <td class="px-2 py-3 font-mono" x-show="! ubah">{{ PlaceholderCatalog::tag($f->key) }}</td>
                                <td class="px-2 py-3" x-show="! ubah">{{ LetterTypeField::TYPES[$f->type] ?? $f->type }}</td>
                                <td class="px-2 py-3" x-show="! ubah">{{ $f->is_required ? 'Ya' : 'Tidak' }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap" x-show="! ubah && ! hapus">
                                    <button type="button" @click="ubah = true" class="text-[13px] font-bold text-brand-700 hover:underline">Ubah</button>
                                    <button type="button" @click="hapus = true" class="ml-3 text-[13px] font-bold text-bahaya-800 hover:underline">Hapus</button>
                                </td>
                                <td class="px-4 py-3 text-right" x-show="hapus" x-cloak>
                                    <form method="POST" action="{{ route('staff.letter-types.fields.destroy', $f) }}#kolom" class="inline-flex items-center gap-2">
                                        @csrf @method('DELETE')
                                        <button type="button" @click="hapus = false" class="min-h-8 rounded-lg border-[1.5px] border-line px-2.5 text-xs font-bold">Batal</button>
                                        <button class="min-h-8 rounded-lg bg-bahaya px-2.5 text-xs font-bold text-white">Hapus</button>
                                    </form>
                                </td>
                                <td colspan="5" class="px-4 py-3" x-show="ubah" x-cloak>
                                    <form method="POST" action="{{ route('staff.letter-types.fields.update', $f) }}#kolom" class="flex flex-wrap items-center gap-2">
                                        @csrf @method('PUT')
                                        <code class="font-mono text-xs">{{ PlaceholderCatalog::tag($f->key) }}</code>
                                        <input name="label" value="{{ $f->label }}" required aria-label="Label" class="{{ $ctl }} min-w-40 flex-1">
                                        <select name="type" aria-label="Tipe" class="{{ $ctl }}">@foreach (LetterTypeField::TYPES as $k => $l)<option value="{{ $k }}" @selected($f->type === $k)>{{ $l }}</option>@endforeach</select>
                                        <label class="flex items-center gap-1.5 text-sm"><input type="checkbox" name="is_required" value="1" @checked($f->is_required) class="size-4 accent-brand-700">Wajib</label>
                                        <button class="min-h-10 rounded-lg bg-brand-700 px-3 text-sm font-bold text-white">Simpan</button>
                                        <button type="button" @click="ubah = false" class="min-h-10 rounded-lg border-[1.5px] border-line px-3 text-sm font-bold">Batal</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-4 text-sm text-muted">Belum ada kolom tambahan. Data diri (nama, NIK, alamat, dan lainnya) sudah otomatis tersedia.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#E4E9E5] px-4 py-3.5">
                <button type="button" x-show="! tambah" @click="tambah = true" class="tekan min-h-[42px] rounded-[10px] border-[1.5px] border-dashed border-line-strong bg-white px-3.5 text-sm font-bold text-brand-700 hover:border-brand-700">+ Tambah kolom</button>
                <form x-show="tambah" x-cloak method="POST" action="{{ route('staff.letter-types.fields.store', $type) }}#kolom" class="buka flex flex-wrap items-end gap-2">
                    @csrf
                    <label class="flex flex-col gap-1 text-xs font-semibold">Kode<input name="key" value="{{ old('key') }}" placeholder="nama_usaha" required class="{{ $ctl }} font-mono"></label>
                    <label class="flex min-w-40 flex-1 flex-col gap-1 text-xs font-semibold">Label di formulir<input name="label" value="{{ old('label') }}" placeholder="Nama usaha" required class="{{ $ctl }}"></label>
                    <label class="flex flex-col gap-1 text-xs font-semibold">Tipe<select name="type" class="{{ $ctl }}">@foreach (LetterTypeField::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
                    <label class="flex min-h-10 items-center gap-1.5 text-sm"><input type="checkbox" name="is_required" value="1" checked class="size-4 accent-brand-700">Wajib</label>
                    <button class="min-h-10 rounded-lg bg-brand-700 px-3.5 text-sm font-bold text-white">Tambah</button>
                    @if ($errors->hasAny(['key', 'label']))<p class="w-full text-xs text-bahaya-800">{{ $errors->first('key') ?: $errors->first('label') }}</p>@endif
                </form>
            </div>
        </section>

        {{-- Berkas pendukung --}}
        <section id="panel-berkas" role="tabpanel" aria-labelledby="tab-berkas" x-show="tab === 'berkas'" x-cloak class="buka mt-[18px] flex max-w-[760px] flex-col gap-3.5 rounded-2xl border-[1.5px] border-line bg-white p-5">
            <label class="flex items-center gap-2.5 text-[15px] font-semibold">
                <input type="checkbox" class="size-5 accent-brand-700" @checked($type->needs_attachments)
                    @change="const f = document.getElementById('form-detail'); f.querySelector('[name=needs_attachments]').value = $event.target.checked ? 1 : 0; f.action = f.action.replace(/#.*$/, '') + '#berkas'; f.requestSubmit()">
                Surat ini meminta berkas pendukung
            </label>
            @foreach ($type->requirements as $req)
                <form method="POST" action="{{ route('staff.letter-types.requirements.update', $req) }}#berkas" class="flex flex-wrap items-center gap-3 rounded-xl bg-page px-3.5 py-3 {{ $type->needs_attachments ? '' : 'opacity-60' }}" x-data="{ hapus: false }">
                    @csrf @method('PUT')
                    <input name="name" value="{{ $req->name }}" required aria-label="Nama berkas" class="min-w-0 flex-1 border-0 bg-transparent text-[15px] font-semibold focus:outline-none">
                    <select name="is_required" aria-label="Sifat berkas" class="{{ $ctl }}" @change="$el.form.requestSubmit()">
                        <option value="0" @selected(! $req->is_required)>Boleh dilewati</option>
                        <option value="1" @selected($req->is_required)>Wajib</option>
                    </select>
                    <button class="sr-only">Simpan</button>
                    <button type="button" x-show="! hapus" @click="hapus = true" aria-label="Hapus {{ $req->name }}" class="flex size-10 items-center justify-center rounded-lg text-bahaya-800 hover:bg-bahaya-50"><x-icon name="trash" class="size-[18px]" stroke-width="2" /></button>
                    <button type="submit" form="hapus-req-{{ $req->id }}" x-show="hapus" x-cloak class="min-h-10 rounded-lg bg-bahaya px-3 text-sm font-bold text-white">Ya, hapus</button>
                </form>
                <form id="hapus-req-{{ $req->id }}" method="POST" action="{{ route('staff.letter-types.requirements.destroy', $req) }}#berkas">@csrf @method('DELETE')</form>
            @endforeach
            <form method="POST" action="{{ route('staff.letter-types.requirements.store', $type) }}#berkas" class="flex flex-wrap items-center gap-2">
                @csrf
                <input name="name" placeholder="Contoh: surat keterangan dari bidan" required aria-label="Nama berkas baru" class="{{ $ctl }} min-w-52 flex-1">
                <select name="is_required" aria-label="Sifat berkas" class="{{ $ctl }}"><option value="0">Boleh dilewati</option><option value="1">Wajib</option></select>
                <button class="min-h-10 rounded-lg border-[1.5px] border-brand-700 px-3.5 text-sm font-bold text-brand-700 hover:bg-brand-50">+ Tambah berkas</button>
            </form>
            <p class="text-[13px] text-muted">Foto KTP atau KK tidak boleh diminta sebagai berkas.</p>
        </section>
    </div>
</x-layouts.staff>
