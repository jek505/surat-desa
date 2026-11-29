@php
    use App\Enums\RequestStatus;
    use App\Models\Setting;
    use App\Support\Phone;
    use Illuminate\Support\Str;

    $items = $requests->getCollection();
    $ready = $items->filter(fn ($r) => $r->status === RequestStatus::Ready)->values();
    $revision = $items->filter(fn ($r) => $r->status === RequestStatus::NeedsRevision)->values();
    $others = $items->reject(fn ($r) => in_array($r->status, [RequestStatus::Ready, RequestStatus::NeedsRevision], true));
    $active = $others->reject(fn ($r) => $r->status->isFinal());
    $finished = $others->filter(fn ($r) => $r->status->isFinal());
    $firstName = Str::before($user->name, ' ') ?: $user->name;
    $angka = fn (int $n) => [1 => 'Satu', 2 => 'Dua', 3 => 'Tiga', 4 => 'Empat', 5 => 'Lima'][$n] ?? (string) $n;

    $parts = collect([
        $ready->count() ? $angka($ready->count()).' surat siap diambil' : null,
        $revision->count() ? $angka($revision->count()).' perlu diperbaiki' : null,
    ])->filter()->values();
    if ($parts->isEmpty()) {
        $summary = $active->isNotEmpty() ? 'Pengajuan Anda sedang diproses petugas.' : 'Mau mengurus surat apa hari ini?';
    } else {
        $summary = $parts->map(fn ($p, $i) => $i === 0 ? $p : Str::lcfirst($p))->join(', ').'.';
    }
@endphp

@if (! $user->isActive())
    {{-- Mockup "Akun menunggu aktivasi" --}}
    <x-layouts.warga title="Akun menunggu aktivasi" :padat="true">
        <x-slot:kepala>
            <header class="border-b-[1.5px] border-line bg-white">
                <div class="mx-auto flex max-w-[560px] items-center justify-between px-[18px] py-3.5">
                    <span class="flex min-w-0 items-center gap-2.5">
                        <x-logo class="size-8 ring-2 ring-brand-700" />
                        <strong class="truncate text-[15px]">{{ Setting::get('village_name') }}</strong>
                    </span>
                    <x-avatar :user="$user" size="size-10" />
                </div>
            </header>
        </x-slot:kepala>

        <div class="flex flex-1 flex-col items-center px-[22px] pt-7 pb-7 text-center">
            <div class="h-[180px] w-[210px]"><x-pati pose="tidur" /></div>
            <h1 class="mt-3.5 text-[25px] font-extrabold tracking-[-0.02em]">Akun Anda sedang diperiksa</h1>
            <p class="mt-2.5 text-base leading-relaxed text-muted">Petugas desa mencocokkan nama dan NIK Anda. Setelah aktif, Anda bisa langsung mengajukan surat.</p>

            <ol class="mt-6 w-full rounded-2xl border-[1.5px] border-line bg-white text-left">
                <li class="flex items-center gap-3 border-b border-[#E4E9E5] px-4 py-3.5">
                    <span class="flex size-[26px] flex-none items-center justify-center rounded-full bg-brand-700 text-white"><x-icon name="check" class="size-3.5" stroke-width="3" /></span>
                    <span class="text-[15px]">Pendaftaran diterima</span>
                </li>
                <li class="flex items-center gap-3 border-b border-[#E4E9E5] px-4 py-3.5" aria-current="step">
                    <span class="aktif-denyut flex size-[26px] flex-none items-center justify-center rounded-full border-[2.5px] border-brand-700"><span class="size-2 rounded-full bg-brand-700"></span></span>
                    <span class="text-[15px] font-bold">Diperiksa petugas</span>
                </li>
                <li class="flex items-center gap-3 px-4 py-3.5">
                    <span class="size-[26px] flex-none rounded-full border-2 border-[#9AA59F]"></span>
                    <span class="text-[15px] text-muted">Akun aktif</span>
                </li>
            </ol>

            <p class="mt-[18px] text-sm leading-relaxed text-muted">Bila perlu, petugas menghubungi Anda lewat WhatsApp <span class="kode text-ink">{{ Phone::display($user->phone) }}</span>.</p>

            <div class="mt-auto w-full space-y-3 pt-6">
                <a href="{{ route('public.requirements') }}" class="tekan flex min-h-[52px] w-full items-center justify-center rounded-[14px] border-[1.5px] border-brand-700 bg-white text-base font-bold text-brand-700 no-underline hover:bg-brand-50">Sambil menunggu, lihat syarat surat</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="min-h-11 text-sm font-semibold text-muted underline underline-offset-4 hover:text-ink">Keluar</button>
                </form>
            </div>
        </div>
    </x-layouts.warga>
