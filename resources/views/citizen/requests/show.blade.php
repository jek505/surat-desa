@php
    use App\Enums\RequestStatus;
    use App\Models\Setting;
    use App\Services\DocumentRenderer;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Str;

    $r = $letterRequest;
    $d = $r->data ?? [];
    $s = $r->status;
    $closed = in_array($s, [RequestStatus::Rejected, RequestStatus::Cancelled, RequestStatus::Expired], true);
    $judul = Str::after($r->letterType->name, 'Surat ');

    $rows = [
        'Nama' => $r->subject_name,
        'NIK' => $r->maskedNik(),
        'Tempat, tgl lahir' => trim(($d['birth_place'] ?? '').(! empty($d['birth_date']) ? ', '.Carbon::parse($d['birth_date'])->translatedFormat('j F Y') : ''), ', '),
        'Alamat' => $d['address'] ?? '',
    ];
    foreach ($r->letterType->fields as $field) {
        $rows[$field->label] = $d['fields'][$field->key] ?? '';
    }
    $rows['Keperluan'] = $d['purpose'] ?? '';

    $renderer = app(DocumentRenderer::class);
    $templateBlocks = $r->isPurged() ? [] : $renderer->previewBlocks($r->version ?? $r->letterType->currentVersion);
    $previewValues = $r->isPurged() ? [] : array_merge($renderer->values($r), ['nik' => $r->maskedNik()]);
@endphp

