<x-layouts.staff title="Jenis surat baru">
    <a href="{{ route('staff.letter-types.index') }}" class="link text-sm">← Jenis surat</a>
    <form method="POST" action="{{ route('staff.letter-types.store') }}" class="mt-3 max-w-3xl card space-y-4 p-5">
        @csrf
        @include('staff.letter-types._details')
        <p class="text-sm text-slate-500">Setelah disimpan, Anda akan diarahkan untuk mengunggah template Word.</p>
        <div class="flex justify-end"><button class="btn-primary">Simpan & lanjut unggah template</button></div>
    </form>
</x-layouts.staff>
