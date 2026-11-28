@php
    use App\Enums\RequestStatus;
    $r = $letterRequest;
    $d = $r->data ?? [];
    $s = $r->status;
    $tone = match (true) {
        $s === RequestStatus::Ready, $s === RequestStatus::Completed => 'green',
        $s === RequestStatus::NeedsRevision => 'amber',
        in_array($s, [RequestStatus::Rejected, RequestStatus::Cancelled, RequestStatus::Expired], true) => 'red',
        default => 'brand',
    };
    $hero = [
        'green' => 'from-green-600 to-green-800',
        'amber' => 'from-amber-500 to-amber-700',
        'red' => 'from-slate-500 to-slate-700',
        'brand' => 'from-brand-500 to-brand-700',
    ][$tone];
@endphp
<x-layouts.app :title="$r->letterType->name" :back="route('citizen.dashboard')">
    <a href="{{ route('citizen.dashboard') }}" class="link hidden text-sm sm:inline">← Beranda</a>

    <section class="overflow-hidden rounded-2xl bg-gradient-to-br {{ $hero }} text-white shadow-sm sm:mt-2">
        <div class="p-5">
            <p class="text-sm text-white/80">{{ $r->letterType->name }}</p>
            <p class="mt-1 text-2xl font-bold">{{ $s->label() }}</p>
            <p class="mt-1 text-sm text-white/90">{{ $s->description() }}</p>
        </div>
        <div class="flex items-center justify-between gap-3 bg-black/15 px-5 py-3" x-data="{ copied: false }">
            <div>
                <p class="text-[11px] uppercase tracking-wide text-white/70">Kode pengajuan</p>
                <p class="font-mono text-xl font-bold tracking-wider">{{ $r->code }}</p>
            </div>
            <button type="button" @click="navigator.clipboard?.writeText('{{ $r->code }}'); copied = true; setTimeout(() => copied = false, 2000)"
                class="flex items-center gap-1.5 rounded-lg bg-white/20 px-3 py-2 text-xs font-semibold hover:bg-white/30">
                <x-icon name="copy" class="size-4" /><span x-text="copied ? 'Disalin' : 'Salin'"></span>
            </button>
        </div>
    </section>

    @if ($s === RequestStatus::NeedsRevision)
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">Catatan petugas</p>
            <p class="mt-1 whitespace-pre-line">{{ $r->revision_note }}</p>
            <p class="mt-2 text-xs">Perbaiki sebelum {{ $r->expires_at?->translatedFormat('l, j F Y H:i') }}, atau pengajuan akan kedaluwarsa.</p>
            <a href="{{ route('citizen.requests.edit', $r) }}" class="btn-warning mt-3 w-full sm:w-auto"><x-icon name="edit" class="size-4" /> Perbaiki sekarang</a>
        </div>
    @elseif ($s === RequestStatus::Rejected)
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
            <p class="font-semibold">Alasan penolakan</p>
            <p class="mt-1 whitespace-pre-line">{{ $r->rejection_reason }}</p>
        </div>
    @elseif ($s === RequestStatus::Ready)
        <div class="mt-4 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900">
            <p class="font-semibold">Ambil surat di kantor desa</p>
            <ul class="mt-2 space-y-1.5">
                <li class="flex gap-2"><x-icon name="check" class="size-4 shrink-0" /> Sebutkan kode <strong>{{ $r->code }}</strong> kepada petugas.</li>
                <li class="flex gap-2"><x-icon name="check" class="size-4 shrink-0" /> Boleh diwakilkan anggota keluarga.</li>
                <li class="flex gap-2"><x-icon name="clock" class="size-4 shrink-0" /> {{ \App\Models\Setting::get('service_hours') }}</li>
            </ul>
        </div>
    @endif

    @if ($s->progressIndex() >= 0)
        <section class="mt-4 card p-5">
            <h2 class="mb-4 font-semibold">Progres</h2>
            <x-timeline :status="$s" />
        </section>
    @endif

    @unless ($r->isPurged() || in_array($s, [RequestStatus::Rejected, RequestStatus::Cancelled, RequestStatus::Expired], true))
        <section class="mt-4 card p-5">
            <h2 class="font-semibold">Pratinjau surat</h2>
            <p class="mb-3 mt-0.5 text-sm text-slate-500">Periksa kebenaran data. Pratinjau ini bukan surat resmi.</p>
            <x-letter-preview :src="route('citizen.requests.preview', $r)" />
        </section>
    @endunless

    <section class="mt-4 card p-5">
        <h2 class="font-semibold">Data yang diajukan</h2>
        @if ($r->isPurged())
            <p class="mt-2 text-sm text-slate-500">Data isian sudah dihapus otomatis sesuai masa simpan data.</p>
        @else
            <dl class="mt-3 divide-y divide-slate-100 text-sm">
                @php
                    $rows = [
                        'Untuk' => $r->subject_name.' ('.$r->relationship->label().')',
                        'NIK' => $r->maskedNik(),
                        'Tempat, tgl lahir' => ($d['birth_place'] ?? '').(! empty($d['birth_date']) ? ', '.\Illuminate\Support\Carbon::parse($d['birth_date'])->translatedFormat('j F Y') : ''),
                        'Alamat' => $d['address'] ?? '',
                        'Keperluan' => $d['purpose'] ?? '',
                    ];
                    foreach ($r->letterType->fields as $field) {
                        $rows[$field->label] = $d['fields'][$field->key] ?? '-';
                    }
                    if ($r->attachments->isNotEmpty()) {
                        $rows['Berkas'] = $r->attachments->pluck('name')->join(', ');
                    }
                @endphp
                @foreach ($rows as $label => $value)
                    <div class="py-2.5 sm:grid sm:grid-cols-[160px_1fr] sm:gap-4">
                        <dt class="text-xs text-slate-500 sm:text-sm">{{ $label }}</dt>
                        <dd class="mt-0.5 text-slate-900 sm:mt-0">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </section>

    <section class="mt-4 card p-5">
        <h2 class="font-semibold">Riwayat</h2>
        <ol class="mt-3 space-y-3 text-sm">
            @foreach ($r->histories->reverse() as $h)
                <li class="flex gap-3">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full bg-slate-300"></span>
                    <div>
                        <p class="font-medium">{{ $h->to_status->label() }}</p>
                        <p class="text-xs text-slate-500">{{ $h->created_at->translatedFormat('j F Y, H:i') }}</p>
                        @if ($h->note && ! str_starts_with($h->note, 'Nomor surat'))
                            <p class="mt-0.5 text-slate-600">{{ $h->note }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    <div class="mt-4 grid gap-2 sm:flex">
        @unless ($r->isPurged())
            <a href="{{ route('citizen.requests.create', ['type' => $r->letterType, 'dari' => $r->code]) }}" class="btn-secondary">Ajukan lagi dengan data ini</a>
        @endunless
        @if ($s->canBeCancelledByCitizen())
            <form method="POST" action="{{ route('citizen.requests.cancel', $r) }}" onsubmit="return confirm('Batalkan pengajuan ini?')">
                @csrf
                <button class="btn-secondary w-full text-red-700">Batalkan pengajuan</button>
            </form>
        @endif
    </div>
</x-layouts.app>
