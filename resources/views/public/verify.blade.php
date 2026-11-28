<x-layouts.app title="Cek keaslian surat">
    <div class="card p-6">
        <h1 class="text-xl font-bold">Cek keaslian surat</h1>
        <p class="mt-1 text-sm text-slate-600">Masukkan nomor dan tanggal yang tertera di surat. Hasil hanya menunjukkan apakah surat tercatat di buku agenda desa, tanpa data pribadi.</p>
        <form method="POST" action="{{ route('public.verify.check') }}" class="mt-5 grid gap-4 sm:grid-cols-[1fr_200px_auto] sm:items-end">
            @csrf
            <x-field label="Nomor surat" name="number">
                <input id="number" name="number" value="{{ old('number', request('number')) }}" class="input" placeholder="470/001/DESA-DEMO/XI/2026" required>
            </x-field>
            <x-field label="Tanggal surat" name="issued_on">
                <input id="issued_on" name="issued_on" type="date" value="{{ old('issued_on', request('issued_on')) }}" class="input" required>
            </x-field>
            <button class="btn-primary">Cek</button>
        </form>
    </div>

    @isset($checked)
        @if ($letter)
            <div class="mt-4 rounded-xl border p-5 {{ $letter->isCancelled() ? 'border-red-200 bg-red-50' : 'border-green-200 bg-green-50' }}">
                <p class="text-lg font-bold {{ $letter->isCancelled() ? 'text-red-800' : 'text-green-800' }}">
                    {{ $letter->isCancelled() ? 'Surat terdaftar, tetapi sudah DIBATALKAN' : 'Surat terdaftar dan berlaku' }}
                </p>
                <dl class="mt-3 grid gap-1 text-sm sm:grid-cols-[140px_1fr]">
                    <dt class="text-slate-600">Nomor</dt><dd class="font-medium">{{ $letter->number }}</dd>
                    <dt class="text-slate-600">Jenis surat</dt><dd class="font-medium">{{ $letter->letterType->name }}</dd>
                    <dt class="text-slate-600">Tanggal</dt><dd class="font-medium">{{ $letter->issued_on->locale('id')->translatedFormat('j F Y') }}</dd>
                </dl>
                <p class="mt-3 text-xs text-slate-600">Surat asli wajib bertanda tangan basah dan berstempel desa.</p>
            </div>
        @else
            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-5 text-amber-900">
                <p class="font-bold">Surat tidak ditemukan</p>
                <p class="mt-1 text-sm">Nomor dan tanggal tersebut tidak tercatat di buku agenda. Periksa kembali penulisannya atau hubungi kantor desa.</p>
            </div>
        @endif
    @endisset
</x-layouts.app>
