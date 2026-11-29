@php
    use App\Models\Setting;
    use App\Support\Phone;
    $village = Setting::get('village_name');
    $wa = Setting::get('village_whatsapp');
    $faq = [
        ['Saya tidak punya HP. Bagaimana?', 'Datang ke kantor desa. Petugas membuatkan pengajuan untuk Anda dengan sistem yang sama.'],
        ['Boleh diambilkan keluarga?', 'Boleh. Keluarga cukup menyebutkan kode pengajuan, lalu petugas mencatat nama penerima.'],
        ['Saya lupa kata sandi.', 'Hubungi kantor desa. Petugas memeriksa identitas Anda, lalu mengirim kata sandi sementara lewat WhatsApp.'],
        ['Apakah perlu foto KTP atau KK?', 'Tidak. Identitas Anda diperiksa petugas desa lewat NIK saat akun diaktifkan.'],
    ];
@endphp
<x-layouts.app :full="true">
    {{-- Hero: dari formulir sampai surat bertanda tangan --}}
    <section class="relative overflow-hidden bg-brand-700 text-white">
        <svg aria-hidden="true" viewBox="0 0 600 400" preserveAspectRatio="none" class="absolute top-0 right-0 h-full w-3/5 opacity-10">
            <path d="M0 80 L600 40 M0 160 L600 110 M0 240 L600 190 M0 320 L600 270 M120 0 L170 400 M280 0 L320 400 M440 0 L470 400" stroke="#CFE3D6" stroke-width="2" fill="none" />
        </svg>
        <div class="relative mx-auto flex max-w-[1248px] flex-wrap items-center gap-14 px-4 sm:px-6 pt-12 pb-20 sm:pt-14">
            <div class="min-w-0 flex-[1_1_440px]">
                <p class="eyebrow text-kuning">Layanan surat · {{ $village }}</p>
                <h1 class="mt-4 text-[42px] leading-[1.03] font-extrabold tracking-[-0.035em] sm:text-[60px]">Ajukan dari rumah.<br>Datang sekali saja.</h1>
                <p class="mt-5 max-w-[500px] text-lg leading-relaxed text-brand-100">Isi permohonan surat keterangan lewat HP, pantau prosesnya, lalu ambil surat yang sudah ditandatangani dan distempel di kantor desa.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ auth()->user()->isStaff() ? route('staff.dashboard') : route('citizen.dashboard') }}" class="btn-accent px-6 py-3.5 text-base">Buka beranda saya <x-icon name="arrow-right" class="size-[18px]" stroke-width="2.2" /></a>
                    @else
                        <a href="{{ route('register') }}" class="btn-accent px-6 py-3.5 text-base">Daftar akun <x-icon name="arrow-right" class="size-[18px]" stroke-width="2.2" /></a>
                        <a href="{{ route('login') }}" class="btn border-[1.5px] border-brand-300 px-6 py-3.5 text-base text-white hover:bg-white/10">Saya sudah punya akun</a>
                    @endauth
                </div>
                <div class="mt-9 flex flex-col gap-2.5 text-[15px]">
                    <span class="flex items-center gap-2.5"><span class="anim-denyut size-2.5 rounded-full bg-[#7ED9A0]"></span>Jam layanan: {{ Setting::get('service_hours') }}</span>
                    <span class="flex items-center gap-2.5 text-brand-200"><x-icon name="building" class="size-[18px]" />Tidak punya HP? Datang langsung, petugas yang mengisikan.</span>
                </div>
            </div>

            <div class="relative min-w-0 flex-[0_1_460px] pt-[70px]" aria-hidden="true">
                <div class="absolute top-0 right-2 z-10 w-[130px]"><x-pati pose="halo" /></div>
                <div class="relative rounded-md bg-white px-8 pt-7 pb-7 font-mono text-ink">
                    <div class="flex items-center gap-3.5">
                        <x-logo class="size-11" />
                        <div class="flex-1 text-center font-sans leading-snug">
                            <div class="text-[11px] font-semibold tracking-wide uppercase">Pemerintah {{ Setting::get('regency') }}</div>
                            <div class="text-[17px] font-extrabold tracking-wide uppercase">{{ $village }}</div>
                        </div>
                    </div>
                    <div class="mt-3 border-t-[3px] border-ink pt-0.5"><div class="border-t border-ink"></div></div>
                    <div class="mt-4 text-center text-[15px] font-bold underline">SURAT KETERANGAN USAHA</div>
                    <div class="mt-0.5 text-center text-[13px]">Nomor: 510/012/{{ Setting::get('village_code') }}/{{ \App\Support\Roman::month(now()->month) }}/{{ now()->year }}</div>
                    <div class="mt-4 flex flex-col gap-1.5 text-sm">
                        <div class="anim-ketik">Nama    : Ahmad Syahputra</div>
                        <div class="anim-ketik anim-ketik-2">NIK     : 1208xxxxxxxx0012</div>
                        <div class="anim-ketik anim-ketik-3">Usaha   : Warung kopi</div>
                        <div class="anim-ketik anim-ketik-4">Alamat  : {{ Setting::get('village_address') }}</div>
                    </div>
                    <div class="mt-5 flex justify-end">
                        <div class="relative w-[190px] text-center text-[13px]">
                            <div>Kepala {{ $village }}</div>
                            <div class="h-16"></div>
                            <div class="font-bold underline">{{ \App\Models\Signatory::query()->where('title', 'Kepala Desa')->value('name') ?? 'Kepala Desa' }}</div>
                            <svg class="anim-stempel absolute top-2 -left-20 size-28 -rotate-[14deg] opacity-90" viewBox="0 0 120 120">
                                <defs><path id="lingkar-stempel" d="M60 60 m-44 0 a44 44 0 1 1 88 0 a44 44 0 1 1 -88 0" /></defs>
                                <circle cx="60" cy="60" r="56" fill="none" stroke="#5B3FA6" stroke-width="3" />
                                <circle cx="60" cy="60" r="34" fill="none" stroke="#5B3FA6" stroke-width="1.5" />
                                <text fill="#5B3FA6" font-family="'Courier Prime', monospace" font-weight="700" font-size="10.5" letter-spacing="2"><textPath href="#lingkar-stempel">{{ mb_strtoupper(\Illuminate\Support\Str::limit($village, 18, '')) }} · SIAP DIAMBIL ·</textPath></text>
                                <path d="M46 60 L56 70 L76 50" stroke="#5B3FA6" stroke-width="5" fill="none" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="h-1.5 overflow-hidden rounded-full bg-brand-500"><div class="anim-isi h-full w-full bg-kuning"></div></div>
                    <div class="mt-2 flex justify-between text-xs font-medium text-brand-200"><span>Diajukan</span><span>Disetujui</span><span>Ditandatangani</span><span class="font-bold text-kuning">Siap diambil</span></div>
                </div>
            </div>
        </div>
    </section>

    @if ($announcements->isNotEmpty())
        <section class="mx-auto max-w-[1248px] px-4 sm:px-6 pt-8">
            @foreach ($announcements as $a)
                <div class="mt-3 flex gap-3 rounded-2xl bg-kuning-50 p-4 text-[15px] text-[#3d3300]">
                    <x-icon name="megaphone" class="mt-0.5 size-5 shrink-0 text-kuning-700" />
                    <div><p class="font-bold">{{ $a->title }}</p><p class="mt-0.5 whitespace-pre-line">{{ $a->body }}</p></div>
                </div>
            @endforeach
        </section>
    @endif

    {{-- Jenis surat --}}
    <section id="syarat" class="mx-auto max-w-[1248px] px-4 sm:px-6 pt-16">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-[34px] leading-tight font-extrabold tracking-[-0.025em]">Surat yang bisa diajukan</h2>
                <p class="mt-2 text-base text-muted">Berkas hanya diminta bila surat itu memang membutuhkannya. Foto KTP atau KK tidak pernah diminta.</p>
            </div>
            <a href="{{ route('public.requirements') }}" class="link inline-flex items-center gap-1.5">Lihat syarat lengkap <x-icon name="arrow-right" class="size-4" stroke-width="2.2" /></a>
        </div>
        <div class="mt-7 grid grid-cols-[repeat(auto-fill,minmax(280px,1fr))] gap-4">
            @foreach ($types as $type)
                @php
                    $reqs = $type->needs_attachments ? $type->requirements : collect();
                    $berkas = $reqs->isEmpty() ? 'Tanpa berkas' : $reqs->map(fn ($r) => $r->name.($r->is_required ? '' : ' (boleh dilewati)'))->implode(', ');
                @endphp
                <a href="{{ route('public.requirements') }}#jenis-{{ $type->code }}" class="kartu-angkat flex items-start gap-4 rounded-2xl border-[1.5px] border-line bg-white p-[22px]">
                    <span class="flex size-[52px] shrink-0 items-center justify-center rounded-[14px] bg-brand-100 text-brand-700"><x-icon :name="'surat-'.$type->code" class="size-7" stroke-width="1.8" /></span>
                    <span class="flex min-w-0 flex-col gap-1.5">
                        <strong class="text-[17px]">{{ $type->name }}</strong>
                        <span class="text-sm leading-normal text-muted">{{ $berkas }}</span>
                        <span class="kode text-[13px] font-normal text-brand-700">± {{ $type->estimated_days }} hari kerja</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Alur: urutannya nyata, jadi diberi nomor --}}
    <section class="mx-auto max-w-[1248px] px-4 sm:px-6 pt-16">
        <h2 class="text-[34px] leading-tight font-extrabold tracking-[-0.025em]">Dari permohonan sampai surat di tangan</h2>
        <ol class="mt-8 grid border-t-2 border-ink sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['user-plus', 'Daftar akun', 'Isi nama, NIK, dan nomor WhatsApp. Petugas desa memeriksa dan mengaktifkan akun Anda.'],
                ['file-pen', 'Ajukan surat', 'Pilih jenis surat dan isi datanya. Bisa untuk diri sendiri atau anggota keluarga.'],
                ['eye', 'Pantau prosesnya', 'Lihat di beranda: diperiksa, disetujui, lalu ditandatangani Kepala Desa.'],
                ['building', 'Ambil di kantor desa', 'Saat statusnya Siap diambil, datang dan sebutkan kode pengajuan. Boleh diwakilkan keluarga.'],
            ] as $i => [$icon, $title, $desc])
                <li class="pt-6 pr-6 pb-2">
                    <div class="flex items-center gap-3"><span class="kode text-[15px] text-stempel">{{ $i + 1 }}</span><x-icon :name="$icon" class="size-[26px] text-brand-700" stroke-width="1.8" /></div>
                    <h3 class="mt-3.5 text-[19px] font-bold">{{ $title }}</h3>
                    <p class="mt-2 text-[15px] leading-relaxed text-muted">{{ $desc }}</p>
                </li>
            @endforeach
        </ol>
        @if ($issuedThisMonth > 0)
            <p class="kode mt-9 text-[15px] font-normal text-muted">Bulan ini: {{ $issuedThisMonth }} surat terbit lewat layanan ini.</p>
        @endif
    </section>

    {{-- Info kantor + tanya jawab --}}
    <section class="mx-auto flex max-w-[1248px] flex-wrap items-start gap-6 px-4 sm:px-6 pt-16 pb-16">
        <div class="flex min-w-0 flex-[1_1_340px] flex-col gap-4">
            <div class="card flex flex-col gap-3.5 p-5 text-[15px]">
                <strong class="text-base">Kantor desa</strong>
                <span class="flex gap-2.5"><x-icon name="clock" class="size-5 shrink-0 text-brand-700" />{{ Setting::get('service_hours') }}</span>
                <span class="flex gap-2.5"><x-icon name="pin" class="size-5 shrink-0 text-brand-700" />{{ Setting::get('village_address') }}, {{ Setting::get('district') }}</span>
                @if ($wa)
                    <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="btn-secondary mt-1"><x-icon-wa class="size-[18px]" />Tanya lewat WhatsApp</a>
                @endif
            </div>
        </div>
        <div class="min-w-0 flex-[2_1_520px]" x-data="{ open: 0 }">
            <h2 class="mb-3 text-[26px] font-extrabold tracking-[-0.02em]">Yang sering ditanyakan</h2>
            @foreach ($faq as $i => [$q, $a])
                <div class="border-b-[1.5px] border-line">
                    <button type="button" x-on:click="open = open === {{ $i }} ? -1 : {{ $i }}" x-bind:aria-expanded="open === {{ $i }}" class="flex w-full items-center justify-between gap-4 py-5 text-left text-[17px] font-semibold">
                        {{ $q }}
                        <x-icon name="chevron-down" class="size-5 shrink-0 transition-transform duration-200" x-bind:class="open === {{ $i }} && 'rotate-180'" />
                    </button>
                    <p x-show="open === {{ $i }}" x-transition.opacity x-cloak class="max-w-[620px] pb-5 text-base leading-relaxed text-muted">{{ $a }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Cek keaslian untuk pihak luar --}}
    <section class="border-y-[1.5px] border-line bg-white">
        <div class="mx-auto flex max-w-[1248px] flex-wrap items-center gap-10 px-4 py-14 sm:px-6">
            <div class="w-[170px] shrink-0"><x-pati pose="cek" /></div>
            <div class="min-w-0 flex-[1_1_320px]">
                <h2 class="text-[28px] font-extrabold tracking-[-0.02em]">Menerima surat dari {{ $village }}?</h2>
                <p class="mt-2 max-w-[440px] text-base leading-relaxed text-muted">Untuk bank, sekolah, atau kepolisian. Masukkan nomor dan tanggal surat untuk memastikan surat terdaftar di buku agenda desa.</p>
                <p class="mt-3.5 inline-flex items-center gap-2 text-sm font-semibold text-stempel"><x-icon name="shield" class="size-4" />Contoh hasil: sah, atas nama <span class="kode">A**** S*********</span></p>
            </div>
            <form method="POST" action="{{ route('public.verify.check') }}" class="flex min-w-0 flex-[1_1_380px] flex-wrap items-end gap-3">
                @csrf
                <label class="flex flex-[2_1_220px] flex-col gap-1.5 text-sm font-semibold">Nomor surat
                    <input type="text" name="number" required placeholder="510/012/{{ Setting::get('village_code') }}/XI/{{ now()->year }}" class="input kode bg-page font-normal">
                </label>
                <label class="flex flex-[1_1_150px] flex-col gap-1.5 text-sm font-semibold">Tanggal surat
                    <input type="date" name="issued_on" required max="{{ today()->toDateString() }}" class="input bg-page">
                </label>
                <button class="btn-primary flex-[1_1_120px] py-3.5"><x-icon name="search" class="size-[18px]" stroke-width="2.2" />Cek surat</button>
            </form>
        </div>
    </section>
</x-layouts.app>
