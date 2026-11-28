<x-layouts.app title="Ajukan surat">
    <h1 class="text-2xl font-bold">Pilih jenis surat</h1>
    <p class="mt-1 text-sm text-slate-600">Belum yakin syaratnya? <a href="{{ route('public.requirements') }}" class="link">Lihat syarat surat</a>.</p>
    <div class="mt-6 grid gap-3">
        @forelse ($types as $type)
            <a href="{{ route('citizen.requests.create', $type) }}" class="card group flex items-center justify-between gap-4 p-5 transition hover:border-brand-500 hover:shadow">
                <div>
                    <p class="font-semibold group-hover:text-brand-700">{{ $type->name }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $type->description }}</p>
                    <p class="mt-2 text-xs text-slate-500">± {{ $type->estimated_days }} hari kerja{{ $type->needs_attachments ? ' · ada berkas pendukung' : '' }}</p>
                </div>
                <span class="text-xl text-slate-400 group-hover:text-brand-600">→</span>
            </a>
        @empty
            <div class="card"><x-empty>Belum ada jenis surat yang tersedia.</x-empty></div>
        @endforelse
    </div>
</x-layouts.app>
