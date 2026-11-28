<x-layouts.app :wide="true">
    <section class="overflow-hidden rounded-2xl bg-gradient-to-br from-brand-600 to-brand-800 px-6 py-10 text-white sm:px-10">
        <p class="text-sm font-medium text-brand-200">{{ \App\Models\Setting::get('village_name') }}</p>
        <h1 class="mt-2 max-w-xl text-3xl font-bold leading-tight sm:text-4xl">Urus surat desa dari rumah.</h1>
        <p class="mt-3 max-w-xl text-brand-100">Ajukan surat keterangan secara online, pantau prosesnya, lalu ambil surat yang sudah ditandatangani di kantor desa.</p>
        <div class="mt-6 flex flex-wrap gap-3">
            @auth
                <a href="{{ auth()->user()->isStaff() ? route('staff.dashboard') : route('citizen.dashboard') }}" class="btn bg-white text-brand-800 hover:bg-brand-50">Buka beranda saya</a>
            @else
                <a href="{{ route('register') }}" class="btn bg-white text-brand-800 hover:bg-brand-50">Daftar akun</a>
                <a href="{{ route('login') }}" class="btn border border-white/40 text-white hover:bg-white/10">Masuk</a>
            @endauth
        </div>
    </section>

    <section class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4">
        @foreach ([
            ['1', 'Daftar', 'Isi nama, NIK, dan nomor WhatsApp. Petugas desa mengaktifkan akun Anda.'],
            ['2', 'Ajukan', 'Pilih jenis surat dan isi datanya. Anda bisa mengajukan untuk anggota keluarga.'],
            ['3', 'Pantau', 'Lihat progres di beranda: diperiksa, disetujui, ditandatangani.'],
            ['4', 'Ambil', 'Saat status Siap Diambil, datang ke kantor desa dengan kode pengajuan.'],
        ] as [$n, $t, $d])
            <div class="card p-5">
                <span class="flex size-8 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-800">{{ $n }}</span>
                <h2 class="mt-3 font-semibold">{{ $t }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $d }}</p>
            </div>
        @endforeach
    </section>

    <section class="mt-8">
        <div class="flex items-end justify-between">
            <h2 class="text-lg font-bold">Jenis surat yang dilayani</h2>
            <a href="{{ route('public.requirements') }}" class="link text-sm">Lihat syaratnya →</a>
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($types as $type)
                <div class="card p-4">
                    <p class="font-semibold">{{ $type->name }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $type->description }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="mt-8 card flex flex-col items-start justify-between gap-3 p-5 sm:flex-row sm:items-center">
        <div>
            <h2 class="font-semibold">Menerima surat dari desa ini?</h2>
            <p class="text-sm text-slate-600">Cek apakah nomor surat terdaftar di buku agenda desa.</p>
        </div>
        <a href="{{ route('public.verify') }}" class="btn-secondary">Cek keaslian surat</a>
    </section>
</x-layouts.app>
