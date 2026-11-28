<x-layouts.staff title="Pengajuan offline">
    <p class="text-sm text-slate-600">Untuk warga yang datang langsung ke kantor desa. Pilih jenis surat:</p>
    <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($types as $type)
            <a href="{{ route('staff.requests.offline.create', $type) }}" class="card block p-4 hover:border-brand-500">
                <p class="font-semibold">{{ $type->name }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ $type->description }}</p>
            </a>
        @endforeach
    </div>
</x-layouts.staff>
