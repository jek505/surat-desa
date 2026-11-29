{{-- Kolom keterangan surat untuk formulir petugas (datang langsung & koreksi). Variabel: $type, $v, $letterRequest (opsional). --}}
@php
    $v = $v ?? [];
    $existing = isset($letterRequest) && $letterRequest ? $letterRequest->attachments->keyBy('letter_type_requirement_id') : collect();
    $input = 'block w-full rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 py-[11px] text-[15px] font-normal text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
    $label = 'flex flex-col gap-1.5 text-sm font-semibold';
    $chip = '<span class="rounded-full bg-[#E8ECE9] px-2 py-0.5 text-xs font-bold text-[#3B4740]">boleh kosong</span>';
@endphp
<div class="grid grid-cols-[repeat(auto-fit,minmax(240px,1fr))] gap-4">
    @foreach ($type->fields as $field)
        @php $name = 'fields['.$field->key.']'; $value = old('fields.'.$field->key, $v['fields'][$field->key] ?? ''); @endphp
        <label class="{{ $label }} {{ $field->type === 'textarea' ? 'col-span-full' : '' }}">
            <span>{{ $field->label }} @unless ($field->is_required){!! $chip !!}@endunless</span>
            @if ($field->type === 'textarea')
                <textarea name="{{ $name }}" rows="2" data-label="{{ $field->label }}" class="{{ $input }} resize-y" @required($field->is_required)>{{ $value }}</textarea>
            @else
                <input name="{{ $name }}" type="{{ $field->type === 'date' ? 'date' : ($field->type === 'number' ? 'number' : 'text') }}" value="{{ $value }}" data-label="{{ $field->label }}" class="{{ $input }}" @required($field->is_required)>
            @endif
            @error('fields.'.$field->key)<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
        </label>
    @endforeach
    <label class="{{ $label }} col-span-full">Keperluan
        <input name="purpose" value="{{ old('purpose', $v['purpose'] ?? '') }}" maxlength="255" required data-label="Keperluan" class="{{ $input }}">
        @error('purpose')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
    </label>
    @if ($type->needs_attachments)
        @foreach ($type->requirements as $req)
            @php $name = 'files['.$req->id.']'; $has = $existing->get($req->id); @endphp
            <label class="{{ $label }}">
                <span>{{ $req->name }} @unless ($req->is_required){!! $chip !!}@endunless</span>
                <input type="file" name="{{ $name }}" accept=".jpg,.jpeg,.png,.pdf" data-label="{{ $req->name }}" @required($req->is_required && ! $has)
                    class="block w-full text-sm file:mr-3 file:min-h-10 file:rounded-[10px] file:border-[1.5px] file:border-brand-700 file:bg-white file:px-3 file:text-sm file:font-bold file:text-brand-700">
                @if ($has)<span class="text-xs font-normal text-muted">Sudah ada: {{ $has->name }}. Pilih berkas baru hanya bila ingin mengganti.</span>@endif
                @error('files.'.$req->id)<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror
            </label>
        @endforeach
    @endif
    <label class="{{ $label }} col-span-full">
        <span>Keterangan tambahan {!! $chip !!}</span>
        <textarea name="notes" rows="2" maxlength="1000" class="{{ $input }} resize-y">{{ old('notes', $v['notes'] ?? '') }}</textarea>
    </label>
</div>
