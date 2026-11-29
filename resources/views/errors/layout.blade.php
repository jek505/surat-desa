@php
    $user = auth()->user();
    $beranda = ! $user ? route('home') : ($user->isStaff() ? route('staff.dashboard') : route('citizen.dashboard'));
@endphp
<x-layouts.base :title="$judul">
    <main class="mx-auto flex min-h-screen max-w-[440px] flex-col items-center justify-center p-8 text-center">
        <div class="h-[190px] w-[220px]"><x-pati :pose="$pose ?? 'bingung'" /></div>
        <p class="mt-[18px] font-mono text-[15px] font-bold tracking-[0.1em] text-stempel uppercase">Galat {{ $kode }}</p>
        <h1 class="mt-1.5 text-[28px] font-extrabold tracking-[-0.02em]">{{ $judul }}</h1>
        <p class="mt-2.5 text-base leading-relaxed text-muted">{{ $pesan }}</p>
        <div class="mt-7 flex w-full flex-col gap-2.5">
            <a href="{{ $beranda }}" class="flex min-h-[54px] items-center justify-center rounded-[14px] bg-brand-700 text-base font-bold text-white hover:bg-brand-800">Ke beranda</a>
            <a href="{{ $kedua[0] ?? route('public.requirements') }}" class="flex min-h-[54px] items-center justify-center rounded-[14px] border-[1.5px] border-brand-700 text-base font-bold text-brand-700 hover:bg-brand-50">{{ $kedua[1] ?? 'Lihat syarat surat' }}</a>
        </div>
    </main>
</x-layouts.base>
