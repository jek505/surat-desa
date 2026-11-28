<x-layouts.app title="Data diri & keluarga">
    <div class="flex items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold">Data diri & keluarga</h1>
            <p class="mt-1 text-sm text-slate-500">Dipakai untuk mengisi form pengajuan otomatis.</p>
        </div>
        <a href="{{ route('citizen.persons.create') }}" class="btn-primary hidden sm:inline-flex"><x-icon name="plus" class="size-4" /> Tambah</a>
    </div>
    <div class="mt-4 space-y-2.5">
        @foreach ($persons as $p)
            @php $self = $p->relationship === \App\Enums\Relationship::Self; @endphp
            <div class="card p-4">
                <div class="flex items-center gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full {{ $self ? 'bg-brand-100 text-brand-800' : 'bg-slate-100 text-slate-600' }} font-semibold">{{ mb_substr($p->name, 0, 1) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold">{{ $p->name }}</p>
                        <p class="text-xs text-slate-500">{{ $p->relationship->label() }} · NIK {{ $p->maskedNik() }}</p>
                    </div>
                </div>
                @unless ($p->isComplete())
                    <p class="mt-3 flex items-center gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800"><x-icon name="alert" class="size-4" /> Data belum lengkap. Lengkapi agar form terisi otomatis.</p>
                @endunless
                <div class="mt-3 grid grid-cols-2 gap-2 {{ $self ? 'grid-cols-1' : '' }}">
                    <a href="{{ route('citizen.persons.edit', $p) }}" class="btn-secondary btn-sm"><x-icon name="edit" class="size-4" /> {{ $p->isComplete() ? 'Ubah' : 'Lengkapi' }}</a>
                    @unless ($self)
                        <form method="POST" action="{{ route('citizen.persons.destroy', $p) }}" onsubmit="return confirm('Hapus data {{ $p->name }}?')">
                            @csrf @method('DELETE')
                            <button class="btn-secondary btn-sm w-full text-red-700"><x-icon name="trash" class="size-4" /> Hapus</button>
                        </form>
                    @endunless
                </div>
            </div>
        @endforeach
    </div>
    <a href="{{ route('citizen.persons.create') }}" class="btn-primary mt-4 w-full sm:hidden"><x-icon name="plus" class="size-4" /> Tambah anggota keluarga</a>
</x-layouts.app>
