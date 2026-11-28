<div class="grid gap-4 sm:grid-cols-2">
    <x-field label="Nama surat" name="name" required class="sm:col-span-2"><input id="name" name="name" value="{{ old('name', $type->name) }}" class="input" required></x-field>
    <x-field label="Kode klasifikasi" name="classification_code" hint="Dipakai di nomor surat sebagai {kode}, misalnya 470." required><input id="classification_code" name="classification_code" value="{{ old('classification_code', $type->classification_code) }}" class="input font-mono" required></x-field>
    <x-field label="Perkiraan lama proses (hari kerja)" name="estimated_days" required><input id="estimated_days" name="estimated_days" type="number" min="1" value="{{ old('estimated_days', $type->estimated_days) }}" class="input" required></x-field>
    <x-field label="Penandatangan" name="signatory_id">
        <select id="signatory_id" name="signatory_id" class="input">
            <option value="">—</option>
            @foreach ($signatories as $s)<option value="{{ $s->id }}" @selected(old('signatory_id', $type->signatory_id) == $s->id)>{{ $s->title }} — {{ $s->name }}</option>@endforeach
        </select>
    </x-field>
    <x-field label="Penjelasan untuk warga" name="description" class="sm:col-span-2"><textarea id="description" name="description" rows="2" class="input">{{ old('description', $type->description) }}</textarea></x-field>
    <label class="flex items-start gap-2 rounded-lg border border-slate-200 p-3 text-sm">
        <input type="checkbox" name="needs_attachments" value="1" class="mt-0.5 rounded" @checked(old('needs_attachments', $type->needs_attachments))>
        <span><strong>Perlu berkas pendukung</strong><br><span class="text-slate-500">Bila dicentang, warga mengunggah berkas sesuai daftar berkas di bawah.</span></span>
    </label>
    <label class="flex items-start gap-2 rounded-lg border border-slate-200 p-3 text-sm">
        <input type="checkbox" name="is_active" value="1" class="mt-0.5 rounded" @checked(old('is_active', $type->is_active))>
        <span><strong>Aktif</strong><br><span class="text-slate-500">Tampil di form pengajuan warga (bila sudah ada template).</span></span>
    </label>
</div>
