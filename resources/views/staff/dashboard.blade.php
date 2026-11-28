@php use App\Enums\RequestStatus; @endphp
<x-layouts.staff title="Dasbor">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Pengajuan baru', $counts[RequestStatus::Submitted->value] ?? 0, route('staff.requests.index', ['status' => 'submitted']), 'text-blue-700'],
            ['Menunggu tanda tangan', ($counts[RequestStatus::Approved->value] ?? 0) + ($counts[RequestStatus::AwaitingSignature->value] ?? 0), route('staff.signatures.index'), 'text-indigo-700'],
            ['Siap diambil', $counts[RequestStatus::Ready->value] ?? 0, route('staff.signatures.index'), 'text-green-700'],
            ['Akun menunggu aktivasi', $pendingAccounts, auth()->user()->hasRole(\App\Enums\Role::Admin, \App\Enums\Role::Operator) ? route('staff.citizens.index') : null, 'text-amber-700'],
        ] as [$label, $value, $url, $color])
            <a @if ($url) href="{{ $url }}" @endif class="card block p-5 {{ $url ? 'hover:border-brand-500' : '' }}">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-3xl font-bold {{ $color }}">{{ $value }}</p>
            </a>
        @endforeach
    </div>

    @if ($notPickedUp->isNotEmpty())
        <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5">
            <h2 class="font-semibold text-amber-900">Pengingat: surat belum diambil lebih dari {{ $reminderDays }} hari</h2>
            <ul class="mt-2 space-y-1 text-sm text-amber-900">
                @foreach ($notPickedUp as $r)
                    <li><a href="{{ route('staff.requests.show', $r) }}" class="underline">{{ $r->code }}</a> · {{ $r->letterType->name }} · {{ $r->subject_name }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="card">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold">Antrean pemeriksaan terlama</h2>
                <a href="{{ route('staff.requests.index') }}" class="link text-sm">Semua →</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($latest as $r)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <div>
                            <a href="{{ route('staff.requests.show', $r) }}" class="link">{{ $r->subject_name }}</a>
                            <p class="text-xs text-slate-500">{{ $r->letterType->name }} · {{ $r->code }}</p>
                        </div>
                        <span class="text-xs text-slate-500">{{ $r->created_at->locale('id')->diffForHumans() }}</span>
                    </li>
                @empty
                    <li><x-empty>Tidak ada pengajuan yang menunggu. 🎉</x-empty></li>
                @endforelse
            </ul>
        </section>
        <section class="card">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold">Statistik</h2>
                <p class="text-xs text-slate-500">{{ $lettersThisMonth }} surat terbit bulan ini</p>
            </div>
            <div class="space-y-3 px-5 py-4">
                @php $max = max(1, $perType->max('total') ?? 1); @endphp
                @forelse ($perType->sortByDesc('total') as $row)
                    <div>
                        <div class="flex justify-between text-sm"><span>{{ $row->letterType->name }}</span><span class="font-semibold">{{ $row->total }}</span></div>
                        <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-brand-500" style="width: {{ $row->total / $max * 100 }}%"></div></div>
                    </div>
                @empty
                    <x-empty>Belum ada surat terbit tahun ini.</x-empty>
                @endforelse
                <p class="pt-1 text-xs text-slate-500">Jumlah surat terbit per jenis sepanjang {{ now()->year }}.</p>
            </div>
        </section>
    </div>
</x-layouts.staff>
