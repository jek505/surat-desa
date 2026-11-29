{{--
    Kerangka halaman warga, mengikuti mockup "Warga (HP)".
    - nav: 'beranda' | 'ajukan' | 'keluarga' | 'akun' → kepala putih + menu bawah.
    - nav null → halaman alur: isi slot "kepala" (x-warga.kepala) dan, bila perlu, slot "aksi" (bilah tombol bawah).
--}}
@props(['title' => null, 'nav' => null, 'padat' => false, 'merek' => true])
@php
    use App\Models\Setting;
    $user = auth()->user();
@endphp
<x-layouts.base :title="$title">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-kuning focus:px-4 focus:py-2 focus:font-bold focus:text-ink">Lompat ke isi</a>
    <div x-data class="flex min-h-dvh flex-col leading-[normal]">
        @if ($nav && $merek)
            <header class="sticky top-0 z-30 border-b-[1.5px] border-line bg-white">
                <div class="mx-auto flex max-w-[560px] items-center justify-between px-[18px] py-3.5">
                    <a href="{{ route('citizen.dashboard') }}" class="flex min-w-0 items-center gap-2.5 text-ink no-underline">
                        <x-logo class="size-8 ring-2 ring-brand-700" />
                        <strong class="truncate text-[15px]">{{ Setting::get('village_name') }}</strong>
                    </a>
                    @if ($user)
                        <a href="{{ route('citizen.account') }}" aria-label="Akun saya" class="tekan rounded-full">
                            <x-avatar :user="$user" size="size-10" text="text-sm" />
                        </a>
                    @endif
                </div>
            </header>
        @endif

        {{ $kepala ?? '' }}

        <main id="isi" @class([
            'mx-auto flex w-full max-w-[560px] flex-1 flex-col gap-4',
            'px-[18px] pt-5 pb-6' => ! $padat,
            'pb-28' => $nav,
        ])>
            @if (session()->hasAny(['success', 'error', 'warning', 'temporary_password']) || $errors->any())
                <x-flash />
            @endif
            {{ $slot }}
        </main>

        @isset($aksi)
            <div class="sticky bottom-0 z-30 border-t-[1.5px] border-line bg-white">
                <div class="mx-auto max-w-[560px] px-[18px] pt-3 pb-[max(18px,env(safe-area-inset-bottom))]">{{ $aksi }}</div>
            </div>
        @endisset

        @if ($nav)
            <x-warga.nav :active="$nav" />
        @endif
    </div>
</x-layouts.base>
