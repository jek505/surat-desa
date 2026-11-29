<x-layouts.app title="Daftar">
    <div class="mx-auto max-w-md">
        <a href="{{ route('login') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="arrow-left" class="size-4" /> Masuk</a>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight">Daftar akun</h1>
        <p class="mt-1 text-muted">Petugas desa memeriksa data Anda sebelum akun aktif.</p>

        <form method="POST" action="{{ route('register') }}" class="card mt-5 space-y-4 p-6 sm:p-7"
            x-data="{
                nik: @js(old('nik', '')),
                sandi: '',
                get kekuatan() {
                    let n = 0;
                    if (this.sandi.length >= 8) n++;
                    if (/\d/.test(this.sandi) && /[a-zA-Z]/.test(this.sandi)) n++;
                    if (this.sandi.length >= 12 || /[^a-zA-Z0-9]/.test(this.sandi)) n++;
                    return this.sandi.length >= 8 ? n : 0;
                },
            }">
            @csrf
            <x-field label="Nama lengkap" name="name" hint="Sesuai KTP." required>
                <input id="name" name="name" value="{{ old('name') }}" class="input" autocomplete="name" required>
            </x-field>

            <div>
                <label for="nik" class="label flex items-center justify-between">
                    <span>NIK <span class="text-bahaya">*</span></span>
                    <span class="kode text-xs" :class="nik.length === 16 ? 'text-brand-700' : 'text-muted'" x-text="nik.length + '/16'"></span>
                </label>
                <input id="nik" name="nik" x-model="nik" @input="nik = nik.replace(/\D/g, '').slice(0, 16)" class="input kode tracking-wider" inputmode="numeric" maxlength="16" pattern="\d{16}" data-pattern-message="NIK harus 16 digit angka." autocomplete="off" required>
                <p class="mt-1 flex items-center gap-1 text-xs font-semibold text-kuning-900" x-show="nik.length > 0 && nik.length < 16" x-cloak>
                    <x-icon name="info" class="size-3.5" /> <span x-text="'Kurang ' + (16 - nik.length) + ' angka lagi.'"></span>
                </p>
                @error('nik')<p class="mt-1 text-xs font-semibold text-bahaya-800">{{ $message }}</p>@enderror
            </div>

            <x-field label="Nomor WhatsApp" name="phone" hint="Dipakai untuk masuk dan dihubungi petugas." required>
                <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}" class="input" placeholder="0812 3456 7890" autocomplete="tel" required>
            </x-field>

            <div>
                <label for="password" class="label">Kata sandi <span class="text-bahaya">*</span></label>
                <x-password-input name="password" autocomplete="new-password" minlength="8" x-model="sandi" required />
                <div class="mt-2 flex gap-1" aria-hidden="true">
                    <template x-for="i in 3"><span class="h-1.5 flex-1 rounded-full transition" :class="i <= kekuatan ? (kekuatan === 1 ? 'bg-kuning' : 'bg-brand-700') : 'bg-line'"></span></template>
                </div>
                <p class="mt-1 text-xs text-muted" x-text="sandi.length === 0 ? 'Minimal 8 karakter.' : (sandi.length < 8 ? 'Kurang ' + (8 - sandi.length) + ' karakter lagi.' : (kekuatan === 1 ? 'Cukup. Tambahkan angka agar lebih kuat.' : (kekuatan === 2 ? 'Baik.' : 'Kuat.')))">Minimal 8 karakter.</p>
                @error('password')<p class="mt-1 text-xs font-semibold text-bahaya-800">{{ $message }}</p>@enderror
            </div>

            <x-field label="Ulangi kata sandi" name="password_confirmation" required>
                <x-password-input name="password_confirmation" autocomplete="new-password" required data-required-message="Ulangi kata sandi wajib diisi." />
            </x-field>

            <label class="flex items-start gap-3 rounded-xl bg-page p-3 text-sm text-muted">
                <input type="checkbox" name="privacy" value="1" class="mt-0.5 size-4 shrink-0 accent-brand-700" @checked(old('privacy')) required data-required-message="Centang persetujuan kebijakan privasi untuk melanjutkan.">
                <span>Saya setuju data saya dipakai untuk layanan surat sesuai <a href="{{ route('public.privacy') }}" target="_blank" class="link">kebijakan privasi</a>.</span>
            </label>
            @error('privacy')<p class="text-xs font-semibold text-bahaya-800">{{ $message }}</p>@enderror
            <button class="btn-primary min-h-13 w-full text-base">Daftar</button>
        </form>
    </div>
</x-layouts.app>
