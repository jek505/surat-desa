{{-- Mockup "Dasbor admin" (juga dipakai Kepala Desa) --}}
@php
    use App\Enums\RequestStatus;
    use App\Enums\Role;
    $user = auth()->user();
    $canManage = $user->hasRole(Role::Admin, Role::Operator);
    $siap = $counts[RequestStatus::Ready->value] ?? 0;
    $tiles = [
        ['Pengajuan baru', $counts[RequestStatus::Submitted->value] ?? 0, $oldSubmitted ? $oldSubmitted.' menunggu lebih dari 2 hari' : 'perlu diperiksa', route('staff.requests.index', ['status' => 'submitted']), 'inbox'],
        ['Menunggu tanda tangan', ($counts[RequestStatus::Approved->value] ?? 0) + ($counts[RequestStatus::AwaitingSignature->value] ?? 0), 'sudah bernomor', route('staff.signatures.index'), 'edit'],
        ['Siap diambil', $siap, $notPickedUp->count() ? $notPickedUp->count().' lebih dari '.$reminderDays.' hari' : 'menunggu warga', route('staff.signatures.index', ['tab' => 'ambil']), 'check-circle'],
        ['Akun menunggu aktivasi', $pendingAccounts, 'perlu dicek', $canManage ? route('staff.citizens.index') : null, 'id-card'],
    ];
    $max = max(1, collect($trend)->max('n'));
    $maxType = max(1, collect($perType)->max('n'));
    $bulanIni = now()->translatedFormat('F');
@endphp
<x-layouts.staff title="Dasbor" :eyebrow="now()->translatedFormat('l, j F Y')">
    @if ($issue && $user->hasRole(Role::Admin))
        <x-staff.peringatan-sistem :issue="$issue" class="mb-7" />
    @endif

    <h2 class="text-[13px] font-bold tracking-[0.06em] text-muted uppercase">Pekerjaan saat ini</h2>
    <div class="mt-2.5 grid grid-cols-[repeat(auto-fit,minmax(190px,1fr))] gap-3">
        @foreach ($tiles as $i => [$label, $value, $hint, $url, $icon])
            <a @if ($url) href="{{ $url }}" @endif class="kartu-garis baris flex flex-col gap-1 rounded-[14px] border-[1.5px] border-line bg-white p-4 text-ink no-underline hover:text-ink" style="animation-delay: {{ $i * 50 }}ms">
                <span class="flex items-center gap-2 text-sm text-[#3B4740]"><x-icon :name="$icon" class="size-[18px] text-brand-700" stroke-width="2" />{{ $label }}</span>
                <span class="font-mono text-[34px] leading-[1.1] font-bold">{{ $value }}</span>
                <span class="text-[13px] text-muted">{{ $hint }}</span>
            </a>
        @endforeach
    </div>

    <div class="mt-6 flex flex-wrap gap-4">
        <section class="min-w-0 flex-[3_1_480px] rounded-2xl border-[1.5px] border-line bg-white p-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-base font-extrabold">Surat terbit per bulan</h2>
                <span class="text-[13px] text-muted">12 bulan terakhir</span>
            </div>
            @php $first = $trend[0]; $last = end($trend); @endphp
            <div role="img" aria-label="Grafik batang surat terbit per bulan, dari {{ $first['n'] }} di {{ $first['nama'] }} sampai {{ $last['n'] }} di {{ $last['nama'] }}"
                class="mt-[18px] flex h-[200px] items-end gap-2 border-b-[1.5px] border-ink px-1">
                @foreach ($trend as $i => $b)
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-1">
                        <span @class(['font-mono text-xs font-bold', 'text-ink' => $loop->last, 'text-muted' => ! $loop->last])>{{ $b['n'] }}</span>
                        <span @class(['batang w-full max-w-[34px] rounded-t', 'bg-brand-700' => $loop->last, 'bg-brand-300' => ! $loop->last])
                            style="height: {{ max(2, round($b['n'] / $max * 170)) }}px; animation-delay: {{ $i * 40 }}ms"></span>
                    </div>
                @endforeach
            </div>
            <div class="mt-1.5 flex gap-2 px-1" aria-hidden="true">
                @foreach ($trend as $b)<span class="flex-1 text-center text-[11px] text-muted">{{ $b['label'] }}</span>@endforeach
            </div>
        </section>

        <section class="min-w-0 flex-[2_1_320px] rounded-2xl border-[1.5px] border-line bg-white p-5">
            <h2 class="text-base font-extrabold">Per jenis surat, {{ $bulanIni }}</h2>
            <div class="mt-4 flex flex-col gap-3">
                @forelse ($perType as $j)
                    <div>
                        <div class="flex justify-between text-sm"><span>{{ $j['nama'] }}</span><span class="font-mono font-bold">{{ $j['n'] }}</span></div>
                        <div class="mt-1 h-2 overflow-hidden rounded bg-[#E8ECE9]"><div class="melebar h-full rounded bg-brand-700" style="width: {{ round($j['n'] / $maxType * 100) }}%"></div></div>
                    </div>
                @empty
                    <p class="text-sm text-muted">Belum ada surat terbit bulan ini.</p>
                @endforelse
            </div>
            <p class="mt-[18px] border-t border-[#E4E9E5] pt-3.5 text-sm text-[#3B4740]">
                Rata-rata proses:
                <strong class="font-mono text-lg text-ink">{{ $kpi['avg_days'] !== null ? str_replace('.', ',', $kpi['avg_days']).' hari' : '–' }}</strong>
                dari pengajuan masuk sampai ditandatangani.
            </p>
        </section>
    </div>
</x-layouts.staff>
