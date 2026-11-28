@props(['title' => null, 'wide' => false, 'back' => null, 'nav' => true])
@php
    $user = auth()->user();
    $isCitizen = $user && ! $user->isStaff();
    $tabs = [
        ['citizen.dashboard', 'Beranda', 'home', 'citizen.dashboard'],
        ['citizen.requests.choose', 'Ajukan', 'plus', 'citizen.requests.*'],
        ['citizen.persons.index', 'Keluarga', 'users', 'citizen.persons.*'],
        ['citizen.account', 'Akun', 'user', 'citizen.account|password.*'],
    ];
    $active = fn ($pattern) => collect(explode('|', $pattern))->contains(fn ($p) => request()->routeIs($p));
@endphp
<x-layouts.base :title="$title">
    <header class="sticky top-0 z-30 bg-gradient-to-r from-brand-600 to-brand-500 text-white shadow-sm">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3">
            <div class="flex min-w-0 items-center gap-2">
                @if ($back)
                    <a href="{{ $back }}" class="-ml-2 rounded-lg p-2 hover:bg-white/15 sm:hidden" aria-label="Kembali"><x-icon name="back" /></a>
                @endif
                <a href="{{ $isCitizen ? route('citizen.dashboard') : route('home') }}" class="flex min-w-0 items-center gap-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white/15"><x-icon name="doc" /></span>
                    <span class="min-w-0 leading-tight">
                        <span class="block truncate text-sm font-semibold">Layanan Surat</span>
                        <span class="block truncate text-xs text-brand-100">{{ \App\Models\Setting::get('village_name') }}</span>
                    </span>
                </a>
            </div>
            <div class="flex shrink-0 items-center gap-1 text-sm">
                @auth
                    @if ($user->isStaff())
                        <a href="{{ route('staff.dashboard') }}" class="rounded-lg bg-white/15 px-3 py-2 font-medium hover:bg-white/25">Panel petugas</a>
                    @else
                        <nav class="hidden items-center gap-1 sm:flex">
                            @foreach ($tabs as [$route, $label, $icon, $pattern])
                                <a href="{{ route($route) }}" class="rounded-lg px-3 py-2 {{ $active($pattern) ? 'bg-white font-semibold text-brand-800' : 'text-brand-50 hover:bg-white/15' }}">{{ $label }}</a>
                            @endforeach
                        </nav>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 font-medium hover:bg-white/15">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-white px-3 py-2 font-semibold text-brand-800 hover:bg-brand-50">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto {{ $wide ? 'max-w-5xl' : 'max-w-2xl' }} px-4 pt-4 {{ $isCitizen ? 'pb-28 sm:pb-10' : 'pb-10' }} sm:pt-6">
        <x-flash />
        <div class="mt-3">{{ $slot }}</div>
    </main>

    @unless ($isCitizen)
        <footer class="mx-auto max-w-5xl px-4 pb-8 text-center text-xs text-slate-500">
            <p>{{ \App\Models\Setting::get('village_name') }} · {{ \App\Models\Setting::get('village_address') }}</p>
            <p class="mt-1">Jam layanan: {{ \App\Models\Setting::get('service_hours') }}</p>
            <p class="mt-2 space-x-3">
                <a href="{{ route('public.requirements') }}" class="hover:underline">Syarat surat</a>
                <a href="{{ route('public.verify') }}" class="hover:underline">Cek keaslian surat</a>
                <a href="{{ route('public.privacy') }}" class="hover:underline">Kebijakan privasi</a>
            </p>
        </footer>
    @endunless

    @if ($isCitizen && $nav)
        {{-- Menu bawah khusus HP --}}
        <nav class="pb-safe fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur sm:hidden" aria-label="Menu utama">
            <div class="mx-auto grid max-w-md grid-cols-4">
                @foreach ($tabs as [$route, $label, $icon, $pattern])
                    @php $on = $active($pattern); @endphp
                    <a href="{{ route($route) }}" class="flex flex-col items-center gap-0.5 pt-2 pb-1 text-[11px] {{ $on ? 'font-semibold text-brand-700' : 'text-slate-500' }}" @if ($on) aria-current="page" @endif>
                        @if ($icon === 'plus')
                            <span class="-mt-5 flex size-12 items-center justify-center rounded-full bg-brand-600 text-white shadow-lg ring-4 ring-white"><x-icon name="plus" class="size-6" /></span>
                        @else
                            <span class="flex h-7 w-12 items-center justify-center rounded-full {{ $on ? 'bg-brand-100' : '' }}"><x-icon :name="$icon" /></span>
                        @endif
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </nav>
    @endif
</x-layouts.base>
