@php
    $user = auth()->user();
    $wajib = $user->must_change_password;
    $input = 'block w-full rounded-xl border-[1.5px] border-line-strong bg-white px-3.5 py-[13px] text-[17px] text-ink focus:border-brand-700 focus:ring-3 focus:ring-brand-700/20 focus:outline-none';
@endphp
@if ($user->isStaff())
    <x-layouts.staff title="Ganti kata sandi">
        <div class="mx-auto max-w-md">
            @include('auth.partials.password-form', ['input' => $input, 'wajib' => $wajib, 'user' => $user])
            <button form="form-sandi" class="tekan mt-5 min-h-[54px] w-full rounded-[14px] bg-brand-700 text-base font-bold text-white hover:bg-brand-800">Simpan kata sandi</button>
        </div>
    </x-layouts.staff>
@else
    {{-- Mockup "Ganti kata sandi" --}}
    <x-layouts.warga :title="$wajib ? 'Buat kata sandi baru' : 'Ganti kata sandi'">
        <x-slot:kepala>
            @if ($wajib)
                <header class="border-b-[1.5px] border-line bg-white">
                    <div class="mx-auto max-w-[560px] px-[18px] pt-[18px] pb-3.5">
                        <h1 class="text-[22px] font-extrabold tracking-[-0.02em]">Buat kata sandi baru</h1>
                    </div>
                </header>
            @else
                <x-warga.kepala :back="route('citizen.account')" back-label="Akun" title="Ganti kata sandi" />
            @endif
        </x-slot:kepala>

        @include('auth.partials.password-form', ['input' => $input, 'wajib' => $wajib, 'user' => $user])

        <x-slot:aksi>
            <button form="form-sandi" class="tekan min-h-[54px] w-full rounded-[14px] bg-brand-700 text-base font-bold text-white hover:bg-brand-800">Simpan kata sandi</button>
        </x-slot:aksi>
    </x-layouts.warga>
@endif
