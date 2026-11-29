@php use App\Support\Phone; @endphp
<x-layouts.app title="Data saya" :back="route('citizen.account')">
    <a href="{{ route('citizen.account') }}" class="link hidden text-sm sm:inline">← Akun saya</a>
    <p class="eyebrow sm:mt-2">Hak atas data pribadi</p>
    <h1 class="text-xl font-bold">Data yang kami simpan tentang Anda</h1>
    <p class="mt-1 text-sm text-muted">Semua isian ditampilkan di sini. Data tersimpan terenkripsi; isian pengajuan dihapus otomatis setelah masa simpan berakhir.</p>

    <a href="{{ route('citizen.account.export') }}" class="btn-primary mt-4 w-full sm:w-auto"><x-icon name="download" /> Unduh semua (JSON)</a>

    <section class="card mt-5">
        <h2 class="flex items-center gap-2 border-b border-line px-5 py-3.5 font-semibold"><x-icon name="user" class="size-4 text-brand-700" /> Akun</h2>
        <dl class="divide-y divide-line text-sm">
            @foreach ([
                'Nama' => $user->name,
                'NIK' => $user->maskedNik(),
                'Nomor WhatsApp' => Phone::display($user->phone),
                'Status' => $user->status->label(),
                'Terdaftar' => $user->created_at->translatedFormat('j F Y'),
                'Menyetujui kebijakan privasi' => $user->privacy_accepted_at?->translatedFormat('j F Y H:i') ?? '—',
                'Foto profil' => $user->hasPhoto() ? 'Ada' : 'Tidak ada',
            ] as $k => $v)
                <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-muted">{{ $k }}</dt><dd class="text-right font-medium">{{ $v }}</dd></div>
            @endforeach
        </dl>
        <p class="border-t border-line px-5 py-3 text-xs text-muted">NIK lengkap ada di file unduhan.</p>
    </section>

    <section class="card mt-4">
        <h2 class="flex items-center gap-2 border-b border-line px-5 py-3.5 font-semibold"><x-icon name="users" class="size-4 text-brand-700" /> Data keluarga ({{ $persons->count() }})</h2>
        <ul class="divide-y divide-line text-sm">
            @forelse ($persons as $p)
                <li class="flex items-center justify-between gap-3 px-5 py-3">
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ $p->name }}</p>
                        <p class="kode text-xs text-muted">{{ \App\Support\Nik::mask($p->nik) }}</p>
                    </div>
                    <span class="tag bg-page text-muted">{{ $p->relationship->label() }}</span>
                </li>
            @empty
                <li class="px-5 py-4 text-muted">Belum ada.</li>
            @endforelse
        </ul>
    </section>

    <section class="card mt-4">
        <h2 class="flex items-center gap-2 border-b border-line px-5 py-3.5 font-semibold"><x-icon name="doc" class="size-4 text-brand-700" /> Pengajuan ({{ $requests->count() }})</h2>
        <ul class="divide-y divide-line text-sm">
            @forelse ($requests as $r)
                <li class="flex items-center justify-between gap-3 px-5 py-3">
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ $r->letterType->name }}</p>
                        <p class="text-xs text-muted"><span class="kode">{{ $r->code }}</span> · {{ $r->subject_name }} · {{ $r->created_at->translatedFormat('j M Y') }}</p>
                        @if ($r->data_purged_at)
                            <p class="mt-0.5 text-xs text-muted">Isian sudah dihapus {{ $r->data_purged_at->translatedFormat('j M Y') }}</p>
                        @endif
                    </div>
                    <x-status-badge :status="$r->status" />
                </li>
            @empty
                <li class="px-5 py-4 text-muted">Belum ada.</li>
            @endforelse
        </ul>
    </section>

    <p class="mt-5 text-xs text-muted">Ada data yang salah? Nama dan NIK diperbaiki lewat kantor desa; data keluarga bisa Anda ubah sendiri. Untuk menghapus semuanya, buka <a href="{{ route('citizen.account') }}" class="link">Akun saya → Hapus akun</a>.</p>
</x-layouts.app>
