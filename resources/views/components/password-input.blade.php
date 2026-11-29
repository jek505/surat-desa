@props(['name', 'id' => null, 'autocomplete' => 'current-password', 'gaya' => 'input'])
<div class="relative" x-data="{ lihat: false }">
    <input id="{{ $id ?? $name }}" name="{{ $name }}" :type="lihat ? 'text' : 'password'" type="password" autocomplete="{{ $autocomplete }}"
        {{ $attributes->merge(['class' => $gaya.' pr-12']) }}>
    <button type="button" @click="lihat = ! lihat" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-muted hover:text-ink"
        :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" aria-label="Tampilkan kata sandi">
        <x-icon name="eye" class="size-5" x-show="! lihat" />
        <x-icon name="eye-off" class="size-5" x-show="lihat" x-cloak />
    </button>
</div>
