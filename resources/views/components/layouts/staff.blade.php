@props(['title' => null])
@php
    use App\Enums\Role;
    $user = auth()->user();
    $pendingAccounts = \App\Models\User::query()->where('role', 'warga')->where('status', 'pending')->count();
    $pendingRequests = \App\Models\LetterRequest::query()->where('status', 'submitted')->count();
    $toSign = \App\Models\LetterRequest::query()->whereIn('status', ['approved', 'awaiting_signature'])->count();
    $menu = [
        ['Ringkasan', [
            ['staff.dashboard', 'Dasbor', 'staff.dashboard', null, null],
        ]],
        ['Layanan', [
            ['staff.requests.index', 'Pengajuan', 'staff.requests.*', $pendingRequests, [Role::Admin, Role::Operator, Role::Kades]],
            ['staff.signatures.index', 'Antrean TTD & ambil', 'staff.signatures.*', $toSign, null],
            ['staff.citizens.index', 'Akun warga', 'staff.citizens.*', $pendingAccounts, [Role::Admin, Role::Operator]],
            ['staff.agenda.index', 'Buku agenda', 'staff.agenda.*', null, null],
            ['staff.announcements.index', 'Pengumuman', 'staff.announcements.*', null, [Role::Admin, Role::Operator]],
        ]],
        ['Pengaturan', [
            ['staff.letter-types.index', 'Jenis surat & template', 'staff.letter-types.*', null, [Role::Admin]],
            ['staff.signatories.index', 'Penandatangan', 'staff.signatories.*', null, [Role::Admin]],
            ['staff.users.index', 'Akun staf', 'staff.users.*', null, [Role::Admin]],
            ['staff.settings.edit', 'Pengaturan desa', 'staff.settings.*', null, [Role::Admin]],
            ['staff.logs', 'Log aktivitas', 'staff.logs', null, [Role::Admin]],
        ]],
    ];
@endphp
<x-layouts.base :title="$title" class="min-h-screen bg-page font-sans text-slate-900 antialiased">
    <div x-data="{ open: false }" class="lg:flex">
        <aside :class="open ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 w-64 transform overflow-y-auto bg-gradient-to-b from-brand-900 to-brand-800 text-brand-50 transition lg:sticky lg:top-0 lg:h-screen lg:shrink-0 lg:translate-x-0">
            <div class="flex items-center gap-3 border-b border-white/10 px-5 py-4">
                <span class="flex size-9 items-center justify-center rounded-lg bg-white/15 text-lg font-bold">✉</span>
                <div class="leading-tight">
                    <p class="text-sm font-semibold">Panel Petugas</p>
                    <p class="text-xs text-brand-200">{{ \App\Models\Setting::get('village_name') }}</p>
                </div>
            </div>
            <nav class="space-y-6 px-3 py-5 text-sm">
                @foreach ($menu as [$group, $items])
                    @php $visible = collect($items)->filter(fn ($i) => $i[4] === null || in_array($user->role, $i[4], true)); @endphp
                    @if ($visible->isNotEmpty())
                        <div>
                            <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-brand-300">{{ $group }}</p>
                            @foreach ($visible as [$route, $label, $pattern, $count])
                                <a href="{{ route($route) }}" class="flex items-center justify-between rounded-lg px-3 py-2 {{ request()->routeIs($pattern) ? 'bg-white/15 font-semibold text-white' : 'text-brand-100 hover:bg-white/10' }}">
                                    <span>{{ $label }}</span>
                                    @if ($count)
                                        <span class="rounded-full bg-amber-400 px-2 py-0.5 text-xs font-bold text-amber-950">{{ $count }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </nav>
        </aside>
        <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-20 flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-3 lg:px-8">
                <div class="flex items-center gap-3">
                    <button @click="open = true" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm lg:hidden" aria-label="Buka menu">☰</button>
                    <h1 class="text-base font-semibold text-slate-800 lg:text-lg">{{ $title }}</h1>
                </div>
                <div class="flex items-center gap-3 text-sm">
                    <span class="hidden text-right leading-tight sm:block">
                        <span class="block font-medium">{{ $user->name }}</span>
                        <span class="block text-xs text-slate-500">{{ $user->role->label() }}</span>
                    </span>
                    <a href="{{ route('password.edit') }}" class="btn-secondary btn-sm">Kata sandi</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn-secondary btn-sm">Keluar</button>
                    </form>
                </div>
            </header>
            <main class="px-4 py-6 lg:px-8">
                <x-flash />
                <div class="mt-4">{{ $slot }}</div>
            </main>
        </div>
    </div>
</x-layouts.base>
