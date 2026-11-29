<x-layouts.auth title="Masuk" :back="route('home')" :back-label="\App\Models\Setting::get('village_name')" pati="halo">
    <form method="POST" action="{{ route('login') }}" class="flex flex-1 flex-col gap-[18px]">
        @csrf
        <div>
            <label for="phone" class="mb-1.5 block text-[15px] font-semibold">Nomor WhatsApp</label>
            <x-input-wa :value="old('phone')" required autofocus aria-describedby="phone-err" />
            @error('phone')<p id="phone-err" class="mt-1.5 flex items-center gap-1.5 text-[13px] font-semibold text-bahaya-800"><x-icon name="alert" class="size-4" />{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="mb-1.5 block text-[15px] font-semibold">Kata sandi</label>
            <x-password-input name="password" class="py-3.5 text-[17px]" required />
            @error('password')<p class="mt-1.5 text-[13px] font-semibold text-bahaya-800">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-center gap-2.5 text-[15px] text-muted">
            <input type="checkbox" name="remember" value="1" class="size-5"> Ingat saya di HP ini
        </label>
        <button class="mt-1.5 min-h-[54px] rounded-[14px] bg-brand-700 text-base font-bold text-white hover:bg-brand-800">Masuk</button>
        <div class="rounded-[14px] border-[1.5px] border-line bg-white px-4 py-3.5 text-sm leading-[1.55] text-[#3B4740]">
            <strong class="text-ink">Lupa kata sandi?</strong> Hubungi kantor desa. Petugas menanyakan 6 digit terakhir NIK Anda, lalu mengirim kata sandi sementara lewat WhatsApp.
        </div>
        <p class="mt-auto pt-6 text-center text-[15px] text-muted">Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-brand-700 underline underline-offset-2">Daftar</a></p>
    </form>
</x-layouts.auth>
