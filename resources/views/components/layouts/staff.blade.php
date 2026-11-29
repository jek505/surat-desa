@props(['title' => null])
@php
    use App\Enums\Role;
    $user = auth()->user();
    // $navCounts dan $systemProblem disiapkan oleh view composer di AppServiceProvider.
    $all = [Role::Admin, Role::Operator, Role::Kades];
    $menu = [
        ['Ringkasan', [
            ['staff.dashboard', 'Dasbor', 'dashboard', 'staff.dashboard', null, $all],
        ]],
        ['Layanan', [
            ['staff.requests.index', 'Pengajuan', 'inbox', 'staff.requests.*', $navCounts['requests'] ?? 0, $all],
            ['staff.signatures.index', 'Antrean TTD & pengambilan', 'signature', 'staff.signatures.*', $navCounts['sign'] ?? 0, $all],
            ['staff.citizens.index', 'Akun warga', 'id-card', 'staff.citizens.*', $navCounts['accounts'] ?? 0, [Role::Admin, Role::Operator]],
            ['staff.agenda.index', 'Buku agenda', 'book', 'staff.agenda.*', null, $all],
            ['staff.announcements.index', 'Pengumuman', 'megaphone', 'staff.announcements.*', null, [Role::Admin, Role::Operator]],
        ]],
        ['Pengaturan', [
            ['staff.letter-types.index', 'Jenis surat & template', 'template', 'staff.letter-types.*', null, [Role::Admin]],
            ['staff.signatories.index', 'Penandatangan', 'signature', 'staff.signatories.*', null, [Role::Admin]],
            ['staff.users.index', 'Akun staf', 'staff', 'staff.users.*', null, [Role::Admin]],
            ['staff.settings.edit', 'Pengaturan desa', 'settings', 'staff.settings.*', null, [Role::Admin]],
            ['staff.logs', 'Log aktivitas', 'list', 'staff.logs', null, [Role::Admin]],
            ['staff.system', 'Status sistem', 'server', 'staff.system', ($systemProblem ?? false) ? '!' : null, [Role::Admin]],
        ]],
    ];
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<x-layouts.base :title="$title" class="min-h-screen bg-page font-sans text-ink antialiased">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-kuning focus:px-4 focus:py-2 focus:font-bold focus:text-ink">Lompat ke isi</a>
    <div x-data="{ open: false }" class="lg:flex">
        <aside :class="open ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 flex w-64 transform flex-col overflow-y-auto bg-brand-700 text-white transition lg:sticky lg:top-0 lg:h-screen lg:shrink-0 lg:translate-x-0" aria-label="Menu petugas">
            <div class="flex items-center gap-3 px-5 pt-5 pb-4">
                <x-logo class="size-10 ring-2 ring-kuning" />
                <div class="min-w-0 leading-tight">
                    <p class="text-[15px] font-bold">Panel petugas</p>
                    <p class="truncate text-xs text-brand-200">{{ \App\Models\Setting::get('village_name') }}</p>
                </div>
            </div>
            <nav class="flex-1 space-y-5 px-3 pb-4 text-sm">
                @foreach ($menu as [$group, $items])
                    @php $visible = collect($items)->filter(fn ($i) => in_array($user->role, $i[5], true)); @endphp
                    @if ($visible->isNotEmpty())
                        <div>
                            <p class="px-3 pb-1.5 text-[11px] font-bold tracking-[0.08em] text-brand-300 uppercase">{{ $group }}</p>
                            @foreach ($visible as [$route, $label, $icon, $pattern, $count])
                                @php $on = request()->routeIs($pattern); @endphp
                                <a href="{{ route($route) }}" @class([
                                    'flex items-center gap-3 rounded-xl px-3 py-2.5 transition',
                                    'bg-ink font-bold text-white' => $on,
                                    'font-medium text-white hover:bg-brand-600' => ! $on,
                                ]) @if ($on) aria-current="page" @endif>
                                    <x-icon :name="$icon" class="size-[19px] shrink-0" />
                                    <span class="flex-1">{{ $label }}</span>
                                    @if ($count === '!')
                                        <span class="size-2.5 rounded-full bg-kuning" role="img" aria-label="Ada peringatan"></span>
                                    @elseif ($count)
                                        <span class="kode rounded-md bg-kuning px-1.5 text-[13px] text-ink">{{ $count }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </nav>
            <div class="flex items-center gap-3 border-t border-white/15 px-4 py-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-200 text-[13px] font-extrabold text-brand-800">{{ $initials }}</span>
                <span class="min-w-0 flex-1 leading-tight">
                    <span class="block truncate text-[13px] font-bold">{{ $user->name }}</span>
                    <span class="block truncate text-xs text-brand-200">{{ $user->role->label() }}</span>
                </span>
                <a href="{{ route('password.edit') }}" class="flex size-10 items-center justify-center rounded-xl text-brand-200 hover:bg-brand-600 hover:text-white" aria-label="Ganti kata sandi"><x-icon name="key" class="size-[18px]" /></a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="flex size-10 items-center justify-center rounded-xl text-brand-200 hover:bg-brand-600 hover:text-white" aria-label="Keluar"><x-icon name="logout" class="size-[18px]" /></button>
                </form>
            </div>
        </aside>
        <div x-show="open" x-cloak x-on:click="open = false" class="fixed inset-0 z-30 bg-ink/50 lg:hidden"></div>

        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-20 flex items-center gap-3 border-b-[1.5px] border-line bg-white px-4 py-3 lg:hidden">
                <button x-on:click="open = true" class="flex size-11 items-center justify-center rounded-xl border-[1.5px] border-line" aria-label="Buka menu"><x-icon name="menu" /></button>
                <p class="truncate text-sm font-bold">Panel petugas · {{ \App\Models\Setting::get('village_name') }}</p>
            </header>
            <main id="isi" class="px-4 py-6 lg:px-8 lg:py-8">
                @if ($title)
                    <h1 class="mb-4 text-[28px] leading-tight font-extrabold tracking-tight lg:text-3xl">{{ $title }}</h1>
                @endif
                <x-flash />
                <div class="mt-2">{{ $slot }}</div>
            </main>
        </div>
    </div>
</x-layouts.base>
