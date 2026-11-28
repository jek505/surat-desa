@props(['title' => null, 'wide' => false])
<x-layouts.base :title="$title">
    <header class="border-b border-brand-800 bg-brand-700 text-white">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ auth()->check() && ! auth()->user()->isStaff() ? route('citizen.dashboard') : route('home') }}" class="flex items-center gap-3">
                <span class="flex size-9 items-center justify-center rounded-lg bg-white/15 text-lg font-bold">✉</span>
                <span class="leading-tight">
                    <span class="block text-sm font-semibold">Layanan Surat</span>
                    <span class="block text-xs text-brand-100">{{ \App\Models\Setting::get('village_name') }}</span>
                </span>
            </a>
            <div class="flex items-center gap-2 text-sm">
                @auth
                    @if (auth()->user()->isStaff())
                        <a href="{{ route('staff.dashboard') }}" class="rounded-lg bg-white/15 px-3 py-2 font-medium hover:bg-white/25">Panel petugas</a>
                    @else
                        <span class="hidden text-brand-100 sm:inline">{{ auth()->user()->name }}</span>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="rounded-lg px-3 py-2 font-medium hover:bg-white/15">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 font-medium hover:bg-white/15">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-white px-3 py-2 font-semibold text-brand-800 hover:bg-brand-50">Daftar</a>
                @endauth
            </div>
        </div>
        @auth
            @unless (auth()->user()->isStaff())
                <nav class="mx-auto flex max-w-5xl gap-1 overflow-x-auto px-2 pb-2 text-sm">
                    @php
                        $links = [
                            ['citizen.dashboard', 'Beranda', 'citizen.dashboard'],
                            ['citizen.requests.choose', 'Ajukan surat', 'citizen.requests.*'],
                            ['citizen.persons.index', 'Data diri & keluarga', 'citizen.persons.*'],
                            ['public.requirements', 'Syarat surat', 'public.requirements'],
                        ];
                    @endphp
                    @foreach ($links as [$route, $label, $pattern])
                        <a href="{{ route($route) }}" class="whitespace-nowrap rounded-lg px-3 py-1.5 {{ request()->routeIs($pattern) ? 'bg-white text-brand-800 font-semibold' : 'text-brand-50 hover:bg-white/15' }}">{{ $label }}</a>
                    @endforeach
                </nav>
            @endunless
        @endauth
    </header>

    <main class="mx-auto {{ $wide ? 'max-w-5xl' : 'max-w-3xl' }} px-4 py-6">
        <x-flash />
        <div class="mt-4">{{ $slot }}</div>
    </main>

    <footer class="mx-auto max-w-5xl px-4 pb-8 pt-4 text-center text-xs text-slate-500">
        <p>{{ \App\Models\Setting::get('village_name') }} · {{ \App\Models\Setting::get('village_address') }}</p>
        <p class="mt-1">Jam layanan: {{ \App\Models\Setting::get('service_hours') }}</p>
        <p class="mt-2 space-x-3">
            <a href="{{ route('public.requirements') }}" class="hover:underline">Syarat surat</a>
            <a href="{{ route('public.verify') }}" class="hover:underline">Cek keaslian surat</a>
            <a href="{{ route('public.privacy') }}" class="hover:underline">Kebijakan privasi</a>
        </p>
    </footer>
</x-layouts.base>
