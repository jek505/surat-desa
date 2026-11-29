@php
    use App\Enums\RequestStatus;
    use App\Enums\Role;
    $canManage = auth()->user()->hasRole(Role::Admin, Role::Operator);
    $tiles = [
        ['Pengajuan baru', $counts[RequestStatus::Submitted->value] ?? 0, 'perlu diperiksa', route('staff.requests.index', ['status' => 'submitted']), 'text-ink'],
        ['Menunggu tanda tangan', ($counts[RequestStatus::Approved->value] ?? 0) + ($counts[RequestStatus::AwaitingSignature->value] ?? 0), 'sudah bernomor', route('staff.signatures.index'), 'text-ink'],
        ['Siap diambil', $counts[RequestStatus::Ready->value] ?? 0, 'menunggu warga', route('staff.signatures.index'), 'text-ink'],
        ['Akun menunggu aktivasi', $pendingAccounts, 'perlu dicek', $canManage ? route('staff.citizens.index') : null, 'text-ink'],
    ];
    $trend = $charts['trend'];
    $perType = $charts['perType'];
@endphp
<x-layouts.staff title="Dasbor">
    <h2 class="text-xs font-semibold uppercase tracking-wide text-muted">Pekerjaan saat ini</h2>
    <div class="mt-2 grid grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach ($tiles as [$label, $value, $hint, $url, $color])
            <a @if ($url) href="{{ $url }}" @endif class="card block p-4 {{ $url ? 'hover:border-brand-700' : '' }}">
                <p class="text-sm text-muted">{{ $label }}</p>
                <p class="kode mt-1 text-[34px] leading-tight {{ $color }}">{{ $value }}</p>
                <p class="text-xs text-line-strong">{{ $hint }}</p>
            </a>
        @endforeach
    </div>

    <h2 class="mt-6 text-xs font-semibold uppercase tracking-wide text-muted">Kinerja layanan</h2>
    <div class="mt-2 grid gap-3 sm:grid-cols-2">
        <div class="card p-4">
            <p class="text-sm text-muted">Surat terbit bulan ini</p>
            <p class="mt-1 flex items-baseline gap-2">
                <span class="kode text-[34px] leading-tight text-ink">{{ $kpi['issued_this_month'] }}</span>
                @php $delta = $kpi['issued_delta']; @endphp
                <span class="text-sm font-medium {{ $delta > 0 ? 'text-ink' : ($delta < 0 ? 'text-bahaya' : 'text-muted') }}">
                    {{ $delta > 0 ? '▲ '.$delta : ($delta < 0 ? '▼ '.abs($delta) : '= 0') }} dari bulan lalu
                </span>
            </p>
        </div>
        <div class="card p-4">
            <p class="text-sm text-muted">Rata-rata lama proses</p>
            <p class="mt-1 flex items-baseline gap-2">
                <span class="kode text-[34px] leading-tight text-ink">{{ $kpi['avg_days'] ?? '–' }}</span>
                <span class="text-sm text-muted">{{ $kpi['avg_days'] !== null ? 'hari' : '' }}</span>
            </p>
            <p class="text-xs text-line-strong">Dari pengajuan masuk sampai ditandatangani, {{ $kpi['avg_sample'] }} surat dalam 90 hari terakhir</p>
        </div>
    </div>

    @if ($notPickedUp->isNotEmpty())
        <div class="mt-6 rounded-xl border border-kuning/50 bg-kuning-50 p-5">
            <h2 class="font-semibold text-kuning-900">Pengingat: surat belum diambil lebih dari {{ $reminderDays }} hari</h2>
            <ul class="mt-2 space-y-2 text-sm text-kuning-900">
                @foreach ($notPickedUp as $r)
                    <li class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('staff.requests.show', $r) }}" class="font-mono underline">{{ $r->code }}</a>
                        <span>· {{ $r->letterType->name }} · {{ $r->subject_name }}</span>
                        @if ($r->user)
                            <a href="{{ $r->whatsappUrl() }}" target="_blank" rel="noopener" class="btn-wa btn-sm"><x-icon-wa /> Ingatkan</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="mt-6 card p-5">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="font-semibold">Pengajuan masuk dan surat terbit</h2>
                <p class="text-xs text-muted">Per bulan, 12 bulan terakhir</p>
            </div>
        </div>
        <div class="relative mt-4 h-72"><canvas data-chart="trend" role="img" aria-label="Grafik garis pengajuan masuk dan surat terbit per bulan"></canvas></div>
        <details class="mt-3 text-sm">
            <summary class="cursor-pointer text-muted hover:text-ink">Lihat sebagai tabel</summary>
            <div class="mt-2 overflow-x-auto">
                <table class="table-base">
                    <thead><tr><th>Bulan</th>@foreach ($trend['labels'] as $l)<th class="text-right">{{ $l }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-line">
                        <tr><td class="whitespace-nowrap font-medium">Pengajuan masuk</td>@foreach ($trend['submitted'] as $v)<td class="text-right tabular-nums">{{ $v }}</td>@endforeach</tr>
                        <tr><td class="whitespace-nowrap font-medium">Surat terbit</td>@foreach ($trend['issued'] as $v)<td class="text-right tabular-nums">{{ $v }}</td>@endforeach</tr>
                    </tbody>
                </table>
            </div>
        </details>
    </section>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="card p-5">
            <h2 class="font-semibold">Surat terbit per jenis</h2>
            <p class="text-xs text-muted">Sepanjang {{ now()->year }}, terbanyak di atas</p>
            @if (empty($perType['values']))
                <x-empty>Belum ada surat terbit tahun ini.</x-empty>
            @else
                <div class="relative mt-4" style="height: {{ max(160, count($perType['values']) * 44 + 40) }}px">
                    <canvas data-chart="per-type" role="img" aria-label="Grafik batang jumlah surat terbit per jenis surat"></canvas>
                </div>
                <details class="mt-3 text-sm">
                    <summary class="cursor-pointer text-muted hover:text-ink">Lihat sebagai tabel</summary>
                    <table class="table-base mt-2">
                        <thead><tr><th>Jenis surat</th><th class="text-right">Jumlah</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($perType['labels'] as $i => $label)
                                <tr><td>{{ $label }}</td><td class="text-right tabular-nums">{{ $perType['values'][$i] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </details>
            @endif
        </section>

        <section class="card">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <div>
                    <h2 class="font-semibold">Antrean pemeriksaan terlama</h2>
                    <p class="text-xs text-muted">Pengajuan yang paling lama menunggu</p>
                </div>
                <a href="{{ route('staff.requests.index') }}" class="link text-sm">Semua →</a>
            </div>
            <ul class="divide-y divide-line">
                @forelse ($latest as $r)
                    <li>
                        <a href="{{ route('staff.requests.show', $r) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-page">
                            <div>
                                <p class="font-medium text-brand-700">{{ $r->subject_name }}</p>
                                <p class="text-xs text-muted">{{ $r->letterType->name }} · {{ $r->code }}</p>
                            </div>
                            <span class="whitespace-nowrap text-xs text-muted">{{ $r->created_at->diffForHumans() }}</span>
                        </a>
                    </li>
                @empty
                    <li><x-empty>Tidak ada pengajuan yang menunggu.</x-empty></li>
                @endforelse
            </ul>
        </section>
    </div>

    <script type="application/json" id="chart-data">@json($charts)</script>
</x-layouts.staff>
