{{-- Mockup "Akun staf" --}}
@php
    use App\Enums\Role;
    use App\Support\Phone;
    $warna = [Role::Admin->value => 'bg-ink text-white', Role::Operator->value => 'bg-brand-100 text-brand-700', Role::Kades->value => 'bg-stempel-50 text-stempel-700'];
    $ctl = 'block w-full min-h-[46px] rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 text-[15px] font-normal text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
@endphp
<x-layouts.staff title="Akun staf">
    <div class="-mt-1 flex flex-wrap items-center gap-3 rounded-xl bg-stempel-50 px-4 py-3.5 text-sm text-[#2E1F5E]">
        <x-icon name="shield" class="size-5 flex-none" stroke-width="2" />
        <span class="flex-[1_1_300px]"><strong>Segera hadir:</strong> verifikasi dua langkah (aplikasi autentikator) untuk admin. Gratis, tanpa SMS.</span>
    </div>

    <div class="mt-5 flex flex-wrap items-start gap-5">
        <section class="min-w-0 flex-[2_1_520px] overflow-hidden rounded-2xl border-[1.5px] border-line bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] border-collapse text-sm">
                    <thead><tr class="bg-[#F7F9F7] text-left text-xs tracking-[0.04em] text-muted uppercase"><th class="px-4 py-3">Nama</th><th class="px-2 py-3">Nomor WA</th><th class="px-2 py-3">Peran</th><th class="px-4 py-3"><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($users as $u)
                            @php $saya = $u->is(auth()->user()); @endphp
                            <tr class="border-t border-[#E4E9E5] {{ $u->isActive() ? '' : 'text-muted' }}" x-data="{ ubah: false, reset: false }">
                                <td class="px-4 py-3">
                                    <span class="flex items-center gap-2.5">
                                        <span class="flex size-[34px] flex-none items-center justify-center rounded-full bg-brand-200 text-xs font-extrabold text-brand-700">{{ $u->initials() }}</span>
                                        <strong>{{ $u->name }}</strong>
                                        @if ($saya)<span class="text-xs text-muted">(Anda)</span>@endif
                                        @unless ($u->isActive())<span class="rounded-full bg-[#E8ECE9] px-2 py-0.5 text-xs font-bold text-[#3B4740]">nonaktif</span>@endunless
                                    </span>
                                </td>
                                <td class="px-2 py-3 font-mono whitespace-nowrap">{{ Phone::display($u->phone) }}</td>
                                <td class="px-2 py-3"><span class="rounded-full px-2.5 py-[3px] text-xs font-bold whitespace-nowrap {{ $warna[$u->role->value] ?? '' }}">{{ $u->role->label() }}</span></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @unless ($saya)
                                        <button type="button" @click="ubah = ! ubah; reset = false" class="min-h-9 rounded-lg border-[1.5px] border-line bg-white px-3 text-[13px] font-bold text-brand-700 hover:border-brand-700">Ubah</button>
                                        <button type="button" @click="reset = ! reset; ubah = false" class="ml-1 min-h-9 rounded-lg border-[1.5px] border-line bg-white px-3 text-[13px] font-bold text-brand-700 hover:border-brand-700">Reset sandi</button>
                                    @endunless
                                </td>
                            </tr>
                            @unless ($saya)
                                <tr x-show="ubah || reset" x-cloak class="bg-page" x-data>
                                    <td colspan="4" class="px-4 py-3">
                                        <form x-show="ubah" method="POST" action="{{ route('staff.users.update', $u) }}" class="buka flex flex-wrap items-center gap-2.5">
                                            @csrf @method('PUT')
                                            <select name="role" aria-label="Peran {{ $u->name }}" class="min-h-10 rounded-lg border-[1.5px] border-line-strong bg-white px-2.5 text-sm">@foreach (Role::staff() as $role)<option value="{{ $role->value }}" @selected($u->role === $role)>{{ $role->label() }}</option>@endforeach</select>
                                            <label class="flex items-center gap-1.5 text-sm"><input type="checkbox" name="active" value="1" @checked($u->isActive()) class="size-4 accent-brand-700">Aktif</label>
                                            <button class="min-h-10 rounded-lg bg-brand-700 px-3.5 text-sm font-bold text-white">Simpan</button>
                                        </form>
                                        <form x-show="reset" method="POST" action="{{ route('staff.users.reset', $u) }}" class="buka flex flex-wrap items-center gap-2.5 text-sm">
                                            @csrf
                                            <span class="flex-1">Buat kata sandi sementara untuk <strong>{{ $u->name }}</strong>? Sesi lamanya diputus.</span>
                                            <button class="min-h-10 rounded-lg bg-brand-700 px-3.5 text-sm font-bold text-white">Ya, reset</button>
                                        </form>
                                    </td>
                                </tr>
                            @endunless
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())
                <div class="border-t border-[#E4E9E5] px-4 py-3">{{ $users->links() }}</div>
            @endif
        </section>

        <form method="POST" action="{{ route('staff.users.store') }}" class="flex min-w-0 flex-[1_1_300px] flex-col gap-3.5 rounded-2xl border-[1.5px] border-line bg-white p-[22px]">
            @csrf
            <h2 class="text-base font-extrabold">Tambah staf</h2>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">Nama<input name="name" value="{{ old('name') }}" required data-label="Nama" class="{{ $ctl }}">@error('name')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror</label>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">Nomor WhatsApp<input name="phone" type="tel" inputmode="tel" value="{{ old('phone') }}" required data-label="Nomor WhatsApp" class="{{ $ctl }} font-mono">@error('phone')<span class="text-xs text-bahaya-800">{{ $message }}</span>@enderror</label>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">Peran
                <select name="role" class="{{ $ctl }}">@foreach (Role::staff() as $role)<option value="{{ $role->value }}" @selected(old('role', Role::Operator->value) === $role->value)>{{ $role->label() }}</option>@endforeach</select>
            </label>
            <p class="text-[13px] text-muted">Kata sandi sementara dibuat otomatis dan wajib diganti saat pertama masuk.</p>
            <button class="tekan min-h-[46px] self-start rounded-[10px] bg-brand-700 px-[18px] text-[15px] font-bold text-white hover:bg-brand-800">Buat akun</button>
            <details class="text-[13px] text-muted">
                <summary class="cursor-pointer font-semibold text-ink">Hak akses tiap peran</summary>
                <p class="mt-1.5"><strong class="text-ink">Admin:</strong> semua fitur termasuk jenis surat, template, dan pengaturan. <strong class="text-ink">Operator:</strong> akun warga, pengajuan, cetak, penyerahan, buku agenda, pengumuman. <strong class="text-ink">Kepala Desa/Sekretaris:</strong> melihat pengajuan, antrean tanda tangan, dan buku agenda.</p>
            </details>
        </form>
    </div>
</x-layouts.staff>
