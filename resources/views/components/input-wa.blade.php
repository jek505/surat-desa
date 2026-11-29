{{-- Kolom nomor WhatsApp dengan awalan +62 (server menerima 08…, 8…, 62…, +62…). --}}
@props(['name' => 'phone', 'value' => null])
@php
    $tampil = preg_replace('/^(\+?62|0)/', '', preg_replace('/[^\d+]/', '', (string) $value));
@endphp
<span @class([
    'flex items-center overflow-hidden rounded-xl border-[1.5px] bg-white focus-within:ring-3 focus-within:ring-kuning focus-within:ring-offset-1',
    'border-bahaya border-2' => $errors->has($name),
    'border-line-strong' => ! $errors->has($name),
])>
    <span class="pr-1 pl-3.5 font-mono text-[17px] text-muted" aria-hidden="true">+62</span>
    <input id="{{ $name }}" name="{{ $name }}" type="tel" inputmode="numeric" autocomplete="tel-national" value="{{ $tampil }}"
        {{ $attributes->merge(['class' => 'min-w-0 flex-1 border-0 bg-transparent py-3.5 pr-3.5 pl-1.5 font-mono text-[17px] text-ink outline-none placeholder:text-muted/70', 'placeholder' => '812 3456 7890']) }}>
</span>
