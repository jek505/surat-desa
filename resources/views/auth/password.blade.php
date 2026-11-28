@php $layout = auth()->user()->isStaff() ? 'layouts.staff' : 'layouts.app'; @endphp
<x-dynamic-component :component="$layout" title="Ganti kata sandi">
    <div class="mx-auto max-w-md card p-6 sm:p-8">
        <h1 class="text-xl font-bold">Ganti kata sandi</h1>
        @if (auth()->user()->must_change_password)
            <p class="mt-1 text-sm text-amber-700">Anda sedang memakai kata sandi sementara. Buat kata sandi baru untuk melanjutkan.</p>
        @endif
        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf @method('PUT')
            <x-field label="Kata sandi saat ini" name="current_password">
                <input id="current_password" name="current_password" type="password" class="input" autocomplete="current-password" required>
            </x-field>
            <x-field label="Kata sandi baru" name="password" hint="Minimal 8 karakter.">
                <input id="password" name="password" type="password" class="input" autocomplete="new-password" required>
            </x-field>
            <x-field label="Ulangi kata sandi baru" name="password_confirmation">
                <input id="password_confirmation" name="password_confirmation" type="password" class="input" autocomplete="new-password" required>
            </x-field>
            <button class="btn-primary w-full">Simpan kata sandi</button>
        </form>
    </div>
</x-dynamic-component>
