<x-layouts.staff title="Input surat manual">
    <a href="{{ route('staff.agenda.index') }}" class="link text-sm">← Buku agenda</a>
    <div class="mt-3 max-w-2xl card p-5">
        <p class="text-sm text-slate-600">Untuk surat yang terpaksa dibuat di luar sistem (misalnya listrik atau internet padam). Sistem menolak nomor yang sudah ada. Counter hanya naik bila nomor urut manual lebih besar dari counter saat ini.</p>
        <form method="POST" action="{{ route('staff.agenda.manual.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
            @csrf
            <x-field label="Jenis surat" name="letter_type_id" required class="sm:col-span-2">
                <select id="letter_type_id" name="letter_type_id" class="input" required>
                    @foreach ($types as $t)<option value="{{ $t->id }}" @selected(old('letter_type_id') == $t->id)>{{ $t->name }}</option>@endforeach
                </select>
            </x-field>
            <x-field label="Nomor surat lengkap" name="number" required><input id="number" name="number" value="{{ old('number') }}" class="input font-mono" required></x-field>
            <x-field label="Nomor urut" name="sequence" hint="Angka urut di dalam nomor surat, misalnya 12." required><input id="sequence" name="sequence" type="number" min="1" value="{{ old('sequence') }}" class="input" required></x-field>
            <x-field label="Tanggal surat" name="issued_on" required><input id="issued_on" name="issued_on" type="date" value="{{ old('issued_on', today()->toDateString()) }}" class="input" required></x-field>
            <x-field label="Nama dalam surat" name="subject_name" required><input id="subject_name" name="subject_name" value="{{ old('subject_name') }}" class="input" required></x-field>
            <x-field label="Nama penandatangan" name="signatory_name"><input id="signatory_name" name="signatory_name" value="{{ old('signatory_name') }}" class="input"></x-field>
            <x-field label="Jabatan penandatangan" name="signatory_title"><input id="signatory_title" name="signatory_title" value="{{ old('signatory_title') }}" class="input"></x-field>
            <div class="sm:col-span-2 flex justify-end"><button class="btn-primary">Simpan ke buku agenda</button></div>
        </form>
    </div>
</x-layouts.staff>
