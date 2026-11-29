<x-layouts.staff :title="$r ? 'Koreksi data '.$r->code : 'Pengajuan offline: '.$type->name">
    <a href="{{ $r ? route('staff.requests.show', $r) : route('staff.requests.offline') }}" class="link text-sm">← Kembali</a>
    @if ($r && $r->letter)
        <div class="mt-3 rounded-lg border border-kuning/50 bg-kuning-50 p-3 text-sm text-kuning-900">Surat sudah bernomor <strong>{{ $r->letter->number }}</strong>. Koreksi tetap memakai nomor yang sama dan dicatat di log. Cetak ulang surat setelah koreksi.</div>
    @endif
    <form method="POST" enctype="multipart/form-data" action="{{ $r ? route('staff.requests.update', $r) : route('staff.requests.offline.store', $type) }}" class="mt-4 max-w-3xl space-y-6">
        @csrf
        @if ($r) @method('PUT') @endif
        <section class="card p-5">
            <h2 class="mb-4 font-semibold">Data diri</h2>
            @include('partials.person-fields', ['v' => $prefill])
        </section>
        <section class="card p-5">
            <h2 class="mb-4 font-semibold">Keterangan surat</h2>
            @include('partials.letter-fields', ['type' => $type, 'v' => $prefill, 'letterRequest' => $r])
        </section>
        <div class="flex justify-end gap-3">
            <a href="{{ $r ? route('staff.requests.show', $r) : route('staff.requests.index') }}" class="btn-secondary">Batal</a>
            <button class="btn-primary">{{ $r ? 'Simpan koreksi' : 'Buat pengajuan' }}</button>
        </div>
    </form>
</x-layouts.staff>
