@php
    use App\Enums\RequestStatus;
    use App\Models\Setting;
    use App\Support\Phone;

    $items = $requests->getCollection();
    $ready = $items->filter(fn ($r) => $r->status === RequestStatus::Ready)->values();
    $revision = $items->filter(fn ($r) => $r->status === RequestStatus::NeedsRevision)->values();
    $others = $items->reject(fn ($r) => in_array($r->status, [RequestStatus::Ready, RequestStatus::NeedsRevision], true));
    $active = $others->reject(fn ($r) => $r->status->isFinal());
    $finished = $others->filter(fn ($r) => $r->status->isFinal());
    $firstName = \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name;

    $summary = collect([
        $ready->count() ? $ready->count().' surat siap diambil' : null,
        $revision->count() ? $revision->count().' perlu diperbaiki' : null,
    ])->filter()->join(', ');
    if ($summary === '') {
        $summary = $active->isNotEmpty() ? 'Pengajuan Anda sedang diproses petugas.' : 'Mau mengurus surat apa hari ini?';
    } else {
        $summary = ucfirst($summary).'.';
    }
@endphp
<x-layouts.app title="Beranda">
    @if (! $user->isActive())
        {{-- Menunggu aktivasi --}}
        <div class="mx-auto max-w-md text-center">
            <div class="mx-auto w-44"><x-pati pose="tidur" /></div>
            <p class="eyebrow mt-2 text-[13px] text-kuning-900">Akun menunggu aktivasi</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight">Akun Anda sedang diperiksa</h1>
            <p class="mt-2 text-muted">Petugas desa mencocokkan nama dan NIK Anda. Setelah aktif, Anda bisa langsung mengajukan surat.</p>

            <ol class="card mt-6 space-y-4 p-5 text-left text-sm">
                <li class="flex items-center gap-3">
                    <span class="flex size-8 items-center justify-center rounded-full bg-brand-700 text-white"><x-icon name="check" class="size-4" /></span>
                    <span class="font-semibold">Pendaftaran diterima</span>
                </li>
                <li class="flex items-center gap-3">
                    <span class="flex size-8 items-center justify-center rounded-full border-2 border-brand-700"><span class="anim-denyut size-2.5 rounded-full bg-brand-700"></span></span>
                    <span class="font-semibold">Diperiksa petugas</span>
                </li>
                <li class="flex items-center gap-3 text-muted">
                    <span class="size-8 rounded-full border-2 border-line"></span>
                    <span>Akun aktif</span>
                </li>
            </ol>

            <p class="mt-5 text-sm text-muted">Bila perlu, petugas menghubungi Anda lewat WhatsApp <span class="kode text-ink">{{ Phone::display($user->phone) }}</span>.</p>
            <a href="{{ route('public.requirements') }}" class="btn-secondary mt-4 w-full">Sambil menunggu, lihat syarat surat</a>
        </div>
    @else
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Halo, {{ $firstName }}</h1>
            <p class="mt-1 text-muted">{{ $summary }}</p>
        </div>

        @foreach ($announcements as $a)
            <div class="mt-4 flex gap-3 rounded-2xl border-l-4 border-kuning bg-white p-4 text-sm">
                <x-icon name="megaphone" class="size-5 shrink-0 text-kuning-700" />
                <div><p class="font-semibold">{{ $a->title }}</p><p class="mt-0.5 whitespace-pre-line text-muted">{{ $a->body }}</p></div>
            </div>
        @endforeach

        {{-- Siap diambil: kartu paling menonjol --}}
        @foreach ($ready as $r)
            <section aria-label="Yang perlu Anda lakukan" class="relative mt-4 overflow-hidden rounded-[18px] border-2 border-ink bg-white p-5" x-data="salin(@js($r->code))">
                <svg aria-hidden="true" viewBox="0 0 120 120" class="anim-stempel-sekali absolute -right-3.5 -top-3.5 size-26 -rotate-12 opacity-85">
                    <circle cx="60" cy="60" r="54" fill="none" stroke="var(--color-stempel)" stroke-width="3" />
                    <circle cx="60" cy="60" r="40" fill="none" stroke="var(--color-stempel)" stroke-width="1.5" />
                    <path d="M44 60 L55 71 L77 49" stroke="var(--color-stempel)" stroke-width="6" fill="none" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <p class="eyebrow text-[13px] text-stempel">Siap diambil</p>
                <h2 class="mt-1.5 max-w-[250px] text-lg font-extrabold leading-snug">{{ $r->letterType->name }}</h2>
                <p class="mt-2.5 text-muted">Datang ke kantor desa dan sebutkan kode ini:</p>
                <div class="mt-2.5 flex items-center gap-2.5 rounded-xl border-[1.5px] border-dashed border-line-strong bg-page py-2 pl-4 pr-2">
                    <span class="kode flex-1 text-xl">{{ $r->code }}</span>
                    <button type="button" @click="copy()" class="inline-flex min-h-11 items-center gap-1.5 rounded-[10px] px-3.5 text-sm font-bold text-white transition" :class="done ? 'bg-brand-600' : 'bg-brand-700'">
                        <x-icon name="copy" class="size-4" x-show="! done" />
                        <x-icon name="check" class="size-4" x-show="done" x-cloak />
                        <span x-text="done ? 'Tersalin' : 'Salin'">Salin</span>
                    </button>
                </div>
                <div class="mt-3.5 space-y-1.5 text-sm text-muted">
                    <p class="flex items-center gap-2"><x-icon name="clock" class="size-4 text-brand-700" /> Jam layanan {{ Setting::get('service_hours') }}</p>
                    <p class="flex items-center gap-2"><x-icon name="users" class="size-4 text-brand-700" /> Boleh diambilkan keluarga</p>
                </div>
                <a href="{{ route('citizen.requests.show', $r) }}" class="link mt-3 inline-block text-sm">Lihat detail</a>
            </section>
        @endforeach

        <a href="{{ route('citizen.requests.choose') }}" class="btn-primary mt-4 min-h-14 w-full rounded-[14px] text-base">
            <x-icon name="plus" class="size-5" /> Ajukan surat baru
        </a>

        @if ($revision->isNotEmpty() || $active->isNotEmpty())
            <h2 class="eyebrow mt-7 text-[13px] text-muted">Sedang diproses</h2>
            <div class="mt-2.5 space-y-3">
                @foreach ($revision as $r)
                    <a href="{{ route('citizen.requests.edit', $r) }}" class="block rounded-2xl bg-kuning-50 p-4 transition hover:ring-2 hover:ring-kuning">
                        <span class="flex items-start justify-between gap-2.5">
                            <span class="min-w-0">
                                <strong class="block text-base">{{ $r->letterType->name }}</strong>
                                <span class="text-[13px] text-kuning-900">untuk {{ $r->subject_name }} · {{ $r->relationship->label() }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1 whitespace-nowrap text-[13px] font-bold text-kuning-900"><x-icon name="edit" class="size-4" /> Perlu perbaikan</span>
                        </span>
                        @if ($r->revision_note)
                            <span class="mt-2.5 block text-sm leading-relaxed text-kuning-900">“{{ \Illuminate\Support\Str::limit($r->revision_note, 120) }}”@if ($r->expires_at) Perbaiki sebelum {{ $r->expires_at->translatedFormat('j F') }}.@endif</span>
                        @endif
                        <span class="mt-3 inline-flex items-center gap-1.5 text-sm font-bold">Perbaiki sekarang <x-icon name="arrow-right" class="size-4" /></span>
                    </a>
                @endforeach

                @foreach ($active as $r)
                    <a href="{{ route('citizen.requests.show', $r) }}" class="kartu-angkat block rounded-2xl border-[1.5px] border-line bg-white p-4">
                        <span class="flex items-start justify-between gap-2.5">
                            <span class="min-w-0">
                                <strong class="block text-base">{{ $r->letterType->name }}</strong>
                                <span class="text-[13px] text-muted">untuk {{ $r->subject_name }}</span>
                            </span>
                            <span class="kode whitespace-nowrap text-[13px] text-muted">{{ $r->code }}</span>
                        </span>
                        <span class="mt-3 block"><x-progress-mini :status="$r->status" /></span>
                    </a>
                @endforeach
            </div>
        @endif

        @if ($finished->isNotEmpty())
            <h2 class="eyebrow mt-7 text-[13px] text-muted">Riwayat</h2>
            <div class="card mt-2.5 divide-y divide-line">
                @foreach ($finished as $r)
                    <a href="{{ route('citizen.requests.show', $r) }}" class="flex items-center justify-between gap-3 px-4 py-3.5 hover:bg-page">
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold">{{ $r->letterType->name }}</span>
                            <span class="block text-xs text-muted">{{ $r->subject_name }} · {{ $r->created_at->translatedFormat('j M Y') }}</span>
                        </span>
                        <x-status-badge :status="$r->status" />
                    </a>
                @endforeach
            </div>
        @endif

        @if ($items->isEmpty())
            <div class="mt-6 text-center">
                <div class="mx-auto w-36"><x-pati pose="siap" /></div>
                <p class="mt-2 font-semibold">Belum ada pengajuan</p>
                <p class="mt-1 text-sm text-muted">Tekan <strong>Ajukan surat baru</strong> untuk membuat surat pertama Anda.</p>
            </div>
        @endif

        <div class="mt-4">{{ $requests->links() }}</div>
    @endif
</x-layouts.app>
