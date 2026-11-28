<x-layouts.app title="Masuk">
    <div class="mx-auto max-w-md card p-6 sm:p-8">
        <h1 class="text-xl font-bold">Masuk</h1>
        <p class="mt-1 text-sm text-slate-600">Gunakan nomor WhatsApp dan kata sandi yang Anda daftarkan.</p>
        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf
            <x-field label="Nomor WhatsApp" name="phone">
                <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}" class="input" placeholder="081234567890" autocomplete="tel" required autofocus>
            </x-field>
            <x-field label="Kata sandi" name="password">
                <input id="password" name="password" type="password" class="input" autocomplete="current-password" required>
            </x-field>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Ingat saya di perangkat ini
            </label>
            <button class="btn-primary w-full">Masuk</button>
        </form>
        <div class="mt-6 space-y-2 border-t border-slate-200 pt-4 text-sm text-slate-600">
            <p>Belum punya akun? <a href="{{ route('register') }}" class="link">Daftar di sini</a>.</p>
            <p>Lupa kata sandi? Hubungi petugas kantor desa untuk mereset kata sandi.</p>
        </div>
    </div>
</x-layouts.app>
