<x-layouts.app title="Keluarga">
    <h1 class="text-2xl font-extrabold tracking-tight">Keluarga</h1>
    <p class="mt-1 text-muted">Simpan data orang yang sering Anda ajukan suratnya, supaya tidak mengetik ulang.</p>

    <div class="mt-5 space-y-2.5">
        @foreach ($persons as $p)
            @php $self = $p->relationship === \App\Enums\Relationship::Self; @endphp
            <article class="rounded-2xl border-[1.5px] border-line bg-white p-3.5">
                <div class="flex items-center gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full font-extrabold {{ $self ? 'bg-brand-700 text-white' : 'bg-brand-100 text-brand-800' }}">{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <strong class="block truncate">{{ $p->name }}</strong>
                        <span class="flex flex-wrap items-center gap-x-2 text-[13px] text-muted">
                            <span class="font-semibold {{ $self ? 'text-brand-700' : '' }}">{{ $p->relationship->label() }}</span>
                            <span class="kode text-xs">{{ $p->maskedNik() }}</span>
                        </span>
                    </div>
                    <a href="{{ route('citizen.persons.edit', $p) }}" class="flex size-11 items-center justify-center rounded-xl text-muted hover:bg-page hover:text-brand-700" aria-label="Ubah data {{ $p->name }}"><x-icon name="edit" /></a>
                    @unless ($self)
                        <form method="POST" action="{{ route('citizen.persons.destroy', $p) }}" onsubmit="return confirm('Hapus data {{ $p->name }}?')">
                            @csrf @method('DELETE')
                            <button class="flex size-11 items-center justify-center rounded-xl text-muted hover:bg-bahaya-50 hover:text-bahaya" aria-label="Hapus data {{ $p->name }}"><x-icon name="trash" /></button>
                        </form>
                    @endunless
                </div>
                @unless ($p->isComplete())
                    <a href="{{ route('citizen.persons.edit', $p) }}" class="mt-3 flex items-center gap-2 rounded-lg bg-kuning-50 px-3 py-2 text-xs font-semibold text-kuning-900"><x-icon name="alert" class="size-4" /> Data belum lengkap. Lengkapi agar form terisi otomatis.</a>
                @endunless
            </article>
        @endforeach
    </div>

    <a href="{{ route('citizen.persons.create') }}" class="mt-3 flex min-h-14 items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-line-strong font-bold text-brand-700 hover:border-brand-700 hover:bg-white"><x-icon name="plus" /> Tambah orang</a>
    <p class="mt-4 flex gap-2 text-sm text-muted"><x-icon name="shield" class="size-4 shrink-0 text-brand-700" /> Pastikan orang yang Anda simpan sudah mengizinkan datanya dipakai untuk pengajuan surat.</p>
</x-layouts.app>
