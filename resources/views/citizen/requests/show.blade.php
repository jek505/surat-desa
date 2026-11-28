@php
    use App\Enums\RequestStatus;
    $r = $letterRequest;
    $d = $r->data ?? [];
@endphp
<x-layouts.app :title="$r->letterType->name">
    <a href="{{ route('citizen.dashboard') }}" class="link text-sm">← Beranda</a>

    <div class="mt-2 card p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold">{{ $r->letterType->name }}</h1>
                <p class="text-sm text-slate-600">Untuk {{ $r->subject_name }} ({{ $r->relationship->label() }})</p>
            </div>
            <x-status-badge :status="$r->status" class="text-sm" />
        </div>
        <div class="mt-4 rounded-lg bg-slate-50 p-3 text-center">
            <p class="text-xs text-slate-500">Kode pengajuan</p>
            <p class="font-mono text-2xl font-bold tracking-wider">{{ $r->code }}</p>
        </div>
        @if ($r->status->progressIndex() >= 0)
            <div class="mt-5"><x-progress :status="$r->status" /></div>
        @endif
        <p class="mt-4 text-sm text-slate-700">{{ $r->status->description() }}</p>

        @if ($r->status === RequestStatus::NeedsRevision)
            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-semibold">Catatan petugas:</p>
                <p class="mt-1 whitespace-pre-line">{{ $r->revision_note }}</p>
                <p class="mt-2 text-xs">Perbaiki sebelum {{ $r->expires_at?->locale('id')->translatedFormat('l, j F Y H:i') }}, atau pengajuan akan kedaluwarsa.</p>
                <a href="{{ route('citizen.requests.edit', $r) }}" class="btn-warning mt-3">Perbaiki sekarang</a>
            </div>
        @elseif ($r->status === RequestStatus::Rejected)
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900">
                <p class="font-semibold">Alasan penolakan:</p>
                <p class="mt-1 whitespace-pre-line">{{ $r->rejection_reason }}</p>
            </div>
        @elseif ($r->status === RequestStatus::Ready)
            <div class="mt-4 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-900">
                <p class="font-semibold">Surat siap diambil di kantor desa.</p>
                <p class="mt-1">Sebutkan kode <strong>{{ $r->code }}</strong> kepada petugas. Surat boleh diambil oleh anggota keluarga.</p>
                <p class="mt-1">Jam layanan: {{ \App\Models\Setting::get('service_hours') }}</p>
            </div>
        @endif

        <div class="mt-5 flex flex-wrap gap-2">
            @if ($r->status->canBeCancelledByCitizen())
                <form method="POST" action="{{ route('citizen.requests.cancel', $r) }}" onsubmit="return confirm('Batalkan pengajuan ini?')">
                    @csrf
                    <button class="btn-secondary btn-sm text-red-700">Batalkan pengajuan</button>
                </form>
            @endif
            @unless ($r->isPurged())
                <a href="{{ route('citizen.requests.create', ['type' => $r->letterType, 'dari' => $r->code]) }}" class="btn-secondary btn-sm">Ajukan lagi dengan data ini</a>
            @endunless
        </div>
    </div>

    @unless ($r->isPurged() || in_array($r->status, [RequestStatus::Rejected, RequestStatus::Cancelled, RequestStatus::Expired], true))
        <div class="mt-4 card p-5" x-data="{ show: false }">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-semibold">Pratinjau surat</h2>
                    <p class="text-sm text-slate-500">Periksa kebenaran data. Pratinjau ini bukan surat resmi.</p>
                </div>
                <button type="button" @click="show = true" x-show="! show" class="btn-secondary btn-sm">Tampilkan</button>
            </div>
            <template x-if="show">
                <div class="mt-4 select-none overflow-hidden rounded-lg border border-slate-200" @contextmenu.prevent>
                    <img src="{{ route('citizen.requests.preview', $r) }}" alt="Pratinjau surat" class="pointer-events-none w-full" draggable="false">
                </div>
            </template>
            <p x-show="show" class="mt-2 text-xs text-slate-500">Memuat pratinjau dapat memerlukan beberapa detik.</p>
        </div>
    @endunless

    @unless ($r->isPurged())
        <div class="mt-4 card p-5">
            <h2 class="font-semibold">Data yang diajukan</h2>
            <dl class="mt-3 grid gap-x-4 gap-y-2 text-sm sm:grid-cols-[180px_1fr]">
                <dt class="text-slate-500">Nama</dt><dd>{{ $d['name'] ?? '' }}</dd>
                <dt class="text-slate-500">NIK</dt><dd>{{ $r->maskedNik() }}</dd>
                <dt class="text-slate-500">Tempat, tanggal lahir</dt><dd>{{ $d['birth_place'] ?? '' }}, {{ ! empty($d['birth_date']) ? \Illuminate\Support\Carbon::parse($d['birth_date'])->locale('id')->translatedFormat('j F Y') : '' }}</dd>
                <dt class="text-slate-500">Alamat</dt><dd>{{ $d['address'] ?? '' }}</dd>
                <dt class="text-slate-500">Keperluan</dt><dd>{{ $d['purpose'] ?? '' }}</dd>
                @foreach ($r->letterType->fields as $field)
                    <dt class="text-slate-500">{{ $field->label }}</dt><dd>{{ $d['fields'][$field->key] ?? '-' }}</dd>
                @endforeach
                @if ($r->attachments->isNotEmpty())
                    <dt class="text-slate-500">Berkas</dt><dd>{{ $r->attachments->pluck('name')->join(', ') }}</dd>
                @endif
            </dl>
        </div>
    @else
        <p class="mt-4 text-sm text-slate-500">Data isian pengajuan ini sudah dihapus otomatis sesuai masa simpan data.</p>
    @endunless

    <div class="mt-4 card p-5">
        <h2 class="font-semibold">Riwayat</h2>
        <ol class="mt-3 space-y-3 border-l-2 border-slate-200 pl-4 text-sm">
            @foreach ($r->histories->reverse() as $h)
                <li>
                    <p class="font-medium">{{ $h->to_status->label() }}</p>
                    <p class="text-xs text-slate-500">{{ $h->created_at->locale('id')->translatedFormat('j F Y, H:i') }}</p>
                    @if ($h->note && ! str_starts_with($h->note, 'Nomor surat'))
                        <p class="mt-0.5 text-slate-600">{{ $h->note }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</x-layouts.app>
