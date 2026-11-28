<x-layouts.app title="Ajukan surat" :back="route('citizen.dashboard')">
    <h1 class="text-xl font-bold">Surat apa yang Anda perlukan?</h1>
    <p class="mt-1 text-sm text-slate-500">Pilih salah satu jenis surat di bawah.</p>
    <div class="mt-4 space-y-2.5">
        @forelse ($types as $type)
            <a href="{{ route('citizen.requests.create', $type) }}" class="card flex items-center gap-3 p-4 transition active:bg-slate-50 hover:border-brand-500">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-icon name="doc" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold leading-snug">{{ $type->name }}</span>
                    <span class="mt-0.5 block text-sm text-slate-500">{{ $type->description }}</span>
                    <span class="mt-1.5 flex flex-wrap gap-1.5 text-[11px]">
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-600">± {{ $type->estimated_days }} hari kerja</span>
                        @if ($type->needs_attachments)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-amber-700">ada berkas</span>@endif
                    </span>
                </span>
                <x-icon name="chevron" class="size-4 shrink-0 text-slate-400" />
            </a>
        @empty
            <div class="card"><x-empty>Belum ada jenis surat yang tersedia.</x-empty></div>
        @endforelse
    </div>
    <a href="{{ route('public.requirements') }}" class="mt-4 block text-center text-sm link">Lihat syarat lengkap tiap surat</a>
</x-layouts.app>
