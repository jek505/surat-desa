<form method="POST" action="{{ route('password.update') }}" id="form-sandi" class="flex flex-col gap-4" x-data="{ lama: '', baru: '' }">
    @csrf @method('PUT')
    @if ($wajib)
        <div role="status" class="flex gap-2.5 rounded-xl bg-kuning-50 p-3.5 text-sm leading-normal text-[#3D3300]">
            <x-icon name="lock" class="size-5 flex-none text-kuning-900" stroke-width="2" />
            <span>Anda masuk dengan kata sandi sementara dari petugas{{ $user->temporary_password_expires_at ? ' (berlaku sampai '.$user->temporary_password_expires_at->translatedFormat('j F, H.i').')' : '' }}. Buat kata sandi baru untuk melanjutkan.</span>
        </div>
    @endif

    <label class="flex flex-col gap-1.5 text-[15px] font-semibold">{{ $wajib ? 'Kata sandi sementara' : 'Kata sandi saat ini' }}
        <x-password-input name="current_password" :gaya="$input" x-model="lama" required data-label="{{ $wajib ? 'Kata sandi sementara' : 'Kata sandi saat ini' }}" />
        @error('current_password')<span class="text-[13px] font-semibold text-bahaya-800">{{ $message }}</span>@enderror
    </label>
    <label class="flex flex-col gap-1.5 text-[15px] font-semibold">Kata sandi baru
        <x-password-input name="password" :gaya="$input" autocomplete="new-password" minlength="8" x-model="baru" required data-label="Kata sandi baru" />
        @error('password')<span class="text-[13px] font-semibold text-bahaya-800">{{ $message }}</span>@enderror
    </label>
    <ul class="-mt-1.5 flex flex-col gap-1.5 text-sm" aria-live="polite">
        <li class="flex items-center gap-2 transition-colors" :class="baru.length >= 8 ? 'font-semibold text-brand-700' : 'text-muted'">
            <span x-show="baru.length >= 8" class="cek-masuk"><x-icon name="check" class="size-4" stroke-width="2.6" /></span>
            <span x-show="baru.length < 8" class="size-4 rounded-full border-2 border-[#9AA59F]"></span>Minimal 8 karakter
        </li>
        <li class="flex items-center gap-2 transition-colors" :class="baru && baru !== lama ? 'font-semibold text-brand-700' : 'text-muted'">
            <span x-show="baru && baru !== lama" class="cek-masuk"><x-icon name="check" class="size-4" stroke-width="2.6" /></span>
            <span x-show="! baru || baru === lama" class="size-4 rounded-full border-2 border-[#9AA59F]"></span>Berbeda dari kata sandi {{ $wajib ? 'sementara' : 'lama' }}
        </li>
    </ul>
    <label class="flex flex-col gap-1.5 text-[15px] font-semibold">Ulangi kata sandi baru
        <x-password-input name="password_confirmation" :gaya="$input" autocomplete="new-password" required data-label="Ulangi kata sandi baru" />
    </label>
    <p class="text-[13px] text-muted">Setelah diganti, sesi di perangkat lain akan diakhiri.</p>
</form>
