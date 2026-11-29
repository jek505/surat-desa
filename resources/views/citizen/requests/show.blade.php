@php
    use App\Enums\RequestStatus;
    use App\Models\Setting;
    $r = $letterRequest;
    $d = $r->data ?? [];
    $s = $r->status;
    $closed = in_array($s, [RequestStatus::Rejected, RequestStatus::Cancelled, RequestStatus::Expired], true);
@endphp
<x-layouts.app :title="$r->letterType->name" :back="route('citizen.dashboard')">
    <a href="{{ route('citizen.dashboard') }}" class="link hidden items-center gap-1 text-sm sm:inline-flex"><x-icon name="arrow-left" class="size-4" /> Beranda</a>

    <header class="sm:mt-3">
        <h1 class="text-2xl font-extrabold leading-tight tracking-tight">{{ $r->letterType->name }}</h1>
        <p class="mt-1 text-sm text-muted">untuk {{ $r->subject_name }} · {{ $r->relationship->label() }}</p>
        <div class="mt-3 flex flex-wrap items-center gap-2.5" x-data="salin(@js($r->code))">
            <span class="kode text-lg">{{ $r->code }}</span>
            <button type="button" @click="copy()" class="inline-flex min-h-9 items-center gap-1 rounded-lg border-[1.5px] border-line px-2.5 text-xs font-bold text-muted hover:border-brand-700 hover:text-brand-700">
                <x-icon name="copy" class="size-3.5" x-show="! done" /><x-icon name="check" class="size-3.5" x-show="done" x-cloak />
                <span x-text="done ? 'Tersalin' : 'Salin'">Salin</span>
            </button>
            <x-status-badge :status="$s" />
        </div>
        <p class="mt-2 text-sm text-muted">{{ $s->description() }}</p>
    </header>

    @if ($s === RequestStatus::NeedsRevision)
        <div class="mt-5 rounded-2xl border-l-4 border-kuning bg-kuning-50 p-4 text-sm text-kuning-900">
            <p class="flex items-center gap-2 font-bold"><x-icon name="edit" class="size-4" /> Catatan petugas</p>
            <p class="mt-1.5 whitespace-pre-line leading-relaxed">{{ $r->revision_note }}</p>
            <p class="mt-2 text-xs">Perbaiki sebelum {{ $r->expires_at?->translatedFormat('l, j F Y H:i') }}, atau pengajuan akan kedaluwarsa.</p>
            <a href="{{ route('citizen.requests.edit', $r) }}" class="btn-primary mt-3 w-full sm:w-auto">Perbaiki sekarang <x-icon name="arrow-right" class="size-4" /></a>
        </div>
    @elseif ($s === RequestStatus::Rejected)
        <div class="mt-5 rounded-2xl border-l-4 border-bahaya bg-bahaya-50 p-4 text-sm text-bahaya-800">
            <p class="font-bold">Alasan penolakan</p>
            <p class="mt-1 whitespace-pre-line">{{ $r->rejection_reason }}</p>
        </div>
    @elseif ($s === RequestStatus::Ready)
        <section class="relative mt-5 overflow-hidden rounded-[18px] border-2 border-ink bg-white p-5">
            <svg aria-hidden="true" viewBox="0 0 120 120" class="anim-stempel-sekali absolute -right-3.5 -top-3.5 size-26 -rotate-12 opacity-85">
                <circle cx="60" cy="60" r="54" fill="none" stroke="var(--color-stempel)" stroke-width="3" />
                <circle cx="60" cy="60" r="40" fill="none" stroke="var(--color-stempel)" stroke-width="1.5" />
                <path d="M44 60 L55 71 L77 49" stroke="var(--color-stempel)" stroke-width="6" fill="none" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <p class="eyebrow text-[13px] text-stempel">Siap diambil</p>
            <ul class="mt-3 max-w-[85%] space-y-2 text-sm">
                <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-700" /> <span>Sebutkan kode <strong class="kode whitespace-nowrap">{{ $r->code }}</strong> kepada petugas.</span></li>
                <li class="flex gap-2"><x-icon name="users" class="size-4 shrink-0 text-brand-700" /> Boleh diambilkan anggota keluarga.</li>
                <li class="flex gap-2"><x-icon name="clock" class="size-4 shrink-0 text-brand-700" /> {{ Setting::get('service_hours') }}</li>
                <li class="flex gap-2"><x-icon name="pin" class="size-4 shrink-0 text-brand-700" /> {{ Setting::get('village_address') }}</li>
            </ul>
        </section>
    @endif

    @if ($s->progressIndex() >= 0)
        <section class="mt-5 card p-5">
            <h2 class="mb-4 font-bold">Progres</h2>
            <x-timeline :status="$s" />
        </section>
    @endif

    @unless ($r->isPurged() || $closed)
        <section class="mt-4 card p-5">
            <div class="flex items-center justify-between gap-2"><h2 class="font-bold">Pratinjau surat</h2><span class="tag bg-page text-muted"><x-icon name="eye" class="size-3.5" /> Tidak bisa diunduh</span></div>
            <p class="mb-3 mt-0.5 text-sm text-muted">Periksa kebenaran data. Pratinjau ini bukan surat resmi.</p>
            <x-letter-preview :src="route('citizen.requests.preview', $r)" />
        </section>
    @endunless

    <section class="mt-4 card p-5">
        <h2 class="font-bold">Data yang diajukan</h2>
        @if ($r->isPurged())
            <p class="mt-2 text-sm text-muted">Data isian sudah dihapus otomatis sesuai masa simpan data.</p>
        @else
            <dl class="mt-3 divide-y divide-line text-sm">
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
                        <dt class="text-xs text-muted sm:text-sm">{{ $label }}</dt>
                        <dd class="mt-0.5 text-ink sm:mt-0">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </section>

    <section class="mt-4 card p-5">
        <h2 class="font-bold">Riwayat</h2>
        <ol class="mt-3 space-y-3 text-sm">
            @foreach ($r->histories->reverse() as $h)
                <li class="flex gap-3">
                    <span class="mt-1.5 size-2.5 shrink-0 rounded-full border-2 border-brand-700 bg-white"></span>
                    <div>
                        <p class="font-medium">{{ $h->to_status->label() }}</p>
                        <p class="text-xs text-muted">{{ $h->created_at->translatedFormat('j F Y, H:i') }}</p>
                        @if ($h->note && ! str_starts_with($h->note, 'Nomor surat'))
                            <p class="mt-0.5 text-muted">{{ $h->note }}</p>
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
                <button class="btn-ghost w-full text-bahaya">Batalkan pengajuan</button>
            </form>
        @endif
    </div>
</x-layouts.app>
