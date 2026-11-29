<x-layouts.auth title="Daftar akun" :back="route('login')" back-label="Masuk" sub="Petugas desa memeriksa data Anda sebelum akun aktif.">
    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4"
        x-data="{
            nik: @js(old('nik', '')),
            sandi: '',
            get kekuatan() {
                if (this.sandi.length < 8) return 0;
                let n = 1;
                if (/\d/.test(this.sandi) && /[a-zA-Z]/.test(this.sandi)) n++;
                if (this.sandi.length >= 12 || /[^a-zA-Z0-9]/.test(this.sandi)) n++;
                return n;
            },
        }">
        @csrf
        <div>
            <label for="name" class="mb-1.5 block text-[15px] font-semibold">Nama lengkap</label>
            <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required class="input py-[13px] text-[17px] @error('name') border-2 border-bahaya @enderror">
            @error('name')<p class="mt-1.5 text-[13px] font-semibold text-bahaya-800">{{ $message }}</p>@else<p class="mt-1.5 text-[13px] text-muted">Sesuai KTP.</p>@enderror
        </div>

        <div>
            <label for="nik" class="mb-1.5 flex justify-between text-[15px] font-semibold">
                <span>NIK</span>
                <span class="font-mono font-bold" :class="nik.length === 16 ? 'text-brand-700' : (nik.length ? 'text-bahaya-800' : 'text-muted')" x-text="nik.length + '/16'"></span>
            </label>
            <input id="nik" name="nik" x-model="nik" @input="nik = nik.replace(/\D/g, '').slice(0, 16)" inputmode="numeric" maxlength="16" pattern="\d{16}" autocomplete="off" required
                data-pattern-message="NIK harus 16 digit angka." aria-describedby="nik-err"
                :aria-invalid="(nik.length > 0 && nik.length < 16) ? 'true' : 'false'"
                class="input py-[13px] font-mono text-lg tracking-[0.08em]"
                :class="(nik.length > 0 && nik.length < 16) || @js($errors->has('nik')) ? 'border-2 border-bahaya' : ''">
            <p id="nik-err" class="mt-1.5 flex items-center gap-1.5 text-[13px] font-semibold text-bahaya-800" x-show="nik.length > 0 && nik.length < 16" x-cloak>
                <x-icon name="alert" class="size-4" /><span x-text="'NIK harus 16 angka. Kurang ' + (16 - nik.length) + ' angka lagi.'"></span>
            </p>
            @error('nik')<p class="mt-1.5 flex items-center gap-1.5 text-[13px] font-semibold text-bahaya-800"><x-icon name="alert" class="size-4" />{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="phone" class="mb-1.5 block text-[15px] font-semibold">Nomor WhatsApp</label>
            <x-input-wa :value="old('phone')" required />
            @error('phone')<p class="mt-1.5 text-[13px] font-semibold text-bahaya-800">{{ $message }}</p>@else<p class="mt-1.5 text-[13px] text-muted">Dipakai untuk masuk dan dihubungi petugas.</p>@enderror
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-[15px] font-semibold">Kata sandi</label>
            <x-password-input name="password" autocomplete="new-password" minlength="8" x-model="sandi" class="py-[13px] text-[17px]" required />
            <div class="mt-2 flex gap-1" aria-hidden="true">
                <template x-for="i in 3"><span class="h-1 flex-1 rounded-sm" :class="i <= kekuatan ? (kekuatan === 1 ? 'bg-[#C98F00]' : (kekuatan === 2 ? 'bg-[#C98F00]' : 'bg-brand-700')) : 'bg-line'"></span></template>
            </div>
            <p class="mt-1.5 text-[13px] text-muted" x-text="sandi.length === 0 ? 'Minimal 8 karakter.' : (sandi.length < 8 ? 'Kurang ' + (8 - sandi.length) + ' karakter lagi.' : (kekuatan === 1 ? 'Cukup. Tambahkan angka agar lebih kuat.' : (kekuatan === 2 ? 'Cukup kuat.' : 'Kuat.')))">Minimal 8 karakter.</p>
            @error('password')<p class="mt-1 text-[13px] font-semibold text-bahaya-800">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password_confirmation" class="mb-1.5 block text-[15px] font-semibold">Ulangi kata sandi</label>
            <x-password-input name="password_confirmation" autocomplete="new-password" class="py-[13px] text-[17px]" required data-required-message="Ulangi kata sandi wajib diisi." />
        </div>

        <label class="flex cursor-pointer items-start gap-3 rounded-xl border-[1.5px] border-line bg-white p-3.5 text-sm leading-normal">
            <input type="checkbox" name="privacy" value="1" class="mt-0.5 size-[22px] shrink-0" @checked(old('privacy')) required data-required-message="Centang persetujuan kebijakan privasi untuk melanjutkan.">
            <span>Saya setuju data saya dipakai untuk layanan surat sesuai <a href="{{ route('public.privacy') }}" target="_blank" class="text-brand-700 underline underline-offset-2">kebijakan privasi</a>.</span>
        </label>
        @error('privacy')<p class="-mt-2 text-[13px] font-semibold text-bahaya-800">{{ $message }}</p>@enderror

        <button class="min-h-[54px] rounded-[14px] bg-brand-700 text-base font-bold text-white hover:bg-brand-800">Daftar</button>
    </form>
</x-layouts.auth>
