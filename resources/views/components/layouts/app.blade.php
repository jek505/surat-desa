@props(['title' => null, 'wide' => false, 'back' => null, 'nav' => true, 'full' => false])
@php
    use App\Models\Setting;
    use App\Support\Phone;
    $user = auth()->user();
    $village = Setting::get('village_name');
    $wa = Setting::get('village_whatsapp');
@endphp
<x-layouts.base :title="$title">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-kuning focus:px-4 focus:py-2 focus:font-bold focus:text-ink">Lompat ke isi</a>
    <header class="sticky top-0 z-30 bg-brand-700 text-white">
        <div class="mx-auto flex max-w-[1248px] items-center justify-between gap-3 px-4 py-3 sm:px-6 sm:py-4">
            <div class="flex min-w-0 items-center gap-2">
                @if ($back)
                    <a href="{{ $back }}" class="-ml-2 flex size-11 items-center justify-center rounded-xl hover:bg-white/10 sm:hidden" aria-label="Kembali"><x-icon name="back" /></a>
                @endif
                <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3">
                    <x-logo class="size-10 ring-2 ring-kuning" />
                    <span class="min-w-0 leading-tight">
                        <span class="block truncate text-[15px] font-bold">{{ $village }}</span>
                        <span class="block truncate text-xs text-brand-200">Layanan surat keterangan</span>
                    </span>
                </a>
            </div>
            <div class="flex shrink-0 items-center gap-1 text-sm">
                @auth
                    @if ($user->isStaff())
                        <a href="{{ route('staff.dashboard') }}" class="btn-accent btn-sm">Panel petugas</a>
                    @else
                        <a href="{{ route('citizen.dashboard') }}" class="ml-1 inline-flex min-h-10 items-center rounded-[10px] bg-kuning px-[18px] text-[15px] font-bold text-ink hover:bg-[#e0a900]">Beranda saya</a>
                    @endif
                @else
                    <nav class="hidden items-center gap-1 md:flex" aria-label="Menu utama">
                        <a href="{{ route('public.requirements') }}" @class(['rounded-lg px-3 py-2.5 text-[15px] font-medium decoration-kuning decoration-2 underline-offset-[6px]', 'underline' => request()->routeIs('public.requirements')])>Syarat surat</a>
                        <a href="{{ route('public.verify') }}" @class(['rounded-lg px-3 py-2.5 text-[15px] font-medium decoration-kuning decoration-2 underline-offset-[6px]', 'underline' => request()->routeIs('public.verify*')])>Cek keaslian</a>
                    </nav>
                    <a href="{{ route('login') }}" class="ml-1 inline-flex min-h-10 items-center rounded-[10px] bg-kuning px-[18px] text-[15px] font-bold text-ink hover:bg-[#e0a900]">Masuk</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="isi" @class([
        'mx-auto px-4 pt-4 sm:pt-6' => ! $full,
        $wide ? 'max-w-[1248px] sm:px-6' : 'max-w-2xl' => ! $full,
        'pb-12' => ! $full,
    ])>
        @if ($full)
            @if (session()->hasAny(['success', 'error', 'warning']) || $errors->any())
                <div class="mx-auto max-w-[1248px] px-4 pt-4 sm:px-6"><x-flash /></div>
            @endif
            {{ $slot }}
        @else
            <x-flash />
            <div class="mt-3">{{ $slot }}</div>
        @endif
    </main>

        <footer class="bg-ink text-brand-200">
            <div class="mx-auto flex max-w-[1248px] flex-wrap justify-between gap-8 px-4 py-10 text-[15px] sm:px-6">
                <div class="space-y-1.5">
                    <p class="text-[17px] font-bold text-white">Pemerintah {{ $village }}</p>
                    <p>{{ Setting::get('village_address') }} · {{ Setting::get('district') }}, {{ Setting::get('regency') }}</p>
                    <p>Jam layanan: {{ Setting::get('service_hours') }}</p>
                    @if ($wa)
                        <p><a href="https://wa.me/{{ $wa }}" class="font-semibold text-white underline-offset-4 hover:underline" target="_blank" rel="noopener">WhatsApp desa {{ Phone::display($wa) }}</a></p>
                    @endif
                </div>
                <nav class="flex flex-wrap gap-x-6 gap-y-2" aria-label="Tautan bawah">
                    <a href="{{ route('public.requirements') }}" class="underline underline-offset-4 hover:text-white">Syarat surat</a>
                    <a href="{{ route('public.verify') }}" class="underline underline-offset-4 hover:text-white">Cek keaslian surat</a>
                    <a href="{{ route('public.privacy') }}" class="underline underline-offset-4 hover:text-white">Kebijakan privasi</a>
                    <a href="{{ route('login') }}" class="underline underline-offset-4 hover:text-white">Masuk petugas</a>
                </nav>
            </div>
        </footer>

</x-layouts.base>
