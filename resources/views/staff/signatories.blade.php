<x-layouts.staff title="Penandatangan">
    <p class="text-sm text-slate-600">Nama dan jabatan ini tercetak di surat. Surat yang sudah bernomor tetap memakai nama saat disetujui.</p>
    <div class="mt-4 max-w-3xl space-y-2">
        @foreach ($signatories as $s)
            <form method="POST" action="{{ route('staff.signatories.update', $s) }}" class="card grid items-center gap-2 p-3 sm:grid-cols-[1fr_1fr_auto_auto]">
                @csrf @method('PUT')
                <input name="title" value="{{ $s->title }}" class="input" placeholder="Jabatan" required>
                <input name="name" value="{{ $s->name }}" class="input" placeholder="Nama" required>
                <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="is_active" value="1" @checked($s->is_active) class="rounded"> Aktif</label>
                <button class="btn-secondary btn-sm">Simpan</button>
            </form>
        @endforeach
        <form method="POST" action="{{ route('staff.signatories.store') }}" class="card grid items-center gap-2 border-dashed p-3 sm:grid-cols-[1fr_1fr_auto]">
            @csrf
            <input type="hidden" name="is_active" value="1">
            <input name="title" class="input" placeholder="Jabatan, misalnya a.n. Kepala Desa Sekretaris Desa" required>
            <input name="name" class="input" placeholder="Nama lengkap" required>
            <button class="btn-primary btn-sm">Tambah</button>
        </form>
    </div>
</x-layouts.staff>
