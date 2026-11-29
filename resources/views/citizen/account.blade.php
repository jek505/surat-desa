{{-- Mockup "Akun + foto profil" --}}
@php
    use App\Support\Phone;
    $openPhone = $errors->has('phone') || ($errors->has('current_password') && old('_form') === 'phone');
    $openDelete = $errors->has('confirm') || ($errors->has('current_password') && old('_form') === 'delete');
    $openFoto = $errors->has('photo') || $errors->has('crop.x') || $errors->has('crop.y') || $errors->has('crop.size');
    $input = 'block w-full rounded-xl border-[1.5px] border-line-strong bg-white px-3.5 py-3 text-base text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
@endphp
<x-layouts.warga title="Akun saya" nav="akun" :merek="false">
    <div x-data="{ foto: @js($openFoto), hapusFoto: false, wa: @js($openPhone), hapusAkun: @js($openDelete), ketik: '' }" class="contents">
        {{-- Foto profil --}}
        <section aria-label="Foto profil" class="flex flex-col items-center pt-1 text-center">
            <div class="relative size-[104px]">
                @if ($user->hasPhoto())
                    <span class="foto-muncul relative block size-[104px]">
                        <x-avatar :user="$user" size="size-[104px]" class="ring-0!" />
                        <svg aria-hidden="true" viewBox="0 0 104 104" class="pointer-events-none absolute inset-0 size-[104px] -rotate-90">
                            <circle class="cincin-foto" cx="52" cy="52" r="48" fill="none" stroke="var(--color-brand-700)" stroke-width="4" stroke-dasharray="302" />
                        </svg>
                    </span>
                @else
                    <x-avatar :user="$user" size="size-[104px]" text="text-[34px]" />
                @endif
                <button type="button" aria-label="{{ $user->hasPhoto() ? 'Ganti foto profil' : 'Tambah foto profil' }}"
                    @click="foto = true; $nextTick(() => $refs.panelFoto.querySelector('input[type=file]').click())"
                    class="tekan absolute -right-0.5 -bottom-0.5 flex size-10 items-center justify-center rounded-full border-[3px] border-page bg-brand-700 text-white hover:bg-brand-800">
                    <x-icon name="camera" class="size-[18px]" stroke-width="2" />
                </button>
            </div>
            <h1 class="mt-3.5 text-[22px] font-extrabold">{{ $user->name }}</h1>
            <p class="mt-1 max-w-[290px] text-[13px] leading-normal text-muted">
                {{ $user->hasPhoto() ? 'Foto ini membantu petugas mengenali Anda. Hanya Anda dan petugas desa yang bisa melihatnya.' : 'Tambahkan foto agar petugas desa lebih mudah mengenali Anda. Boleh dilewati.' }}
            </p>
            @if ($user->hasPhoto())
                <button type="button" x-show="! hapusFoto" @click="hapusFoto = true" class="mt-1.5 min-h-10 px-3 text-sm font-bold text-bahaya-800">Hapus foto</button>
                <form method="POST" action="{{ route('citizen.account.photo.destroy') }}" x-show="hapusFoto" x-cloak class="buka mt-2 w-full rounded-xl border-[1.5px] border-bahaya bg-bahaya-50 p-3.5 text-left">
                    @csrf @method('DELETE')
                    <p class="text-sm font-bold text-bahaya-800">Hapus foto profil?</p>
                    <p class="mt-0.5 text-[13px] text-bahaya-800">Inisial nama Anda dipakai sebagai gantinya. Anda bisa mengunggah foto lagi kapan saja.</p>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <button type="button" @click="hapusFoto = false" class="min-h-11 rounded-[10px] border-[1.5px] border-line bg-white text-sm font-bold">Tidak jadi</button>
                        <button class="min-h-11 rounded-[10px] bg-bahaya text-sm font-bold text-white hover:bg-bahaya-800">Ya, hapus</button>
                    </div>
                </form>
            @endif
        </section>

        {{-- Panel unggah & atur letak foto --}}
        <section x-ref="panelFoto" x-show="foto" x-cloak class="buka rounded-2xl border-[1.5px] border-line bg-white p-4">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="text-[15px] font-extrabold">{{ $user->hasPhoto() ? 'Ganti foto profil' : 'Tambah foto profil' }}</h2>
                <button type="button" @click="foto = false" class="min-h-9 text-sm font-bold text-brand-700 hover:text-ink">Tutup</button>
            </div>
            <x-pemotong-gambar :action="route('citizen.account.photo.store')" name="photo" objek="foto"
                :ada-gambar="$user->hasPhoto()"
                :pratinjau="[[96, 'Halaman akun'], [56, 'Dilihat petugas'], [40, 'Daftar']]">
                <x-avatar :user="$user" size="size-24" text="text-3xl" />
            </x-pemotong-gambar>
        </section>

        {{-- Identitas --}}
        <section aria-label="Identitas" class="overflow-hidden rounded-2xl border-[1.5px] border-line bg-white">
            <div class="flex items-center justify-between gap-3 border-b border-[#E4E9E5] px-4 py-3.5">
                <span><span class="block text-xs text-muted">Nama</span><strong class="text-[15px]">{{ $user->name }}</strong></span>
                <x-icon name="lock" class="size-[18px] text-muted" stroke-width="2" />
            </div>
            <div class="flex items-center justify-between gap-3 px-4 py-3.5">
                <span><span class="block text-xs text-muted">NIK</span><strong class="font-mono text-base">{{ $user->maskedNik() }}</strong></span>
                <x-icon name="lock" class="size-[18px] text-muted" stroke-width="2" />
            </div>
            <p class="bg-page px-4 py-2.5 text-[13px] text-[#3B4740]">Nama dan NIK sudah diperiksa petugas. Untuk mengubahnya, hubungi kantor desa.</p>
        </section>

        {{-- Pengaturan akun --}}
        <nav aria-label="Pengaturan akun" class="overflow-hidden rounded-2xl border-[1.5px] border-line bg-white">
            <button type="button" @click="wa = ! wa" :aria-expanded="wa" class="flex min-h-14 w-full items-center gap-3 px-4 text-left hover:bg-page">
                <x-icon name="phone" class="size-5 text-brand-700" stroke-width="2" />
                <span class="flex-1"><span class="block text-[15px] font-semibold">Nomor WhatsApp</span><span class="block text-xs text-muted">{{ Phone::display($user->phone) }}</span></span>
                <x-icon name="chevron" class="size-[18px] text-line-strong transition-transform" x-bind:class="wa && 'rotate-90'" stroke-width="2" />
            </button>
            <form method="POST" action="{{ route('citizen.account.phone') }}" x-show="wa" x-cloak class="buka flex flex-col gap-3 border-t border-[#E4E9E5] bg-page/60 px-4 py-4">
                @csrf @method('PUT')
                <input type="hidden" name="_form" value="phone">
                <label class="flex flex-col gap-1.5 text-sm font-semibold">Nomor WhatsApp baru
                    <input name="phone" value="{{ old('phone') }}" class="{{ $input }} font-mono" inputmode="tel" placeholder="08…" required data-label="Nomor WhatsApp baru">
                    @error('phone')<span class="text-[13px] font-semibold text-bahaya-800">{{ $message }}</span>@enderror
                </label>
                <label class="flex flex-col gap-1.5 text-sm font-semibold">Kata sandi Anda
                    <x-password-input name="current_password" id="phone_password" :gaya="$input" required data-label="Kata sandi Anda" />
                    @if (old('_form') === 'phone')
                        @error('current_password')<span class="text-[13px] font-semibold text-bahaya-800">{{ $message }}</span>@enderror
                    @endif
                </label>
                <p class="text-[13px] text-muted">Setelah diganti, Anda masuk dengan nomor baru. Sesi di perangkat lain diakhiri.</p>
                <button class="tekan min-h-12 rounded-xl bg-brand-700 text-[15px] font-bold text-white hover:bg-brand-800">Simpan nomor baru</button>
            </form>

            @foreach ([
                [route('password.edit'), 'lock', 'Kata sandi', 'Ganti kata sandi akun Anda'],
                [route('citizen.account.data'), 'doc', 'Data saya', 'Lihat semua data yang disimpan desa'],
                [route('public.privacy'), 'shield', 'Kebijakan privasi', 'Cara desa menjaga data Anda'],
            ] as [$url, $icon, $label, $sub])
                <a href="{{ $url }}" class="flex min-h-14 items-center gap-3 border-t border-[#E4E9E5] px-4 py-2 text-ink no-underline hover:bg-page hover:text-ink">
                    <x-icon :name="$icon" class="size-5 text-brand-700" stroke-width="2" />
                    <span class="flex-1"><span class="block text-[15px] font-semibold">{{ $label }}</span><span class="block text-xs text-muted">{{ $sub }}</span></span>
                    <x-icon name="chevron" class="size-[18px] text-line-strong" stroke-width="2" />
                </a>
            @endforeach
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="flex flex-col">
            @csrf
            <button class="tekan min-h-[50px] rounded-[14px] border-[1.5px] border-line bg-white text-[15px] font-bold hover:border-line-strong">Keluar</button>
        </form>

        {{-- Hapus akun --}}
        <button type="button" x-show="! hapusAkun" @click="hapusAkun = true" class="-mt-2 min-h-11 text-sm font-bold text-bahaya-800">Hapus akun</button>
        <section x-show="hapusAkun" x-cloak class="buka rounded-2xl border-[1.5px] border-bahaya bg-bahaya-50 p-4">
            <h2 class="text-[15px] font-extrabold text-bahaya-800">Hapus akun</h2>
            <p class="mt-1 text-[13px] leading-normal text-[#5E1A12]">Akun, foto, data keluarga, dan isian pengajuan Anda dihapus. Buku agenda surat yang sudah terbit tetap disimpan desa sesuai aturan kearsipan.</p>
            <form method="POST" action="{{ route('citizen.account.destroy') }}" class="mt-3 flex flex-col gap-3">
                @csrf @method('DELETE')
                <input type="hidden" name="_form" value="delete">
                <label class="flex flex-col gap-1.5 text-sm font-semibold">Kata sandi Anda
                    <x-password-input name="current_password" id="del_password" :gaya="$input" required data-label="Kata sandi Anda" />
                    @if (old('_form') === 'delete')
                        @error('current_password')<span class="text-[13px] font-semibold text-bahaya-800">{{ $message }}</span>@enderror
                    @endif
                </label>
                <label class="flex flex-col gap-1.5 text-sm font-semibold">Ketik HAPUS untuk mengonfirmasi
                    <input name="confirm" x-model="ketik" class="{{ $input }} font-mono" autocomplete="off" required data-label="Konfirmasi">
                    @error('confirm')<span class="text-[13px] font-semibold text-bahaya-800">{{ $message }}</span>@enderror
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="hapusAkun = false; ketik = ''" class="min-h-11 rounded-[10px] border-[1.5px] border-line bg-white text-sm font-bold">Batal</button>
                    <button class="min-h-11 rounded-[10px] bg-bahaya text-sm font-bold text-white hover:bg-bahaya-800 disabled:opacity-50" :disabled="ketik !== 'HAPUS'">Hapus selamanya</button>
                </div>
            </form>
        </section>
    </div>
</x-layouts.warga>
