@php use App\Models\LetterTypeField; @endphp
<x-layouts.staff :title="$type->name">
    <a href="{{ route('staff.letter-types.index') }}" class="link text-sm">← Jenis surat</a>

    <div class="mt-3 grid gap-6 xl:grid-cols-[1fr_420px]">
        <div class="space-y-6">
            <section class="card p-5">
                <h2 class="mb-4 font-semibold">Pengaturan</h2>
                <form method="POST" action="{{ route('staff.letter-types.update', $type) }}" class="space-y-4">
                    @csrf @method('PUT')
                    @include('staff.letter-types._details')
                    <div class="flex justify-between">
                        <button type="submit" form="duplicate-form" class="btn-secondary">Duplikat</button>
                        <button class="btn-primary">Simpan pengaturan</button>
                    </div>
                </form>
                <form id="duplicate-form" method="POST" action="{{ route('staff.letter-types.duplicate', $type) }}">@csrf</form>
            </section>

            <section class="card p-5">
                <h2 class="font-semibold">Template Word</h2>
                <ol class="mt-3 list-inside list-decimal space-y-1 text-sm text-slate-600">
                    <li>Unduh template saat ini sebagai contoh, lalu ubah kalimatnya di Word.</li>
                    <li>Pakai kode isian seperti <code class="rounded bg-slate-100 px-1">@{{nama}}</code>. Lihat <a href="{{ route('staff.letter-types.codes') }}" class="link">daftar kode</a>.</li>
                    <li>Kode buatan sendiri (misalnya <code class="rounded bg-slate-100 px-1">@{{nama_usaha}}</code>) otomatis menjadi kolom isian baru.</li>
                    <li>Pakai teks dan tabel biasa. Hindari kotak teks dan gambar melayang.</li>
                </ol>
                <form method="POST" action="{{ route('staff.letter-types.upload', $type) }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-center gap-3 rounded-lg border-2 border-dashed border-slate-300 p-4">
                    @csrf
                    <input type="file" name="template" accept=".docx" required class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 file:py-2 file:font-semibold file:text-brand-800">
                    <button class="btn-primary">Unggah & periksa</button>
                </form>

                @if ($type->versions->isNotEmpty())
                    <table class="table-base mt-4">
                        <thead><tr><th>Versi</th><th>File</th><th>Diunggah</th><th></th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($type->versions as $v)
                                <tr>
                                    <td>v{{ $v->version }} @if ($v->id === $type->current_version_id)<span class="ml-1 rounded-full bg-green-50 px-2 py-0.5 text-xs text-green-700">dipakai</span>@endif</td>
                                    <td class="text-xs">{{ $v->original_name }}</td>
                                    <td class="text-xs text-slate-500">{{ $v->created_at->locale('id')->translatedFormat('j M Y H:i') }}{{ $v->uploader ? ' · '.$v->uploader->name : '' }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('staff.letter-types.version.download', $v) }}" class="btn-secondary btn-sm">Unduh</a>
                                        @if ($v->id !== $type->current_version_id)
                                            <form method="POST" action="{{ route('staff.letter-types.version.restore', $v) }}" class="inline" onsubmit="return confirm('Kembalikan ke versi {{ $v->version }}?')">@csrf<button class="btn-secondary btn-sm">Kembalikan</button></form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            <section class="card p-5">
                <h2 class="font-semibold">Kolom isian tambahan</h2>
                <p class="text-sm text-slate-500">Kolom di luar data diri, misalnya nama usaha. Kode kolom dipakai di template sebagai <code>@{{kode}}</code>.</p>
                <div class="mt-4 space-y-2">
                    @foreach ($type->fields as $f)
                        <form method="POST" action="{{ route('staff.letter-types.fields.update', $f) }}" class="grid items-center gap-2 rounded-lg border border-slate-200 p-2 sm:grid-cols-[150px_1fr_140px_auto_auto_auto]">
                            @csrf @method('PUT')
                            <code class="truncate text-xs">{{ \App\Services\PlaceholderCatalog::tag($f->key) }}</code>
                            <input name="label" value="{{ $f->label }}" class="input py-1.5" required>
                            <select name="type" class="input py-1.5">@foreach (LetterTypeField::TYPES as $k => $l)<option value="{{ $k }}" @selected($f->type === $k)>{{ $l }}</option>@endforeach</select>
                            <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="is_required" value="1" @checked($f->is_required) class="rounded"> Wajib</label>
                            <button class="btn-secondary btn-sm">Simpan</button>
                            <button type="submit" form="del-field-{{ $f->id }}" class="btn-secondary btn-sm text-red-700">Hapus</button>
                        </form>
                        <form id="del-field-{{ $f->id }}" method="POST" action="{{ route('staff.letter-types.fields.destroy', $f) }}" onsubmit="return confirm('Hapus kolom {{ $f->label }}?')">@csrf @method('DELETE')</form>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('staff.letter-types.fields.store', $type) }}" class="mt-4 grid items-end gap-2 sm:grid-cols-[150px_1fr_140px_auto_auto]">
                    @csrf
                    <div><label class="label text-xs">Kode</label><input name="key" class="input py-1.5 font-mono" placeholder="nama_usaha" required></div>
                    <div><label class="label text-xs">Label di form</label><input name="label" class="input py-1.5" placeholder="Nama usaha" required></div>
                    <div><label class="label text-xs">Tipe</label><select name="type" class="input py-1.5">@foreach (LetterTypeField::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <label class="flex items-center gap-1 pb-2 text-xs"><input type="checkbox" name="is_required" value="1" checked class="rounded"> Wajib</label>
                    <button class="btn-primary btn-sm">Tambah</button>
                </form>
            </section>

            <section class="card p-5">
                <h2 class="font-semibold">Berkas pendukung</h2>
                @unless ($type->needs_attachments)
                    <p class="mt-1 rounded-lg bg-amber-50 p-2 text-sm text-amber-800">Saat ini "Perlu berkas pendukung" tidak dicentang, jadi daftar di bawah tidak ditampilkan ke warga.</p>
                @endunless
                <div class="mt-3 space-y-2">
                    @foreach ($type->requirements as $req)
                        <form method="POST" action="{{ route('staff.letter-types.requirements.update', $req) }}" class="grid items-center gap-2 rounded-lg border border-slate-200 p-2 sm:grid-cols-[1fr_auto_auto_auto]">
                            @csrf @method('PUT')
                            <input name="name" value="{{ $req->name }}" class="input py-1.5" required>
                            <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="is_required" value="1" @checked($req->is_required) class="rounded"> Wajib</label>
                            <button class="btn-secondary btn-sm">Simpan</button>
                            <button type="submit" form="del-req-{{ $req->id }}" class="btn-secondary btn-sm text-red-700">Hapus</button>
                        </form>
                        <form id="del-req-{{ $req->id }}" method="POST" action="{{ route('staff.letter-types.requirements.destroy', $req) }}">@csrf @method('DELETE')</form>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('staff.letter-types.requirements.store', $type) }}" class="mt-3 grid items-center gap-2 sm:grid-cols-[1fr_auto_auto]">
                    @csrf
                    <input name="name" class="input py-1.5" placeholder="Contoh: Surat keterangan lahir dari bidan" required>
                    <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="is_required" value="1" class="rounded"> Wajib</label>
                    <button class="btn-primary btn-sm">Tambah</button>
                </form>
            </section>
        </div>

        <aside>
            <section class="card sticky top-20 p-5" x-data="{ show: false }">
                <h2 class="font-semibold">Pratinjau dengan data contoh</h2>
                @if ($type->currentVersion)
                    <button type="button" @click="show = true" x-show="! show" class="btn-secondary mt-3 w-full">Tampilkan pratinjau</button>
                    <template x-if="show"><img src="{{ route('staff.letter-types.preview', $type) }}" alt="Pratinjau template" class="mt-3 w-full rounded-lg border border-slate-200"></template>
                @else
                    <p class="mt-2 text-sm text-slate-500">Unggah template untuk melihat pratinjau.</p>
                @endif
            </section>
        </aside>
    </div>
</x-layouts.staff>
