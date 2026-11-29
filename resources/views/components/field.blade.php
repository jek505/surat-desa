@props(['label', 'name', 'hint' => null, 'required' => false])
@php $errorKey = str_replace(['[', ']'], ['.', ''], $name); @endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="label">{{ $label }} @if ($required)<span class="text-bahaya">*</span>@endif</label>
    {{ $slot }}
    @if ($hint)
        <p class="mt-1 text-xs text-muted">{{ $hint }}</p>
    @endif
    @error($errorKey)
        <p class="mt-1 text-xs font-semibold text-bahaya-800">{{ $message }}</p>
    @enderror
</div>
