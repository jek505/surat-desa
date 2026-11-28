<x-layouts.app title="Daftar">
    <div class="mx-auto max-w-md card p-6 sm:p-8">
        <h1 class="text-xl font-bold">Daftar akun warga</h1>
        <p class="mt-1 text-sm text-slate-600">Setelah mendaftar, petugas desa akan memeriksa dan mengaktifkan akun Anda.</p>
        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
            @csrf
            <x-field label="Nama lengkap (sesuai KTP)" name="name" required>
                <input id="name" name="name" value="{{ old('name') }}" class="input" autocomplete="name" required>
            </x-field>
            <x-field label="NIK" name="nik" hint="16 digit angka sesuai KTP." required>
                <input id="nik" name="nik" value="{{ old('nik') }}" class="input" inputmode="numeric" maxlength="16" pattern="\d{16}" data-pattern-message="NIK harus 16 digit angka." required>
            </x-field>
            <x-field label="Nomor WhatsApp" name="phone" hint="Dipakai untuk masuk dan dihubungi petugas bila perlu." required>
                <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}" class="input" placeholder="081234567890" required>
            </x-field>
            <x-field label="Kata sandi" name="password" hint="Minimal 8 karakter." required>
                <input id="password" name="password" type="password" class="input" autocomplete="new-password" minlength="8" required>
            </x-field>
            <x-field label="Ulangi kata sandi" name="password_confirmation" required>
                <input id="password_confirmation" name="password_confirmation" type="password" class="input" autocomplete="new-password" required data-required-message="Ulangi kata sandi wajib diisi.">
            </x-field>
            <label class="flex items-start gap-2 text-sm text-slate-600">
                <input type="checkbox" name="privacy" value="1" class="mt-0.5 rounded border-slate-300" @checked(old('privacy')) required data-required-message="Centang persetujuan kebijakan privasi untuk melanjutkan.">
                <span>Saya menyetujui <a href="{{ route('public.privacy') }}" target="_blank" class="link">kebijakan privasi</a> dan penggunaan data saya untuk layanan surat desa.</span>
            </label>
            @error('privacy')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
            <button class="btn-primary w-full">Daftar</button>
        </form>
        <p class="mt-6 border-t border-slate-200 pt-4 text-sm text-slate-600">Sudah punya akun? <a href="{{ route('login') }}" class="link">Masuk</a>.</p>
    </div>
</x-layouts.app>
