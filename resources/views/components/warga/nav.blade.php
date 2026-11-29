@props(['active' => 'beranda'])
@php
    $menu = [
        ['beranda', 'Beranda', 'home', 'citizen.dashboard'],
        ['ajukan', 'Ajukan', 'file-plus', 'citizen.requests.choose'],
        ['keluarga', 'Keluarga', 'users', 'citizen.persons.index'],
        ['akun', 'Akun', 'user', 'citizen.account'],
    ];
@endphp
<nav aria-label="Menu" class="fixed inset-x-0 bottom-0 z-30 border-t-[1.5px] border-line bg-white">
    <div class="mx-auto grid max-w-[560px] grid-cols-4 px-1 pt-1.5 pb-[max(10px,env(safe-area-inset-bottom))]">
        @foreach ($menu as [$key, $label, $icon, $route])
            @php $on = $key === $active; @endphp
            <a href="{{ route($route) }}" @if ($on) aria-current="page" @endif @class([
                'tekan relative flex flex-col items-center gap-1 pt-2 pb-1 text-xs no-underline',
                'font-bold text-brand-700' => $on,
                'font-medium text-muted hover:text-ink' => ! $on,
            ])>
                <span @class(['absolute -top-[7px] h-[3px] w-7 rounded-sm', 'bg-brand-700' => $on])></span>
                <x-icon :name="$icon" class="size-6" />
                {{ $label }}
            </a>
        @endforeach
    </div>
</nav>
