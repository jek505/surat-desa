<x-layouts.app title="Ajukan surat" :back="route('citizen.dashboard')">
    <p class="eyebrow text-[13px] text-brand-700">Langkah 1 dari 3</p>
    <h1 class="mt-1 text-2xl font-extrabold tracking-tight">Surat apa yang Anda perlukan?</h1>

    <div class="mt-5 space-y-2.5">
        @forelse ($types as $type)
            <a href="{{ route('citizen.requests.create', $type) }}" class="kartu-angkat group flex items-center gap-3.5 rounded-2xl border-2 border-line bg-white p-3.5 hover:border-brand-700">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-[13px] bg-brand-100 text-brand-700"><x-icon :name="'surat-'.$type->code" class="size-[26px]" stroke-width="1.8" /></span>
                <span class="min-w-0 flex-1">
                    <strong class="block leading-snug">{{ $type->name }}</strong>
                    @if ($type->description)
                        <span class="mt-0.5 block text-sm text-muted">{{ $type->description }}</span>
                    @endif
                    <span class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px] text-muted">
                        <span class="inline-flex items-center gap-1"><x-icon name="clock" class="size-3.5" /> ± {{ $type->estimated_days }} hari kerja</span>
                        @if ($type->needs_attachments)
                            <span class="inline-flex items-center gap-1 text-kuning-900"><x-icon name="paperclip" class="size-3.5" /> perlu foto berkas</span>
                        @endif
                    </span>
                </span>
                <x-icon name="chevron" class="size-5 shrink-0 text-line-strong transition group-hover:translate-x-0.5 group-hover:text-brand-700" />
            </a>
        @empty
            <div class="text-center">
                <div class="mx-auto w-32"><x-pati pose="bingung" /></div>
                <p class="mt-2 font-semibold">Belum ada jenis surat yang tersedia.</p>
                <p class="text-sm text-muted">Silakan hubungi kantor desa.</p>
            </div>
        @endforelse
    </div>
    <a href="{{ route('public.requirements') }}" class="link mt-5 block text-center text-sm">Lihat syarat lengkap tiap surat</a>
</x-layouts.app>
