@php use App\Support\Phone; @endphp
<x-layouts.warga title="Data saya">
    <x-slot:kepala>
        <x-warga.kepala :back="route('citizen.account')" back-label="Akun" step="Hak atas data pribadi" title="Data yang disimpan desa tentang Anda" />
    </x-slot:kepala>

    <p class="text-sm leading-normal text-muted">Semua isian ditampilkan di sini. Data tersimpan terenkripsi; isian pengajuan dihapus otomatis setelah masa simpan berakhir.</p>

    <section class="overflow-hidden rounded-2xl border-[1.5px] border-line bg-white">
        <h2 class="flex items-center gap-2 border-b border-line px-4 py-3.5 text-[15px] font-extrabold"><x-icon name="user" class="size-4 text-brand-700" /> Akun</h2>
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
                <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted">{{ $k }}</dt><dd class="text-right font-medium">{{ $v }}</dd></div>
            @endforeach
        </dl>
        <p class="border-t border-line px-4 py-3 text-xs text-muted">NIK lengkap ada di file unduhan.</p>
    </section>

    <section class="overflow-hidden rounded-2xl border-[1.5px] border-line bg-white">
        <h2 class="flex items-center gap-2 border-b border-line px-4 py-3.5 text-[15px] font-extrabold"><x-icon name="users" class="size-4 text-brand-700" /> Data keluarga ({{ $persons->count() }})</h2>
        <ul class="divide-y divide-line text-sm">
            @forelse ($persons as $p)
                <li class="flex items-center justify-between gap-3 px-4 py-3">
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ $p->name }}</p>
                        <p class="kode text-xs text-muted">{{ \App\Support\Nik::mask($p->nik) }}</p>
                    </div>
                    <span class="rounded-full bg-[#E4ECE6] px-2 py-0.5 text-xs font-bold text-brand-700">{{ $p->relationship->label() }}</span>
                </li>
            @empty
                <li class="px-4 py-4 text-muted">Belum ada.</li>
            @endforelse
        </ul>
    </section>

    <section class="overflow-hidden rounded-2xl border-[1.5px] border-line bg-white">
        <h2 class="flex items-center gap-2 border-b border-line px-4 py-3.5 text-[15px] font-extrabold"><x-icon name="doc" class="size-4 text-brand-700" /> Pengajuan ({{ $requests->count() }})</h2>
        <ul class="divide-y divide-line text-sm">
            @forelse ($requests as $r)
                <li class="flex items-center justify-between gap-3 px-4 py-3">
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
                <li class="px-4 py-4 text-muted">Belum ada.</li>
            @endforelse
        </ul>
    </section>

    <p class="text-[13px] leading-normal text-muted">Ada data yang salah? Nama dan NIK diperbaiki lewat kantor desa; data keluarga bisa Anda ubah sendiri. Untuk menghapus semuanya, buka <a href="{{ route('citizen.account') }}" class="link">Akun saya → Hapus akun</a>.</p>
    <x-slot:aksi>
        <a href="{{ route('citizen.account.export') }}" class="tekan flex min-h-[54px] items-center justify-center gap-2 rounded-[14px] bg-brand-700 text-base font-bold text-white no-underline hover:bg-brand-800 hover:text-white"><x-icon name="download" class="size-5" stroke-width="2" />Unduh semua (JSON)</a>
    </x-slot:aksi>
</x-layouts.warga>
