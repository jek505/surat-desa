<x-layouts.app title="Data diri & keluarga">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">Data diri & keluarga</h1>
            <p class="text-sm text-slate-600">Data ini dipakai untuk mengisi form pengajuan secara otomatis.</p>
        </div>
        <a href="{{ route('citizen.persons.create') }}" class="btn-primary">+ Tambah orang</a>
    </div>
    <div class="mt-6 space-y-3">
        @foreach ($persons as $p)
            <div class="card flex flex-wrap items-center justify-between gap-3 p-4">
                <div>
                    <p class="font-semibold">{{ $p->name }} <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-normal text-slate-600">{{ $p->relationship->label() }}</span></p>
                    <p class="text-sm text-slate-500">NIK {{ $p->maskedNik() }}</p>
                    @unless ($p->isComplete())
                        <p class="mt-1 text-xs text-amber-700">Data belum lengkap. Lengkapi agar form terisi otomatis.</p>
                    @endunless
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('citizen.persons.edit', $p) }}" class="btn-secondary btn-sm">Ubah</a>
                    @if ($p->relationship !== \App\Enums\Relationship::Self)
                        <form method="POST" action="{{ route('citizen.persons.destroy', $p) }}" onsubmit="return confirm('Hapus data {{ $p->name }}?')">
                            @csrf @method('DELETE')
                            <button class="btn-secondary btn-sm text-red-700">Hapus</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</x-layouts.app>