@if (session('terkirim'))
    {{-- Mockup "3 · Pengajuan terkirim" --}}
    <x-layouts.warga title="Pengajuan terkirim" :padat="true">
        <div class="relative flex flex-1 flex-col overflow-hidden">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0">
                <span class="kertas absolute top-[60px] left-[15%] h-3.5 w-2.5 bg-kuning opacity-0"></span>
                <span class="kertas j2 absolute top-10 left-[36%] size-2 rounded-full bg-stempel opacity-0"></span>
                <span class="kertas j3 absolute top-[50px] left-[64%] h-1.5 w-3 bg-brand-500 opacity-0"></span>
                <span class="kertas j4 absolute top-[70px] left-[80%] h-3 w-2 bg-kuning opacity-0"></span>
                <span class="kertas j5 absolute top-[30px] left-[51%] size-2.5 bg-stempel opacity-0"></span>
            </div>

            <div class="flex flex-1 flex-col items-center px-6 pt-12 pb-6 text-center">
                <div class="relative h-[190px] w-[220px]">
                    <div class="terbang h-[190px] w-[220px]"><x-pati pose="kirim" /></div>
                    <svg aria-hidden="true" viewBox="0 0 80 80" class="absolute -right-1 bottom-1 size-16">
                        <circle cx="40" cy="40" r="36" fill="#FFFFFF" />
                        <circle class="cincin-gores" cx="40" cy="40" r="36" fill="none" stroke="var(--color-brand-700)" stroke-width="4" />
                        <path class="centang-gores" d="M24 41 L35 52 L57 29" fill="none" stroke="var(--color-brand-700)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>

                <h1 class="muncul-tunda m2 mt-5 text-[28px] font-extrabold tracking-[-0.02em]">Pengajuan terkirim</h1>
                <p class="muncul-tunda m2 mt-2 max-w-[300px] text-base leading-[1.55] text-muted">Pati sudah mengantarkannya ke petugas desa. Anda tidak perlu datang sampai suratnya siap.</p>

                <div class="muncul-tunda m3 mt-[22px] flex w-full items-center justify-between gap-3 rounded-[14px] border-[1.5px] border-line bg-white px-4 py-3.5" x-data="salin(@js($r->code))">
                    <span class="shrink-0 text-left">
                        <span class="block text-[13px] text-muted">Kode pengajuan</span>
                        <button type="button" @click="copy()" class="font-mono text-[22px] font-bold whitespace-nowrap" :aria-label="done ? 'Kode tersalin' : 'Salin kode {{ $r->code }}'">{{ $r->code }}</button>
                    </span>
                    <span class="text-right text-[13px] text-muted">{{ $judul }}</span>
                </div>

                <ol class="muncul-tunda m4 mt-[22px] flex w-full list-none flex-col p-0 text-left">
                    <li class="flex gap-3">
                        <span class="flex flex-col items-center"><span class="size-3.5 rounded-full bg-brand-700 shadow-[0_0_0_4px_var(--color-brand-200)]"></span><span class="min-h-[22px] w-0.5 flex-1 bg-line"></span></span>
                        <span class="pb-3"><strong class="text-[15px]">Diperiksa petugas</strong><span class="block text-[13px] text-muted">Berikutnya. Bila ada yang kurang, Anda diminta memperbaiki.</span></span>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex flex-col items-center"><span class="size-3.5 rounded-full border-2 border-[#9AA59F]"></span><span class="min-h-[18px] w-0.5 flex-1 bg-line"></span></span>
                        <span class="pb-3 text-[15px] text-muted">Disetujui, nomor surat keluar</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex flex-col items-center"><span class="size-3.5 rounded-full border-2 border-[#9AA59F]"></span><span class="min-h-[18px] w-0.5 flex-1 bg-line"></span></span>
                        <span class="pb-3 text-[15px] text-muted">Ditandatangani Kepala Desa</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="size-3.5 flex-none rounded-full border-2 border-stempel"></span>
                        <span class="text-[15px] font-semibold text-stempel">Siap diambil di kantor desa</span>
                    </li>
                </ol>
            </div>

            <div class="flex flex-col gap-2 px-6 pb-7">
                <a href="{{ route('citizen.dashboard') }}" class="tekan flex min-h-14 items-center justify-center rounded-[14px] bg-brand-700 text-base font-bold text-white no-underline hover:bg-brand-800 hover:text-white">Kembali ke beranda</a>
                <a href="{{ route('citizen.requests.show', $r) }}" class="flex min-h-11 items-center justify-center text-sm font-semibold text-brand-700 hover:text-ink">Lihat detail pengajuan</a>
            </div>
        </div>
    </x-layouts.warga>
@else
    {{-- Mockup "Detail + pratinjau" --}}
    <x-layouts.warga :title="$r->letterType->name">
        <x-slot:kepala>
            <header class="border-b-[1.5px] border-line bg-white">
                <div class="mx-auto max-w-[560px] px-[18px] py-3.5">
                    <a href="{{ route('citizen.dashboard') }}" class="inline-flex min-h-8 items-center gap-1.5 text-sm font-semibold text-brand-700 no-underline hover:text-ink">
                        <x-icon name="arrow-left" class="size-4" stroke-width="2.2" />Beranda
                    </a>
                    <h1 class="mt-1.5 text-[21px] font-extrabold tracking-[-0.02em]">{{ $judul }}</h1>
                    @if ($r->relationship->value !== 'self')
                        <p class="text-[13px] text-muted">untuk {{ $r->subject_name }} · {{ Str::lower($r->relationship->label()) }}</p>
                    @endif
                    <div class="mt-1.5 flex flex-wrap items-center gap-2.5" x-data="salin(@js($r->code))">
                        <button type="button" @click="copy()" class="font-mono text-[15px] font-bold" title="Salin kode">{{ $r->code }}</button>
                        <span x-show="done" x-cloak class="text-xs font-semibold text-brand-700">Tersalin</span>
                        <x-status-badge :status="$s" />
                    </div>
                </div>
            </header>
        </x-slot:kepala>

        @if ($s === RequestStatus::NeedsRevision)
            <section class="rounded-2xl bg-kuning-50 p-4 text-kuning-900">
                <p class="flex items-center gap-2 text-[15px] font-extrabold"><x-icon name="edit" class="size-4" stroke-width="2" /> Catatan petugas</p>
                <p class="mt-1.5 text-sm leading-normal whitespace-pre-line text-[#3D3300]">{{ $r->revision_note }}</p>
                @if ($r->expires_at)
                    <p class="mt-2 text-[13px]">Perbaiki sebelum {{ $r->expires_at->translatedFormat('l, j F Y H.i') }}, atau pengajuan kedaluwarsa.</p>
                @endif
                <a href="{{ route('citizen.requests.edit', $r) }}" class="tekan mt-3 flex min-h-12 items-center justify-center gap-2 rounded-xl bg-brand-700 text-[15px] font-bold text-white no-underline hover:bg-brand-800 hover:text-white">Perbaiki sekarang <x-icon name="arrow-right" class="size-4" stroke-width="2.2" /></a>
            </section>
        @elseif ($s === RequestStatus::Rejected)
            <section class="rounded-2xl bg-bahaya-50 p-4 text-bahaya-800">
                <p class="text-[15px] font-extrabold">Alasan penolakan</p>
                <p class="mt-1 text-sm whitespace-pre-line">{{ $r->rejection_reason }}</p>
            </section>
        @elseif ($s === RequestStatus::Ready)
            <section aria-label="Cara mengambil" class="relative overflow-hidden rounded-[18px] border-2 border-ink bg-white p-[18px]">
                <svg class="cap pointer-events-none absolute -top-3.5 -right-3.5 size-[104px] opacity-85" aria-hidden="true" viewBox="0 0 120 120" style="transform: rotate(-12deg)">
                    <circle cx="60" cy="60" r="54" fill="none" stroke="var(--color-stempel)" stroke-width="3" />
                    <circle cx="60" cy="60" r="40" fill="none" stroke="var(--color-stempel)" stroke-width="1.5" />
                    <path d="M44 60 L55 71 L77 49" stroke="var(--color-stempel)" stroke-width="6" fill="none" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <p class="font-mono text-[13px] font-bold tracking-[0.06em] text-stempel uppercase">Siap diambil</p>
                <ul class="mt-3 max-w-[85%] space-y-2 text-sm text-muted">
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-700" stroke-width="2" /><span>Sebutkan kode <strong class="kode whitespace-nowrap text-ink">{{ $r->code }}</strong> kepada petugas.</span></li>
                    <li class="flex gap-2"><x-icon name="users" class="size-4 shrink-0 text-brand-700" stroke-width="2" />Boleh diambilkan anggota keluarga.</li>
                    <li class="flex gap-2"><x-icon name="clock" class="size-4 shrink-0 text-brand-700" stroke-width="2" />{{ Setting::get('service_hours') }}</li>
                    <li class="flex gap-2"><x-icon name="pin" class="size-4 shrink-0 text-brand-700" stroke-width="2" />{{ Setting::get('village_address') }}</li>
                </ul>
            </section>
        @endif

        @if ($s === RequestStatus::Completed)
            <x-warga.survei :request="$r" />
        @endif

        @unless ($r->isPurged() || $closed)
            <section aria-label="Pratinjau surat" class="rounded-2xl border-[1.5px] border-line bg-white p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[15px] font-extrabold">Pratinjau</h2>
                    <span class="text-xs text-muted">Tidak bisa diunduh</span>
                </div>
                <x-surat-draf class="mt-2.5" :title="$r->letterType->name" :rows="$rows" :blocks="$templateBlocks" :values="$previewValues" />
                <p class="mt-2 text-[13px] text-muted">{{ $s->isNumbered() ? 'Nomor surat tercantum pada surat yang dicetak petugas.' : 'Nomor surat muncul setelah disetujui.' }}</p>
                @if (DocumentRenderer::isAvailable())
                    <div class="mt-3"><x-letter-preview :src="route('citizen.requests.preview', $r)" /></div>
                @endif
            </section>
        @endunless

        <section aria-label="Riwayat" class="rounded-2xl border-[1.5px] border-line bg-white p-4">
            <h2 class="mb-3 text-[15px] font-extrabold">Riwayat</h2>
            @if ($closed)
                <ol class="m-0 list-none p-0">
                    @foreach ($r->histories->sortBy('created_at') as $h)
                        <li class="flex gap-3">
                            <span class="flex flex-col items-center">
                                <span @class(['size-3.5 flex-none rounded-full border-2', 'border-bahaya bg-bahaya' => $loop->last, 'border-brand-700 bg-brand-700' => ! $loop->last])></span>
                                <span @class(['min-h-4 w-0.5 flex-1', 'bg-transparent' => $loop->last, 'bg-brand-700' => ! $loop->last])></span>
                            </span>
                            <span class="-mt-[3px] pb-3">
                                <span @class(['block text-[15px]', 'font-bold' => $loop->last, 'font-medium' => ! $loop->last])>{{ $h->to_status === RequestStatus::Submitted ? 'Diajukan' : ($h->to_status === RequestStatus::NeedsRevision ? 'Perlu perbaikan' : $h->to_status->label()) }}</span>
                                <span class="block text-[13px] text-muted">{{ $h->created_at->translatedFormat('j M Y, H.i') }}</span>
                                @if ($h->note && ! str_starts_with($h->note, 'Nomor surat'))
                                    <span class="mt-0.5 block text-[13px] text-muted">{{ $h->note }}</span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ol>
            @else
                <x-riwayat :request="$r" />
            @endif
        </section>

        @if ($r->isPurged())
            <p class="rounded-xl bg-white px-4 py-3 text-sm text-muted">Data isian sudah dihapus otomatis sesuai masa simpan data.</p>
        @elseif ($r->attachments->isNotEmpty())
            <p class="flex items-center gap-2 rounded-xl border-[1.5px] border-line bg-white px-4 py-3 text-sm"><x-icon name="paperclip" class="size-4 shrink-0 text-brand-700" />Berkas: {{ $r->attachments->pluck('name')->join(', ') }}</p>
        @endif

        @if ($s->canBeCancelledByCitizen())
            <form method="POST" action="{{ route('citizen.requests.cancel', $r) }}" x-data="{ yakin: false }" class="flex flex-col gap-2">
                @csrf
                <button type="button" x-show="! yakin" @click="yakin = true" class="tekan min-h-12 rounded-xl border-[1.5px] border-bahaya bg-white text-[15px] font-bold text-bahaya-800 hover:bg-bahaya-50">Batalkan pengajuan</button>
                <div x-show="yakin" x-cloak class="buka rounded-xl border-[1.5px] border-bahaya bg-bahaya-50 p-3.5">
                    <p class="text-sm font-bold text-bahaya-800">Yakin membatalkan pengajuan ini?</p>
                    <p class="mt-0.5 text-[13px] text-bahaya-800">Pengajuan yang dibatalkan tidak bisa diaktifkan lagi.</p>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <button type="button" @click="yakin = false" class="min-h-11 rounded-[10px] border-[1.5px] border-line bg-white text-sm font-bold">Tidak jadi</button>
                        <button class="min-h-11 rounded-[10px] bg-bahaya text-sm font-bold text-white hover:bg-bahaya-800">Ya, batalkan</button>
                    </div>
                </div>
                <p x-show="! yakin" class="text-center text-[13px] text-muted">Bisa dibatalkan selama belum disetujui.</p>
            </form>
        @elseif (! $r->isPurged() && $s->isFinal())
            <a href="{{ route('citizen.requests.create', ['type' => $r->letterType, 'dari' => $r->code]) }}" class="tekan flex min-h-12 items-center justify-center rounded-xl border-[1.5px] border-brand-700 bg-white text-[15px] font-bold text-brand-700 no-underline hover:bg-brand-50">Ajukan lagi dengan data ini</a>
        @endif
    </x-layouts.warga>
@endif
