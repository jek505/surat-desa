<x-layouts.app title="Masuk">
    <div class="mx-auto max-w-md">
        <div class="flex items-end justify-between gap-3">
            <div class="pb-2">
                <p class="eyebrow text-[13px] text-brand-700">{{ \App\Models\Setting::get('village_name') }}</p>
                <h1 class="mt-1 text-3xl font-extrabold tracking-tight">Masuk</h1>
            </div>
            <div class="-mb-2 w-28 shrink-0"><x-pati pose="halo" /></div>
        </div>
        <div class="card relative p-6 sm:p-7">
            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <x-field label="Nomor WhatsApp" name="phone">
                    <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}" class="input" placeholder="0812 3456 7890" autocomplete="tel" required autofocus>
                </x-field>
                <x-field label="Kata sandi" name="password">
                    <x-password-input name="password" required />
                </x-field>
                <label class="flex items-center gap-2 text-sm text-muted">
                    <input type="checkbox" name="remember" value="1" class="size-4 accent-brand-700"> Ingat saya di perangkat ini
                </label>
                <button class="btn-primary min-h-13 w-full text-base">Masuk</button>
            </form>
            <div class="mt-5 rounded-xl bg-page p-3.5 text-sm leading-relaxed text-muted">
                <strong class="text-ink">Lupa kata sandi?</strong> Hubungi kantor desa. Petugas menanyakan 6 digit terakhir NIK Anda, lalu mengirim kata sandi sementara lewat WhatsApp.
            </div>
        </div>
        <p class="mt-5 text-center text-sm text-muted">Belum punya akun? <a href="{{ route('register') }}" class="link font-semibold">Daftar</a></p>
    </div>
</x-layouts.app>