@else
    {{-- Mockup "Beranda warga" --}}
    <x-layouts.warga title="Beranda" nav="beranda">
        <div>
            <h1 class="text-[26px] font-extrabold tracking-[-0.02em]">Halo, {{ $firstName }}</h1>
            <p class="mt-1 text-[15px] text-muted">{{ $summary }}</p>
        </div>

        @foreach ($announcements as $a)
            <div class="flex gap-3 rounded-2xl border-l-4 border-kuning bg-white p-4 text-sm">
                <x-icon name="megaphone" class="size-5 shrink-0 text-kuning-700" />
                <div><p class="font-bold">{{ $a->title }}</p><p class="mt-0.5 whitespace-pre-line text-muted">{{ $a->body }}</p></div>
            </div>
        @endforeach

        {{-- Siap diambil: kartu paling menonjol, dengan cap stempel --}}
        @foreach ($ready as $r)
            <section aria-label="Yang perlu Anda lakukan" class="relative overflow-hidden rounded-[18px] border-2 border-ink bg-white p-[18px]" x-data="salin(@js($r->code))">
                <svg class="cap pointer-events-none absolute -top-3.5 -right-3.5 size-[104px] opacity-85" aria-hidden="true" viewBox="0 0 120 120" style="transform: rotate(-12deg)">
                    <circle cx="60" cy="60" r="54" fill="none" stroke="var(--color-stempel)" stroke-width="3" />
                    <circle cx="60" cy="60" r="40" fill="none" stroke="var(--color-stempel)" stroke-width="1.5" />
                    <path d="M44 60 L55 71 L77 49" stroke="var(--color-stempel)" stroke-width="6" fill="none" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <p class="font-mono text-[13px] font-bold tracking-[0.06em] text-stempel uppercase">Siap diambil</p>
                <h2 class="mt-1.5 max-w-[250px] text-[19px] font-extrabold leading-[1.3]">{{ $r->letterType->name }}</h2>
                <p class="mt-2.5 text-[15px] leading-normal text-muted">Datang ke kantor desa dan sebutkan kode ini:</p>
                <div class="mt-2.5 flex items-center gap-2.5 rounded-xl border-[1.5px] border-dashed border-[#9AA59F] bg-page py-2 pr-2 pl-4">
                    <span class="flex-1 font-mono text-[21px] font-bold tracking-[0.02em]">{{ $r->code }}</span>
                    <button type="button" @click="copy()" class="tekan inline-flex min-h-11 items-center gap-1.5 rounded-[10px] px-3.5 text-sm font-bold text-white" :class="done ? 'bg-brand-500' : 'bg-brand-700'">
                        <x-icon name="copy" class="size-4" stroke-width="2.2" x-show="! done" />
                        <x-icon name="check" class="size-4" stroke-width="2.2" x-show="done" x-cloak />
                        <span x-text="done ? 'Tersalin' : 'Salin'">Salin</span>
                    </button>
                </div>
                <div class="mt-3.5 flex flex-col gap-1.5 text-sm text-muted">
                    <span class="flex items-center gap-2"><x-icon name="clock" class="size-4 text-brand-700" stroke-width="2" />Jam layanan {{ Setting::get('service_hours') }}</span>
                    <span class="flex items-center gap-2"><x-icon name="users" class="size-4 text-brand-700" stroke-width="2" />Boleh diambilkan keluarga</span>
                </div>
                <a href="{{ route('citizen.requests.show', $r) }}" class="mt-3 inline-flex min-h-8 items-center gap-1.5 text-sm font-bold text-brand-700 hover:text-ink">Lihat detail <x-icon name="arrow-right" class="size-4" /></a>
            </section>
        @endforeach

        <a href="{{ route('citizen.requests.choose') }}" class="tekan flex min-h-14 items-center justify-center gap-2.5 rounded-[14px] bg-brand-700 text-base font-bold text-white no-underline hover:bg-brand-800 hover:text-white">
            <x-icon name="plus" class="size-5" stroke-width="2.2" />Ajukan surat baru
        </a>

        @if ($revision->isNotEmpty() || $active->isNotEmpty())
            <h2 class="mt-1.5 text-[13px] font-bold tracking-[0.06em] text-muted uppercase">Sedang diproses</h2>

            @foreach ($revision as $r)
                <a href="{{ route('citizen.requests.edit', $r) }}" class="tekan block rounded-2xl bg-kuning-50 p-4 text-ink no-underline hover:text-ink hover:ring-2 hover:ring-kuning">
                    <span class="flex items-start justify-between gap-2.5">
                        <span class="min-w-0">
                            <strong class="block text-base">{{ Str::after($r->letterType->name, 'Surat ') }}</strong>
                            <span class="text-[13px] text-kuning-900">untuk {{ $r->subject_name }} · {{ Str::lower($r->relationship->label()) }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1 text-[13px] font-bold whitespace-nowrap text-kuning-900"><x-icon name="edit" class="size-4" stroke-width="2" />Perlu perbaikan</span>
                    </span>
                    @if ($r->revision_note)
                        <span class="mt-2.5 block text-sm leading-normal text-[#3D3300]">“{{ Str::limit($r->revision_note, 120) }}”@if ($r->expires_at) Perbaiki dalam {{ max(1, (int) ceil(now()->diffInDays($r->expires_at, false))) }} hari.@endif</span>
                    @endif
                    <span class="mt-3 inline-flex items-center gap-1.5 text-sm font-bold">Perbaiki sekarang <x-icon name="arrow-right" class="size-4" stroke-width="2.2" /></span>
                </a>
            @endforeach

            @foreach ($active as $r)
                <a href="{{ route('citizen.requests.show', $r) }}" class="kartu-garis block rounded-2xl border-[1.5px] border-line bg-white p-4 text-ink no-underline hover:text-ink">
                    <span class="flex justify-between gap-2.5">
                        <strong class="text-base">{{ Str::after($r->letterType->name, 'Surat ') }}</strong>
                        <span class="font-mono text-[13px] whitespace-nowrap text-muted">{{ $r->code }}</span>
                    </span>
                    @if ($r->relationship->value !== 'self')
                        <span class="block text-[13px] text-muted">untuk {{ $r->subject_name }}</span>
                    @endif
                    <span class="mt-3 block"><x-progress-mini :status="$r->status" :since="$r->updated_at" /></span>
                </a>
            @endforeach
        @endif

        @if ($finished->isNotEmpty())
            <h2 class="mt-1.5 text-[13px] font-bold tracking-[0.06em] text-muted uppercase">Riwayat</h2>
            <div class="divide-y divide-line rounded-2xl border-[1.5px] border-line bg-white">
                @foreach ($finished as $r)
                    <a href="{{ route('citizen.requests.show', $r) }}" class="flex items-center justify-between gap-3 px-4 py-3.5 text-ink no-underline hover:bg-page hover:text-ink">
                        <span class="min-w-0">
                            <span class="block truncate text-[15px] font-bold">{{ Str::after($r->letterType->name, 'Surat ') }}</span>
                            <span class="block text-[13px] text-muted">{{ $r->subject_name }} · {{ $r->created_at->translatedFormat('j M Y') }}</span>
                        </span>
                        <x-status-badge :status="$r->status" />
                    </a>
                @endforeach
            </div>
        @endif

        @if ($items->isEmpty())
            <div class="pt-2 text-center">
                <div class="mx-auto h-[130px] w-[150px]"><x-pati pose="siap" /></div>
                <p class="mt-2 font-bold">Belum ada pengajuan</p>
                <p class="mt-1 text-sm text-muted">Tekan <strong class="text-ink">Ajukan surat baru</strong> untuk membuat surat pertama Anda.</p>
            </div>
        @endif

        @if ($requests->hasPages())
            <div>{{ $requests->links() }}</div>
        @endif
    </x-layouts.warga>
@endif
