{{-- Variabel: $type, $v (array nilai awal), $letterRequest (opsional, untuk berkas yang sudah ada) --}}
@php
    $v = $v ?? [];
    $existing = isset($letterRequest) && $letterRequest ? $letterRequest->attachments->keyBy('letter_type_requirement_id') : collect();
@endphp
<div class="grid gap-4 sm:grid-cols-2">
    <x-field label="Keperluan surat" name="purpose" hint="Contoh: persyaratan melamar pekerjaan" required class="sm:col-span-2">
        <input id="purpose" name="purpose" value="{{ old('purpose', $v['purpose'] ?? '') }}" class="input" maxlength="255" required>
    </x-field>
    @foreach ($type->fields as $field)
        @php $name = 'fields['.$field->key.']'; $value = old('fields.'.$field->key, $v['fields'][$field->key] ?? ''); @endphp
        <x-field :label="$field->label" :name="$name" :required="$field->is_required" class="{{ $field->type === 'textarea' ? 'sm:col-span-2' : '' }}">
            @if ($field->type === 'textarea')
                <textarea id="{{ $name }}" name="{{ $name }}" rows="2" class="input" @required($field->is_required)>{{ $value }}</textarea>
            @else
                <input id="{{ $name }}" name="{{ $name }}" type="{{ $field->type === 'date' ? 'date' : ($field->type === 'number' ? 'number' : 'text') }}" value="{{ $value }}" class="input" @required($field->is_required)>
            @endif
        </x-field>
    @endforeach
</div>

@if ($type->needs_attachments && $type->requirements->isNotEmpty())
    <div class="mt-6 rounded-lg border border-slate-200 bg-slate-50 p-4">
        <p class="text-sm font-semibold">Berkas pendukung</p>
        <p class="text-xs text-slate-500">Format JPG, PNG, atau PDF, maksimal 2 MB per berkas. Berkas dihapus otomatis setelah pengajuan selesai.</p>
        <div class="mt-3 space-y-3">
            @foreach ($type->requirements as $req)
                @php $name = 'files['.$req->id.']'; $has = $existing->has($req->id); @endphp
                <x-field :label="$req->name.($req->is_required ? '' : ' (bila ada)')" :name="$name" :required="$req->is_required && ! $has"
                    :hint="$has ? 'Sudah diunggah. Pilih file baru hanya bila ingin mengganti.' : null">
                    <input id="{{ $name }}" name="{{ $name }}" type="file" accept=".jpg,.jpeg,.png,.pdf" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-800" @required($req->is_required && ! $has)>
                </x-field>
            @endforeach
        </div>
    </div>
@endif

<x-field label="Keterangan untuk petugas (opsional)" name="notes" class="mt-4">
    <textarea id="notes" name="notes" rows="2" class="input" maxlength="1000">{{ old('notes', $v['notes'] ?? '') }}</textarea>
</x-field>
