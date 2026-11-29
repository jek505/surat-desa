@props(['title' => null, 'wide' => false, 'back' => null, 'nav' => true, 'full' => false])
@php
    use App\Models\Setting;
    use App\Support\Phone;
    $user = auth()->user();
    $isCitizen = $user && ! $user->isStaff();
    $tabs = [
        ['citizen.dashboard', 'Beranda', 'home', 'citizen.dashboard'],
        ['citizen.requests.choose', 'Ajukan', 'file-plus', 'citizen.requests.*'],
        ['citizen.persons.index', 'Keluarga', 'users', 'citizen.persons.*'],
        ['citizen.account', 'Akun', 'user', 'citizen.account|password.*'],
    ];
    $active = fn ($pattern) => collect(explode('|', $pattern))->contains(fn ($p) => request()->routeIs($p));
    $village = Setting::get('village_name');
    $wa = Setting::get('village_whatsapp');
@endphp
<x-layouts.base :title="$title">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-kuning focus:px-4 focus:py-2 focus:font-bold focus:text-ink">Lompat ke isi</a>
    <header class="sticky top-0 z-30 bg-brand-700 text-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
            <div class="flex min-w-0 items-center gap-2">
                @if ($back)
                    <a href="{{ $back }}" class="-ml-2 flex size-11 items-center justify-center rounded-xl hover:bg-white/10 sm:hidden" aria-label="Kembali"><x-icon name="back" /></a>
                @endif
                <a href="{{ $isCitizen ? route('citizen.dashboard') : route('home') }}" class="flex min-w-0 items-center gap-3">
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
                        <nav class="hidden items-center gap-1 sm:flex" aria-label="Menu warga">
                            @foreach ($tabs as [$route, $label, $icon, $pattern])
                                <a href="{{ route($route) }}" @class([
                                    'rounded-lg px-3 py-2 font-semibold underline-offset-[10px] decoration-kuning decoration-2',
                                    'underline' => $active($pattern),
                                    'text-brand-100 hover:text-white' => ! $active($pattern),
                                ]) @if ($active($pattern)) aria-current="page" @endif>{{ $label }}</a>
                            @endforeach
                        </nav>
                    @endif
                @else
                    <nav class="hidden items-center gap-1 md:flex" aria-label="Menu utama">
                        <a href="{{ route('public.requirements') }}" @class(['rounded-lg px-3 py-2 font-medium decoration-kuning decoration-2 underline-offset-[10px]', 'underline' => request()->routeIs('public.requirements')])>Syarat surat</a>
                        <a href="{{ route('public.verify') }}" @class(['rounded-lg px-3 py-2 font-medium decoration-kuning decoration-2 underline-offset-[10px]', 'underline' => request()->routeIs('public.verify*')])>Cek keaslian</a>
                    </nav>
                    <a href="{{ route('login') }}" class="btn-accent btn-sm">Masuk</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="isi" @class([
        'mx-auto px-4 pt-4 sm:pt-6' => ! $full,
        $wide ? 'max-w-6xl' : 'max-w-2xl' => ! $full,
        'pb-28 sm:pb-10' => $isCitizen && ! $full,
        'pb-12' => ! $isCitizen && ! $full,
    ])>
        @if ($full)
            @if (session()->hasAny(['success', 'error', 'warning']) || $errors->any())
                <div class="mx-auto max-w-6xl px-4 pt-4"><x-flash /></div>
            @endif
            {{ $slot }}
        @else
            <x-flash />
            <div class="mt-3">{{ $slot }}</div>
        @endif
    </main>

    @unless ($isCitizen)
        <footer class="bg-ink text-brand-200">
            <div class="mx-auto flex max-w-6xl flex-wrap justify-between gap-8 px-4 py-10 text-sm">
                <div class="space-y-1.5">
                    <p class="text-base font-bold text-white">Pemerintah {{ $village }}</p>
                    <p>{{ Setting::get('village_address') }} · {{ Setting::get('district') }}, {{ Setting::get('regency') }}</p>
                    <p>Jam layanan: {{ Setting::get('service_hours') }}</p>
                    @if ($wa)
                        <p><a href="https://wa.me/{{ $wa }}" class="font-semibold text-white underline-offset-4 hover:underline" target="_blank" rel="noopener">WhatsApp desa {{ Phone::display($wa) }}</a></p>
                    @endif
                </div>
                <nav class="flex flex-wrap gap-x-6 gap-y-2" aria-label="Tautan bawah">
                    <a href="{{ route('public.requirements') }}" class="hover:text-white">Syarat surat</a>
                    <a href="{{ route('public.verify') }}" class="hover:text-white">Cek keaslian surat</a>
                    <a href="{{ route('public.privacy') }}" class="hover:text-white">Kebijakan privasi</a>
                    <a href="{{ route('login') }}" class="hover:text-white">Masuk petugas</a>
                </nav>
            </div>
        </footer>
    @endunless

    @if ($isCitizen && $nav)
        {{-- Menu bawah khusus HP --}}
        <nav class="pb-safe fixed inset-x-0 bottom-0 z-30 border-t-[1.5px] border-line bg-white sm:hidden" aria-label="Menu utama">
            <div class="mx-auto grid max-w-md grid-cols-4 px-1 pt-1.5">
                @foreach ($tabs as [$route, $label, $icon, $pattern])
                    @php $on = $active($pattern); @endphp
                    <a href="{{ route($route) }}" @class([
                        'relative flex flex-col items-center gap-1 py-1.5 text-xs transition active:scale-95',
                        'font-bold text-brand-700' => $on,
                        'font-medium text-muted' => ! $on,
                    ]) @if ($on) aria-current="page" @endif>
                        <span @class(['absolute -top-1.5 h-[3px] w-7 rounded-full', 'bg-brand-700' => $on])></span>
                        <x-icon :name="$icon" class="size-6" />
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </nav>
    @endif
</x-layouts.base>
