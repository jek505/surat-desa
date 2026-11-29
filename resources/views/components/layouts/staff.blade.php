@props(['title' => null, 'eyebrow' => null, 'subtitle' => null, 'kepala' => true])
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
            ['staff.surveys', 'Survei kepuasan', 'star', 'staff.surveys', null, $all],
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
        <aside :class="open ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 flex w-[248px] transform flex-col gap-5 overflow-y-auto bg-brand-700 px-3.5 py-5 leading-[normal] text-white transition lg:sticky lg:top-0 lg:h-screen lg:shrink-0 lg:translate-x-0" aria-label="Menu petugas">
            <div class="flex items-center gap-2.5 px-2">
                <x-logo class="size-[38px] ring-2 ring-kuning" />
                <span class="min-w-0 leading-tight">
                    <strong class="block text-[15px]">Panel petugas</strong>
                    <span class="block truncate text-xs text-brand-200">{{ \App\Models\Setting::get('village_name') }}</span>
                </span>
            </div>
            <nav aria-label="Menu petugas" class="flex flex-col gap-4">
                @foreach ($menu as [$group, $items])
                    @php $visible = collect($items)->filter(fn ($i) => in_array($user->role, $i[5], true)); @endphp
                    @if ($visible->isNotEmpty())
                        <div class="flex flex-col gap-0.5">
                            <span class="px-2.5 pb-1.5 text-[11px] font-bold tracking-[0.08em] text-brand-300 uppercase">{{ $group }}</span>
                            @foreach ($visible as [$route, $label, $icon, $pattern, $count])
                                @php $on = request()->routeIs($pattern); @endphp
                                <a href="{{ route($route) }}" @class([
                                    'navi flex items-center gap-2.5 rounded-[10px] px-2.5 py-[9px] text-sm text-white no-underline hover:text-white',
                                    'bg-ink font-bold' => $on,
                                    'font-medium hover:bg-brand-500' => ! $on,
                                ]) @if ($on) aria-current="page" @endif>
                                    <x-icon :name="$icon" class="size-[18px] shrink-0" stroke-width="2" />
                                    <span class="flex-1">{{ $label }}</span>
                                    @if ($count === '!')
                                        <span class="size-[9px] rounded-full bg-kuning" role="img" aria-label="Ada peringatan"></span>
                                    @elseif ($count)
                                        <span class="rounded-md bg-kuning px-[7px] py-px font-mono text-[13px] font-bold text-ink">{{ $count }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </nav>
            <div class="mt-auto flex items-center gap-2.5 border-t border-[#3F7A62] pt-3 pr-1.5 pl-2.5">
                <a href="{{ route('password.edit') }}" class="flex min-w-0 flex-1 items-center gap-2.5 rounded-[10px] text-white no-underline hover:text-white" title="Ganti kata sandi">
                    <span class="flex size-[34px] flex-none items-center justify-center rounded-full bg-brand-200 text-[13px] font-extrabold text-brand-700">{{ $initials }}</span>
                    <span class="min-w-0 flex-1 text-[13px] leading-tight">
                        <strong class="block truncate">{{ $user->name }}</strong>
                        <span class="block truncate text-brand-200">{{ $user->role->label() }}</span>
                    </span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="flex size-10 flex-none items-center justify-center rounded-[10px] text-brand-200 hover:bg-brand-500 hover:text-white" aria-label="Keluar"><x-icon name="logout" class="size-[18px]" stroke-width="2" /></button>
                </form>
            </div>
        </aside>
        <div x-show="open" x-cloak x-on:click="open = false" class="fixed inset-0 z-30 bg-ink/50 lg:hidden"></div>

        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-20 flex items-center gap-3 border-b-[1.5px] border-line bg-white px-4 py-3 lg:hidden">
                <button x-on:click="open = true" class="flex size-11 items-center justify-center rounded-xl border-[1.5px] border-line" aria-label="Buka menu"><x-icon name="menu" /></button>
                <p class="truncate text-sm font-bold">Panel petugas · {{ \App\Models\Setting::get('village_name') }}</p>
            </header>
            <main id="isi" class="px-4 pt-6 pb-10 lg:px-8 lg:pt-7">
                @if ($title && $kepala)
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            @if ($eyebrow)
                                <p class="mb-1 font-mono text-sm text-muted">{{ $eyebrow }}</p>
                            @endif
                            <h1 class="text-[30px] leading-tight font-extrabold tracking-[-0.025em]">{{ $title }}</h1>
                            @if ($subtitle)
                                <p class="mt-1 text-[15px] text-muted">{{ $subtitle }}</p>
                            @endif
                        </div>
                        {{ $aksi ?? '' }}
                    </div>
                @endif
                @if (session()->hasAny(['success', 'error', 'warning', 'temporary_password']) || $errors->any())
                    <div class="mt-4"><x-flash /></div>
                @endif
                <div @class(['mt-5' => $title && $kepala])>{{ $slot }}</div>
            </main>
        </div>
    </div>
</x-layouts.base>
