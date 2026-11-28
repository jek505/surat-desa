<x-layouts.app title="Kebijakan privasi">
    <article class="card space-y-4 p-6 text-sm leading-relaxed text-slate-700">
        <h1 class="text-xl font-bold text-slate-900">Kebijakan privasi</h1>
        <p>Layanan surat {{ \App\Models\Setting::get('village_name') }} mengumpulkan data pribadi hanya untuk membuat surat keterangan yang Anda ajukan, sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>
        <h2 class="font-semibold text-slate-900">Data yang dikumpulkan</h2>
        <ul class="list-inside list-disc">
            <li>Data akun: nama, NIK, nomor WhatsApp, dan kata sandi (tersimpan terenkripsi).</li>
            <li>Data surat: data diri orang yang dibuatkan surat, keperluan, dan berkas pendukung bila diminta.</li>
        </ul>
        <h2 class="font-semibold text-slate-900">Perlindungan dan masa simpan</h2>
        <ul class="list-inside list-disc">
            <li>NIK disimpan terenkripsi dan hanya ditampilkan tersamar kepada petugas. Setiap kali petugas melihat NIK lengkap, tindakan itu tercatat.</li>
            <li>Berkas pendukung dihapus otomatis setelah pengajuan selesai diproses.</li>
            <li>Data isian surat dihapus otomatis {{ \App\Models\Setting::get('data_retention_days') }} hari setelah surat selesai. Buku agenda (nomor, jenis, tanggal, dan nama) tetap disimpan sebagai arsip resmi desa.</li>
            <li>Sistem tidak menyimpan database kependudukan dan tidak meminta foto KTP atau KK.</li>
        </ul>
        <h2 class="font-semibold text-slate-900">Hak Anda</h2>
        <p>Anda dapat mengubah atau menghapus data anggota keluarga yang tersimpan di akun kapan saja. Untuk mengubah nama/NIK akun atau menghapus akun, hubungi kantor desa.</p>
    </article>
</x-layouts.app>
