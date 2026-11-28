<x-layouts.staff title="Pengaturan desa">
    <form method="POST" action="{{ route('staff.settings.update') }}" class="max-w-4xl space-y-6">
        @csrf @method('PUT')
        <section class="card p-5">
            <h2 class="mb-4 font-semibold">Profil desa</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([
                    'village_name' => 'Nama desa (contoh: Desa Karang Bangun)', 'district' => 'Kecamatan (contoh: Kecamatan Gunung Malela)',
                    'regency' => 'Kabupaten', 'province' => 'Provinsi', 'village_address' => 'Alamat kantor desa',
                    'postal_code' => 'Kode pos', 'service_hours' => 'Jam layanan',
                ] as $key => $label)
                    <x-field :label="$label" :name="$key"><input id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $settings[$key]) }}" class="input"></x-field>
                @endforeach
            </div>
        </section>

        <section class="card p-5">
            <h2 class="font-semibold">Penomoran surat</h2>
            <p class="mb-4 text-sm text-slate-600">Kode yang tersedia: <code>{kode}</code> kode klasifikasi jenis surat, <code>{urut}</code> nomor urut, <code>{kode_desa}</code>, <code>{bulan_romawi}</code>, <code>{bulan}</code>, <code>{tahun}</code>.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Pola nomor surat" name="number_pattern" class="sm:col-span-2"><input id="number_pattern" name="number_pattern" value="{{ old('number_pattern', $settings['number_pattern']) }}" class="input font-mono"></x-field>
                <x-field label="Kode desa" name="village_code"><input id="village_code" name="village_code" value="{{ old('village_code', $settings['village_code']) }}" class="input font-mono"></x-field>
                <x-field label="Jumlah digit nomor urut" name="number_padding" hint="3 berarti 001, 002, …"><input id="number_padding" name="number_padding" type="number" min="1" max="6" value="{{ old('number_padding', $settings['number_padding']) }}" class="input"></x-field>
                <x-field label="Mode counter" name="counter_mode" class="sm:col-span-2">
                    <select id="counter_mode" name="counter_mode" class="input">
                        <option value="single" @selected($settings['counter_mode'] === 'single')>Satu nomor urut untuk semua jenis surat</option>
                        <option value="per_type" @selected($settings['counter_mode'] === 'per_type')>Nomor urut terpisah per jenis surat</option>
                    </select>
                </x-field>
            </div>
            @if ($sample)<p class="mt-3 text-sm text-slate-600">Contoh hasil saat ini: <code class="rounded bg-slate-100 px-2 py-1">{{ $sample }}</code></p>@endif
        </section>

        <section class="card p-5">
            <h2 class="mb-4 font-semibold">Batas waktu & data</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Batas perbaikan oleh warga (hari kalender)" name="revision_expiry_days" hint="3–7 hari. Lewat batas, pengajuan berstatus Perlu Perbaikan menjadi Kedaluwarsa."><input id="revision_expiry_days" name="revision_expiry_days" type="number" min="3" max="7" value="{{ old('revision_expiry_days', $settings['revision_expiry_days']) }}" class="input"></x-field>
                <x-field label="Batas pengajuan per akun per hari" name="max_requests_per_day" hint="0 = tanpa batas."><input id="max_requests_per_day" name="max_requests_per_day" type="number" min="0" value="{{ old('max_requests_per_day', $settings['max_requests_per_day']) }}" class="input"></x-field>
                <x-field label="Hapus data isian surat setelah (hari)" name="data_retention_days" hint="Dihitung sejak surat selesai. Setelah itu surat tidak bisa dicetak ulang."><input id="data_retention_days" name="data_retention_days" type="number" min="1" value="{{ old('data_retention_days', $settings['data_retention_days']) }}" class="input"></x-field>
                <x-field label="Pengingat surat belum diambil setelah (hari)" name="pickup_reminder_days"><input id="pickup_reminder_days" name="pickup_reminder_days" type="number" min="1" value="{{ old('pickup_reminder_days', $settings['pickup_reminder_days']) }}" class="input"></x-field>
            </div>
        </section>
        <div class="flex justify-end"><button class="btn-primary">Simpan pengaturan</button></div>
    </form>

    <section class="mt-6 max-w-4xl card p-5">
        <h2 class="font-semibold">Nomor urut terakhir tahun {{ now()->year }}</h2>
        <p class="text-sm text-slate-600">Isi sesuai nomor terakhir di buku agenda lama saat mulai memakai sistem. Surat berikutnya mendapat nomor setelahnya.</p>
        @php
            $scopes = $settings['counter_mode'] === 'per_type'
                ? $types->mapWithKeys(fn ($t) => ['type:'.$t->id => $t->name])->all()
                : ['all' => 'Semua jenis surat'];
        @endphp
        <div class="mt-4 space-y-2">
            @foreach ($scopes as $scope => $label)
                <form method="POST" action="{{ route('staff.settings.counter') }}" class="flex flex-wrap items-center gap-2">
                    @csrf @method('PUT')
                    <input type="hidden" name="year" value="{{ now()->year }}">
                    <input type="hidden" name="scope" value="{{ $scope }}">
                    <span class="w-64 text-sm">{{ $label }}</span>
                    <input name="last_number" type="number" min="0" value="{{ $counters[$scope]->last_number ?? 0 }}" class="input w-32">
                    <button class="btn-secondary btn-sm">Simpan</button>
                </form>
            @endforeach
        </div>
    </section>
</x-layouts.staff>
