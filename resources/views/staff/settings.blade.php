{{-- Mockup "Pengaturan desa". Kolom pengaturan memakai form="form-pengaturan" agar unggah logo (form sendiri) bisa berada di bagian Identitas. --}}
@php
    use App\Models\Setting;
    use App\Support\Phone;
    $ctl = 'block w-full min-h-11 rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 text-[15px] font-normal text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
    $lbl = 'flex flex-col gap-1.5 text-sm font-semibold';
    $err = fn ($k) => $errors->first($k);
    $logo = (bool) Setting::get('logo_path');
    $scopes = $settings['counter_mode'] === 'per_type'
        ? $types->mapWithKeys(fn ($t) => ['type:'.$t->id => $t->name])->all()
        : ['all' => 'Semua jenis surat'];
@endphp
<x-layouts.staff title="Pengaturan desa">
    <div class="flex max-w-[1000px] flex-col gap-[18px]">
        {{-- Identitas desa --}}
        <section class="rounded-2xl border-[1.5px] border-line bg-white p-[22px]" x-data="{ logo: @js($errors->has('logo')) }">
            <h2 class="text-[17px] font-extrabold">Identitas desa</h2>
            <div class="mt-4 flex flex-wrap items-start gap-5">
                <div class="flex flex-none flex-col items-center gap-2">
                    @if ($logo)
                        <x-logo class="size-24 border-[1.5px] border-line" />
                    @else
                        <span class="flex size-24 items-center justify-center rounded-full border-2 border-dashed border-line-strong font-mono text-xs text-muted">LOGO</span>
                    @endif
                    <button type="button" @click="logo = ! logo" :aria-expanded="logo" class="tekan min-h-[38px] rounded-lg border-[1.5px] border-brand-700 bg-white px-3 text-[13px] font-bold text-brand-700 hover:bg-brand-50">{{ $logo ? 'Ganti logo' : 'Unggah logo' }}</button>
                    <span class="text-center text-xs text-muted">PNG atau JPG,<br>paling besar 2 MB</span>
                </div>
                <div class="grid min-w-0 flex-[1_1_360px] grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-3.5">
                    @foreach ([
                        'village_name' => 'Nama desa', 'village_code' => 'Kode desa', 'district' => 'Kecamatan', 'regency' => 'Kabupaten',
                        'province' => 'Provinsi', 'postal_code' => 'Kode pos', 'village_address' => 'Alamat kantor',
                    ] as $key => $label)
                        <label class="{{ $lbl }}">{{ $label }}
                            <input form="form-pengaturan" name="{{ $key }}" value="{{ old($key, $settings[$key]) }}" class="{{ $ctl }} {{ $key === 'village_code' ? 'font-mono' : '' }}">
                            @if ($err($key))<span class="text-xs text-bahaya-800">{{ $err($key) }}</span>@endif
                        </label>
                    @endforeach
                    <label class="{{ $lbl }}">WhatsApp desa
                        <input form="form-pengaturan" name="village_whatsapp" type="tel" inputmode="tel" placeholder="0812-3456-7890" value="{{ old('village_whatsapp', $settings['village_whatsapp'] ? Phone::display($settings['village_whatsapp']) : '') }}" class="{{ $ctl }} font-mono">
                        @if ($err('village_whatsapp'))<span class="text-xs text-bahaya-800">{{ $err('village_whatsapp') }}</span>@endif
                    </label>
                </div>
            </div>
            <div x-show="logo" x-cloak class="buka mt-5 border-t border-[#E4E9E5] pt-5">
                <p class="mb-4 text-sm text-muted">Tampil di kepala halaman, panel petugas, dan ikon tab browser. Belum dipakai di kop surat. Logo bisa diperkecil sampai seluruhnya masuk lingkaran; area kotak-kotak berarti transparan.</p>
                <x-pemotong-gambar :action="route('staff.settings.logo')" name="logo" objek="logo" mode="contain" keluaran="image/png"
                    :ada-gambar="$logo" :hapus-action="route('staff.settings.logo.remove')"
                    catatan-hapus="Lambang huruf awal nama desa akan dipakai sebagai gantinya."
                    :pratinjau="[[96, 'Pengaturan'], [40, 'Kepala halaman'], [20, 'Tab browser']]">
                    <x-logo class="size-24 border-[1.5px] border-line" />
                </x-pemotong-gambar>
            </div>
        </section>

        {{-- Warna utama --}}
        <section class="rounded-2xl border-[1.5px] border-line bg-white p-[22px]" x-data="brandColor(@js(old('brand_color', $settings['brand_color'])))">
            <h2 class="text-[17px] font-extrabold">Warna utama</h2>
            <p class="mt-1 text-sm text-muted">Dipakai di menu, tombol, dan kepala halaman. Warna yang terlalu terang ditolak agar teks tetap terbaca.</p>
            <div class="mt-3.5 flex flex-wrap items-center gap-5">
                <div class="flex flex-wrap gap-2.5" role="radiogroup" aria-label="Pilihan warna">
                    @foreach (['#1E4D3A' => 'Hijau dinas', '#1F4E79' => 'Biru tua', '#8E2C1B' => 'Merah bata', '#4A3191' => 'Ungu', '#3D3D3D' => 'Abu arang'] as $hex => $name)
                        <button type="button" role="radio" x-bind:aria-checked="color.toUpperCase() === '{{ $hex }}'" @click="color = '{{ $hex }}'" aria-label="{{ $name }}"
                            class="size-12 rounded-xl border-[3px] shadow-[inset_0_0_0_3px_#fff]" style="background: {{ $hex }}"
                            x-bind:class="color.toUpperCase() === '{{ $hex }}' ? 'border-ink' : 'border-transparent'"></button>
                    @endforeach
                    <label class="relative size-12 cursor-pointer overflow-hidden rounded-xl border-[1.5px] border-dashed border-line-strong" title="Warna lain">
                        <span class="sr-only">Warna lain</span>
                        <input type="color" x-model="color" class="absolute inset-0 size-full cursor-pointer opacity-0">
                        <span class="flex size-full items-center justify-center text-lg font-bold text-muted">+</span>
                    </label>
                </div>
                <input type="hidden" form="form-pengaturan" name="brand_color" x-bind:value="color">
                <div class="flex flex-[1_1_280px] items-center gap-3">
                    <span class="inline-flex min-h-11 flex-none items-center rounded-[10px] px-[18px] text-[15px] font-bold text-white" x-bind:style="'background:' + color">Contoh tombol</span>
                    <span class="text-sm">
                        <span class="block font-mono font-bold" x-text="color.toUpperCase() + ' · kontras ' + ratio().toFixed(1).replace('.', ',') + ':1'"></span>
                        <span class="inline-flex items-center gap-1.5 font-bold" x-bind:class="ok() ? 'text-brand-700' : 'text-bahaya-800'">
                            <span x-show="ok()"><x-icon name="check" class="size-4" stroke-width="2.6" /></span><span x-show="! ok()"><x-icon name="x" class="size-4" stroke-width="2.6" /></span>
                            <span x-text="ok() ? 'Lolos, teks putih terbaca' : 'Ditolak, teks putih sulit dibaca'"></span>
                        </span>
                    </span>
                </div>
            </div>
            @if ($err('brand_color'))<p class="mt-2 text-sm font-semibold text-bahaya-800">{{ $err('brand_color') }}</p>@endif
        </section>

        {{-- Penomoran surat --}}
        <section class="rounded-2xl border-[1.5px] border-line bg-white p-[22px]" x-data="{ pola: @js(old('number_pattern', $settings['number_pattern'])), digit: @js((int) old('number_padding', $settings['number_padding'])),
                contoh() {
                    const d = new Date(), rom = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'][d.getMonth()];
                    return Object.entries({ '{kode}': '470', '{urut}': '1'.padStart(Math.max(1, this.digit), '0'), '{kode_desa}': @js($settings['village_code']),
                        '{bulan_romawi}': rom, '{bulan}': String(d.getMonth() + 1).padStart(2, '0'), '{tahun}': String(d.getFullYear()) })
                        .reduce((s, [k, v]) => s.split(k).join(v), this.pola);
                } }">
            <h2 class="text-[17px] font-extrabold">Penomoran surat</h2>
            <div class="mt-3.5 grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-3.5">
                <label class="{{ $lbl }} col-span-full">Pola nomor
                    <input form="form-pengaturan" name="number_pattern" x-model="pola" class="{{ $ctl }} min-h-[46px] font-mono text-base font-bold">
                    <span class="text-[13px] font-normal text-muted">Hasilnya: <span class="font-mono font-bold text-ink" x-text="contoh()"></span> · kode tersedia: {kode} {urut} {kode_desa} {bulan_romawi} {bulan} {tahun}</span>
                    @if ($err('number_pattern'))<span class="text-xs text-bahaya-800">{{ $err('number_pattern') }}</span>@endif
                </label>
                <label class="{{ $lbl }}">Penghitung
                    <select form="form-pengaturan" name="counter_mode" class="{{ $ctl }}">
                        <option value="single" @selected($settings['counter_mode'] === 'single')>Satu untuk semua jenis surat</option>
                        <option value="per_type" @selected($settings['counter_mode'] === 'per_type')>Terpisah per jenis surat</option>
                    </select>
                </label>
                <label class="{{ $lbl }}">Jumlah digit nomor urut
                    <input form="form-pengaturan" name="number_padding" type="number" min="1" max="6" x-model.number="digit" class="{{ $ctl }} font-mono">
                </label>
            </div>
            <div class="mt-4 rounded-xl bg-page p-4">
                <p class="text-sm font-bold">Nomor urut terakhir {{ now()->year }}</p>
                <p class="text-[13px] text-muted">Isi sesuai nomor terakhir di buku agenda lama saat mulai memakai sistem. Surat berikutnya mendapat nomor setelahnya.</p>
                <div class="mt-3 flex flex-col gap-2">
                    @foreach ($scopes as $scope => $label)
                        <form method="POST" action="{{ route('staff.settings.counter') }}" class="flex flex-wrap items-center gap-2">
                            @csrf @method('PUT')
                            <input type="hidden" name="year" value="{{ now()->year }}">
                            <input type="hidden" name="scope" value="{{ $scope }}">
                            <span class="w-60 text-sm">{{ $label }}</span>
                            <input name="last_number" type="number" min="0" value="{{ $counters[$scope]->last_number ?? 0 }}" aria-label="Nomor urut terakhir {{ $label }}" class="min-h-10 w-28 rounded-lg border-[1.5px] border-line-strong bg-white px-2.5 font-mono text-base font-bold">
                            <button class="min-h-10 rounded-lg border-[1.5px] border-brand-700 bg-white px-3 text-sm font-bold text-brand-700 hover:bg-brand-50">Simpan</button>
                        </form>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Layanan --}}
        <section class="rounded-2xl border-[1.5px] border-line bg-white p-[22px]">
            <h2 class="text-[17px] font-extrabold">Layanan</h2>
            <div class="mt-3.5 grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-3.5">
                <label class="{{ $lbl }}">Jam layanan
                    <input form="form-pengaturan" name="service_hours" value="{{ old('service_hours', $settings['service_hours']) }}" class="{{ $ctl }}">
                </label>
                <label class="{{ $lbl }}">Batas waktu perbaikan
                    <select form="form-pengaturan" name="revision_expiry_days" class="{{ $ctl }}">
                        @foreach ([7, 6, 5, 4, 3] as $n)<option value="{{ $n }}" @selected((int) old('revision_expiry_days', $settings['revision_expiry_days']) === $n)>{{ $n }} hari</option>@endforeach
                    </select>
                </label>
                <label class="{{ $lbl }}">Batas pengajuan per akun per hari
                    <input form="form-pengaturan" name="max_requests_per_day" type="number" min="0" value="{{ old('max_requests_per_day', $settings['max_requests_per_day']) }}" class="{{ $ctl }} font-mono">
                    <span class="text-xs font-normal text-muted">0 berarti tanpa batas.</span>
                </label>
                <label class="{{ $lbl }}">Pengingat belum diambil setelah (hari)
                    <input form="form-pengaturan" name="pickup_reminder_days" type="number" min="1" value="{{ old('pickup_reminder_days', $settings['pickup_reminder_days']) }}" class="{{ $ctl }} font-mono">
                </label>
                <label class="{{ $lbl }}">Hapus data isian setelah (hari)
                    <input form="form-pengaturan" name="data_retention_days" type="number" min="1" value="{{ old('data_retention_days', $settings['data_retention_days']) }}" class="{{ $ctl }} font-mono">
                    <span class="text-xs font-normal text-muted">Dihitung sejak surat selesai. Setelahnya surat tidak bisa dicetak ulang.</span>
                </label>
            </div>
        </section>

        <form method="POST" action="{{ route('staff.settings.update') }}" id="form-pengaturan">
            @csrf @method('PUT')
            <button class="tekan min-h-[50px] rounded-xl bg-brand-700 px-[22px] text-[15px] font-bold text-white hover:bg-brand-800">Simpan pengaturan</button>
        </form>
    </div>
</x-layouts.staff>
