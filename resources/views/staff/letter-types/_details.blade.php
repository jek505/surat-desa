{{-- Kolom pengaturan jenis surat (mockup "Ubah jenis surat", tab Detail) --}}
@php $ctl = 'block w-full min-h-[46px] rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 text-[15px] font-normal text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none'; @endphp
<div class="grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-4">
    <label class="flex flex-col gap-1.5 text-sm font-semibold">Nama surat
        <input name="name" value="{{ old('name', $type->name) }}" required data-label="Nama surat" class="{{ $ctl }}">
        @error('name')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
    </label>
    @if ($type->exists)
        <label class="flex flex-col gap-1.5 text-sm font-semibold">Kode jenis
            <input value="{{ $type->code }}" readonly class="{{ $ctl }} bg-page font-mono text-base font-bold text-muted" aria-describedby="kode-jenis-ket">
            <span id="kode-jenis-ket" class="text-xs font-normal text-muted">Dipakai di alamat halaman; tidak bisa diubah.</span>
        </label>
    @endif
    <label class="flex flex-col gap-1.5 text-sm font-semibold">Kode klasifikasi
        <input name="classification_code" value="{{ old('classification_code', $type->classification_code) }}" required data-label="Kode klasifikasi" class="{{ $ctl }} font-mono text-base font-bold">
        <span class="text-xs font-normal text-muted">Masuk ke nomor surat sebagai {kode}, misalnya 470.</span>
        @error('classification_code')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
    </label>
    <label class="flex flex-col gap-1.5 text-sm font-semibold">Penandatangan
        <select name="signatory_id" class="{{ $ctl }}">
            <option value="">—</option>
            @foreach ($signatories as $s)<option value="{{ $s->id }}" @selected(old('signatory_id', $type->signatory_id) == $s->id)>{{ $s->title }} · {{ $s->name }}</option>@endforeach
        </select>
    </label>
    <label class="flex flex-col gap-1.5 text-sm font-semibold">Penandatangan 2
        <select name="second_signatory_id" class="{{ $ctl }}">
            <option value="">— Tidak ada —</option>
            @foreach ($signatories as $s)<option value="{{ $s->id }}" @selected(old('second_signatory_id', $type->second_signatory_id) == $s->id)>{{ $s->title }} · {{ $s->name }}</option>@endforeach
        </select>
        <span class="text-xs font-normal text-muted">Opsional, isi bila surat butuh 2 tanda tangan.</span>
        @error('second_signatory_id')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
    </label>
    <label class="flex flex-col gap-1.5 text-sm font-semibold">Perkiraan lama proses (hari kerja)
        <input name="estimated_days" type="number" min="1" value="{{ old('estimated_days', $type->estimated_days) }}" required data-label="Lama proses" class="{{ $ctl }} font-mono">
        @error('estimated_days')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
    </label>
    <label class="col-span-full flex flex-col gap-1.5 text-sm font-semibold">Penjelasan untuk warga
        <textarea name="description" rows="2" class="{{ $ctl }} resize-y py-2.5">{{ old('description', $type->description) }}</textarea>
    </label>
    <input type="hidden" name="needs_attachments" value="{{ old('needs_attachments', $type->needs_attachments) ? 1 : 0 }}">
    <label class="col-span-full flex items-center gap-2.5 text-[15px] font-semibold">
        <input type="checkbox" name="is_active" value="1" class="size-5 accent-brand-700" @checked(old('is_active', $type->is_active))>Aktif, bisa diajukan warga
    </label>
</div>
