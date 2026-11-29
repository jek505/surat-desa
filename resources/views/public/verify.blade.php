@php
    $village = \App\Models\Setting::get('village_name');
    $r = [
        'valid' => ['Surat terdaftar dan sah', 'Sudah ditandatangani dan distempel.', 'bg-brand-100', 'text-brand-800', 'border-brand-700', 'check',
            'Cocokkan nama tersamar di atas dengan nama pada surat fisik. Huruf pertama dan panjang setiap kata harus sama.'],
        'unsigned' => ['Terdaftar, tetapi belum sah', 'Nomor sudah keluar, tanda tangan Kepala Desa belum ada.', 'bg-kuning-50', 'text-kuning-900', 'border-kuning-700', 'clock',
            'Surat dengan nomor ini belum boleh dipakai. Jangan terima surat ini sampai statusnya sah.'],
        'cancelled' => ['Surat ini sudah DIBATALKAN', 'Surat tidak berlaku lagi.', 'bg-bahaya-50', 'text-bahaya-800', 'border-bahaya', 'x',
            'Minta pemegang surat menghubungi kantor desa.'],
        'not_found' => ['Nomor tidak ditemukan di buku agenda', 'Tidak ada surat dengan nomor dan tanggal tersebut.', 'bg-[#e8ece9]', 'text-[#3b4740]', 'border-line-strong', 'help',
            null],
    ];
@endphp
<x-layouts.app title="Cek keaslian surat" :wide="true">
    <div class="flex flex-wrap items-start gap-10 py-6">
        <div class="min-w-0 flex-[1_1_400px]">
            <div class="w-[150px]"><x-pati pose="cek" /></div>
            <h1 class="mt-4 text-[34px] leading-tight font-extrabold tracking-[-0.03em] sm:text-[40px]">Cek keaslian surat</h1>
            <p class="mt-2.5 max-w-[460px] text-[17px] leading-relaxed text-muted">Untuk bank, sekolah, atau kepolisian yang menerima surat dari {{ $village }}. Hasil cek tidak menampilkan data pribadi selain nama tersamar.</p>

            <form method="POST" action="{{ route('public.verify.check') }}" class="mt-7 flex max-w-[460px] flex-col gap-4">
                @csrf
                <x-field label="Nomor surat" name="number" hint="Tertulis di bawah judul surat." :required="true">
                    <input id="number" name="number" value="{{ old('number', request('number')) }}" required class="input font-mono text-[17px]" placeholder="510/012/{{ \App\Models\Setting::get('village_code') }}/XI/{{ now()->year }}">
                </x-field>
                <x-field label="Tanggal surat" name="issued_on" :required="true">
                    <input id="issued_on" name="issued_on" type="date" value="{{ old('issued_on', request('issued_on')) }}" max="{{ today()->toDateString() }}" required class="input text-[17px]">
                </x-field>
                <button class="btn-primary py-3.5 text-base"><x-icon name="search" class="size-[18px]" stroke-width="2.2" />Cek surat</button>
                <p class="text-[13px] text-muted">Dibatasi 10 kali per menit untuk mencegah penebakan nomor.</p>
            </form>
        </div>

        <div class="min-w-0 flex-[1_1_400px]">
            @isset($checked)
                @php [$judul, $sub, $bg, $fg, $border, $icon, $saran] = $r[$result]; @endphp
                <section role="status" class="anim-muncul overflow-hidden rounded-[18px] border-2 bg-white {{ $border }}">
                    <div class="flex items-center gap-3.5 px-5 py-5 {{ $bg }}">
                        <span class="flex size-[52px] shrink-0 items-center justify-center rounded-full border-[3px] border-current {{ $fg }}"><x-icon :name="$icon" class="size-[26px]" stroke-width="2.6" /></span>
                        <div><p class="text-xl font-extrabold {{ $fg }}">{{ $judul }}</p><p class="mt-0.5 text-sm text-[#3b4740]">{{ $sub }}</p></div>
                    </div>
                    @if ($letter)
                        <dl class="grid grid-cols-[120px_1fr] gap-y-3 px-5 py-5 text-[15px]">
                            <dt class="text-muted">Nomor</dt><dd class="kode">{{ $letter->number }}</dd>
                            <dt class="text-muted">Jenis surat</dt><dd class="font-semibold">{{ $letter->letterType->name }}</dd>
                            <dt class="text-muted">Tanggal</dt><dd>{{ $letter->issued_on->translatedFormat('j F Y') }}</dd>
                            <dt class="text-muted">Atas nama</dt><dd class="kode text-lg">{{ $maskedName }}</dd>
                        </dl>
                        <p class="border-t border-[#e4e9e5] px-5 py-3.5 text-sm leading-normal text-[#3b4740]">{{ $saran }}</p>
                    @else
                        <p class="px-5 py-5 text-[15px] leading-relaxed text-[#3b4740]">Periksa lagi penulisan nomor, termasuk garis miring dan angka nol. Bila tetap tidak ditemukan, hubungi kantor {{ $village }} sebelum menerima surat ini.</p>
                    @endif
                </section>
            @else
                <div class="rounded-[18px] border-2 border-dashed border-line-strong bg-white p-6 text-[15px] leading-relaxed text-muted">
                    <p class="font-bold text-ink">Hasil cek muncul di sini.</p>
                    <p class="mt-1">Sistem menjawab apakah surat terdaftar, sudah sah, atau dibatalkan, beserta nama pemegang yang disamarkan.</p>
                </div>
            @endisset
        </div>
    </div>
</x-layouts.app>
