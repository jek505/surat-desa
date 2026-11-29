@php
    $styles = [
        'success' => ['bg-brand-100 text-brand-900', 'check-circle'],
        'error' => ['bg-bahaya-50 text-bahaya-800', 'alert'],
        'warning' => ['bg-kuning-50 text-kuning-900', 'alert'],
    ];
@endphp
<div class="space-y-3">
    @foreach ($styles as $key => [$class, $icon])
        @if (session($key))
            <div class="anim-muncul flex gap-3 rounded-xl px-4 py-3 text-sm font-medium {{ $class }}" role="alert">
                <x-icon :name="$icon" class="mt-px size-5 shrink-0" />
                <p>{{ session($key) }}</p>
            </div>
        @endif
    @endforeach

    @if ($errors->any())
        <div class="anim-muncul flex gap-3 rounded-xl bg-bahaya-50 px-4 py-3 text-sm text-bahaya-800" role="alert">
            <x-icon name="alert" class="mt-px size-5 shrink-0" />
            <div>
                <p class="font-bold">Periksa kembali isian Anda:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @if ($temp = session('temporary_password'))
        <div class="rounded-xl border-2 border-ink bg-white px-4 py-4 text-sm">
            <p>Kata sandi sementara untuk <strong>{{ $temp['name'] }}</strong>:</p>
            <p class="kode my-2 text-2xl">{{ $temp['password'] }}</p>
            <p class="text-muted">Kata sandi ini hanya ditampilkan sekali. Pengguna wajib menggantinya saat masuk.</p>
            <a href="{{ $temp['wa'] }}" target="_blank" rel="noopener" class="btn-primary btn-sm mt-3"><x-icon-wa class="size-4" />Kirim lewat WhatsApp</a>
        </div>
    @endif
</div>
