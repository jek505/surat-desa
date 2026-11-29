@php
    $user = auth()->user();
    $layout = $user->isStaff() ? 'layouts.staff' : 'layouts.app';
@endphp
<x-dynamic-component :component="$layout" title="Ganti kata sandi">
    <div class="mx-auto max-w-md">
        @unless ($user->isStaff())
            <h1 class="text-2xl font-extrabold tracking-tight">Ganti kata sandi</h1>
        @endunless
        @if ($user->must_change_password)
            <div class="mt-4 flex gap-3 rounded-2xl border-l-4 border-kuning bg-kuning-50 p-4 text-sm text-kuning-900">
                <x-icon name="key" class="size-5 shrink-0" />
                <p>Anda sedang memakai <strong>kata sandi sementara</strong>@if ($user->temporary_password_expires_at) yang berlaku sampai {{ $user->temporary_password_expires_at->translatedFormat('j F, H:i') }}@endif. Buat kata sandi baru untuk melanjutkan.</p>
            </div>
        @endif
        <form method="POST" action="{{ route('password.update') }}" class="card mt-4 space-y-4 p-6 sm:p-7">
            @csrf @method('PUT')
            <x-field :label="$user->must_change_password ? 'Kata sandi sementara' : 'Kata sandi saat ini'" name="current_password">
                <x-password-input name="current_password" required />
            </x-field>
            <x-field label="Kata sandi baru" name="password" hint="Minimal 8 karakter, berbeda dari yang lama.">
                <x-password-input name="password" autocomplete="new-password" minlength="8" required />
            </x-field>
            <x-field label="Ulangi kata sandi baru" name="password_confirmation">
                <x-password-input name="password_confirmation" autocomplete="new-password" required />
            </x-field>
            <button class="btn-primary w-full">Simpan kata sandi</button>
            <p class="text-xs text-muted">Setelah diganti, sesi di perangkat lain akan diakhiri.</p>
        </form>
    </div>
</x-dynamic-component>
