@php
    use App\Models\Setting;
    $village = Setting::get('village_name');
    $hari = (int) Setting::get('data_retention_days');
    $wa = Setting::get('village_whatsapp');
    $simpan = [
        ['Akun, foto profil, dan data keluarga', 'Selama akun aktif. Terhapus saat akun atau data itu dihapus.'],
        ['Berkas pendukung', 'Hanya selama pengajuan diproses. Dihapus otomatis saat selesai, ditolak, kedaluwarsa, atau dibatalkan.'],
        ['Isian surat (termasuk NIK)', "Terenkripsi, dihapus otomatis {$hari} hari setelah pengajuan selesai, ditolak, kedaluwarsa, atau dibatalkan."],
        ['Buku agenda (nomor, jenis, tanggal, nama)', 'Permanen, sesuai aturan kearsipan.'],
        ['Pratinjau dan PDF sementara', 'Dihapus otomatis setelah dipakai.'],
    ];
@endphp
<x-layouts.app title="Kebijakan privasi" :full="true">
    <article class="mx-auto max-w-[808px] px-4 pt-10 pb-20 text-[17px] leading-[1.7] sm:px-6 sm:pt-12">
        <p class="eyebrow text-stempel">Diperbarui 29 November 2026</p>
        <h1 class="mt-1.5 text-[34px] leading-[1.15] font-extrabold tracking-[-0.03em] sm:text-[40px]">Kebijakan privasi</h1>
        <p class="mt-4 text-muted">Pemerintah {{ $village }} mengelola data Anda sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi. Halaman ini menjelaskan data apa yang disimpan, untuk apa, dan kapan dihapus.</p>

        <h2 class="mt-10 text-[22px] font-extrabold">Data yang kami simpan</h2>
        <ul class="mt-3 list-disc pl-[22px]">
            <li>Nama, NIK, nomor WhatsApp, dan foto profil (bila Anda mengunggahnya).</li>
            <li>Data orang yang Anda simpan untuk diajukan, misalnya anggota keluarga, dengan izin mereka.</li>
            <li>Isian formulir surat dan berkas pendukung yang Anda unggah.</li>
        </ul>
        <p class="mt-3">NIK disimpan terenkripsi dan tampil tersamar kepada petugas; setiap kali petugas melihat NIK lengkap, tindakan itu tercatat. Kami tidak meminta foto KTP atau KK, dan tidak menyimpan database kependudukan.</p>

        <h2 class="mt-10 text-[22px] font-extrabold">Untuk apa data dipakai</h2>
        <p class="mt-3">Hanya untuk membuat surat keterangan yang Anda ajukan, memeriksa identitas saat akun diaktifkan, dan mencatat surat di buku agenda desa. Data tidak dibagikan ke pihak lain.</p>

        <h2 class="mt-10 text-[22px] font-extrabold">Berapa lama data disimpan</h2>
        <div class="mt-3.5 overflow-hidden rounded-[14px] border-[1.5px] border-line bg-white">
            <table class="w-full border-collapse text-[15px] leading-normal">
                <tbody>
                    @foreach ($simpan as [$data, $lama])
                        <tr class="border-t border-[#E4E9E5] first:border-t-0">
                            <th scope="row" class="w-[45%] px-4 py-3.5 text-left align-top font-semibold">{{ $data }}</th>
                            <td class="px-4 py-3.5 text-[#3B4740]">{{ $lama }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 class="mt-10 text-[22px] font-extrabold">Hak Anda</h2>
        <ul class="mt-3 list-disc pl-[22px]">
            <li>Melihat dan mengunduh semua data Anda di menu <strong>Akun › Data saya</strong>.</li>
            <li>Mengubah nomor WhatsApp, kata sandi, foto profil, dan data keluarga kapan saja.</li>
            <li>Menghapus akun di menu <strong>Akun › Hapus akun</strong>. Buku agenda surat yang sudah terbit tetap disimpan sesuai aturan kearsipan.</li>
            <li>Nama dan NIK akun diperbaiki lewat kantor desa.</li>
        </ul>

        <h2 class="mt-10 text-[22px] font-extrabold">Bila terjadi kebocoran data</h2>
        <p class="mt-3">Desa memberi tahu warga yang terdampak paling lambat 3 × 24 jam setelah kebocoran diketahui, beserta langkah yang perlu Anda ambil.</p>

        <h2 class="mt-10 text-[22px] font-extrabold">Pertanyaan</h2>
        <p class="mt-3">Hubungi kantor {{ $village }} di {{ Setting::get('village_address') }}@if ($wa) atau lewat <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="link">WhatsApp desa</a>@endif.</p>
    </article>
</x-layouts.app>
