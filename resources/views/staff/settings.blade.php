<x-layouts.staff title="Pengaturan desa">
    <section class="card max-w-4xl p-5">
        <h2 class="text-lg font-extrabold">Logo desa</h2>
        <p class="text-sm text-muted">Tampil di kepala halaman, panel petugas, dan ikon tab browser. Belum dipakai di kop surat.</p>
        <div class="mt-4 flex flex-wrap items-center gap-5">
            <x-logo class="size-24 border-[1.5px] border-line" />
            <form method="POST" action="{{ route('staff.settings.logo') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
                @csrf
                <x-field label="Unggah logo baru" name="logo" hint="PNG, JPG, atau WebP, paling besar 1 MB. Disimpan ulang otomatis tanpa metadata.">
                    <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" required class="input">
                </x-field>
                <button class="btn-primary">Unggah</button>
            </form>
            @if (\App\Models\Setting::get('logo_path'))
                <form method="POST" action="{{ route('staff.settings.logo.remove') }}">
                    @csrf @method('DELETE')
                    <button class="btn-ghost btn-sm">Hapus logo</button>
                </form>
            @endif
        </div>
    </section>

    <form method="POST" action="{{ route('staff.settings.update') }}" class="mt-6 max-w-4xl space-y-6">
        @csrf @method('PUT')
        <section class="card p-5">
            <h2 class="mb-4 text-lg font-extrabold">Profil desa</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([
                    'village_name' => 'Nama desa (contoh: Desa Karang Bangun)', 'district' => 'Kecamatan (contoh: Kecamatan Gunung Malela)',
                    'regency' => 'Kabupaten', 'province' => 'Provinsi', 'village_address' => 'Alamat kantor desa',
                    'postal_code' => 'Kode pos', 'service_hours' => 'Jam layanan',
                ] as $key => $label)
                    <x-field :label="$label" :name="$key"><input id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $settings[$key]) }}" class="input"></x-field>
                @endforeach
                <x-field label="Nomor WhatsApp desa" name="village_whatsapp" hint="Untuk tombol “Tanya lewat WhatsApp” di halaman depan. Boleh dikosongkan.">
                    <input id="village_whatsapp" name="village_whatsapp" type="tel" inputmode="tel" placeholder="0812 3456 7890" value="{{ old('village_whatsapp', $settings['village_whatsapp'] ? \App\Support\Phone::display($settings['village_whatsapp']) : '') }}" class="input font-mono">
                </x-field>
            </div>
        </section>

        <section class="card p-5" x-data="brandColor(@js(old('brand_color', $settings['brand_color'])))">
            <h2 class="text-lg font-extrabold">Warna utama</h2>
            <p class="text-sm text-muted">Dipakai di menu, tombol, dan kepala halaman. Warna yang terlalu terang ditolak agar teks putih tetap terbaca.</p>
            <div class="mt-4 flex flex-wrap items-center gap-5">
                <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Pilihan warna">
                    @foreach (['#1E4D3A' => 'Hijau dinas', '#1F4E79' => 'Biru tua', '#8E2C1B' => 'Merah bata', '#4A3191' => 'Ungu', '#3D3D3D' => 'Abu arang'] as $hex => $name)
                        <button type="button" role="radio" x-bind:aria-checked="color.toUpperCase() === '{{ $hex }}'" x-on:click="color = '{{ $hex }}'" aria-label="{{ $name }}"
                            class="size-11 rounded-xl border-[3px] shadow-[inset_0_0_0_3px_#fff]" style="background: {{ $hex }}"
                            x-bind:class="color.toUpperCase() === '{{ $hex }}' ? 'border-ink' : 'border-white'"></button>
                    @endforeach
                </div>
                <label class="flex items-center gap-2 text-sm font-semibold">Warna lain
                    <input type="color" x-model="color" class="h-11 w-14 cursor-pointer rounded-lg border-[1.5px] border-line-strong bg-white p-1">
                </label>
                <input type="hidden" name="brand_color" x-bind:value="color">
                <div class="flex items-center gap-3">
                    <span class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-bold text-white" x-bind:style="'background:' + color">Contoh tombol</span>
                    <span class="text-sm">
                        <span class="kode block" x-text="color.toUpperCase() + ' · kontras ' + ratio().toFixed(1).replace('.', ',') + ':1'"></span>
                        <span class="font-bold" x-bind:class="ok() ? 'text-brand-800' : 'text-bahaya-800'" x-text="ok() ? 'Lolos, teks putih terbaca' : 'Ditolak, teks putih sulit dibaca'"></span>
                    </span>
                </div>
            </div>
            @error('brand_color')<p class="mt-2 text-sm font-semibold text-bahaya-800">{{ $message }}</p>@enderror
        </section>

        <section class="card p-5">
            <h2 class="font-semibold">Penomoran surat</h2>
            <p class="mb-4 text-sm text-muted">Kode yang tersedia: <code>{kode}</code> kode klasifikasi jenis surat, <code>{urut}</code> nomor urut, <code>{kode_desa}</code>, <code>{bulan_romawi}</code>, <code>{bulan}</code>, <code>{tahun}</code>.</p>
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
            @if ($sample)<p class="mt-3 text-sm text-muted">Contoh hasil saat ini: <code class="rounded bg-page px-2 py-1">{{ $sample }}</code></p>@endif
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
        <p class="text-sm text-muted">Isi sesuai nomor terakhir di buku agenda lama saat mulai memakai sistem. Surat berikutnya mendapat nomor setelahnya.</p>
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
