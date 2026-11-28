@php
    $styles = [
        'success' => 'border-green-200 bg-green-50 text-green-800',
        'error' => 'border-red-200 bg-red-50 text-red-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
    ];
@endphp
<div class="space-y-3">
    @foreach ($styles as $key => $class)
        @if (session($key))
            <div class="rounded-lg border px-4 py-3 text-sm {{ $class }}" role="alert">{{ session($key) }}</div>
        @endif
    @endforeach

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <p class="font-semibold">Periksa kembali isian Anda:</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($temp = session('temporary_password'))
        <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
            <p>Kata sandi sementara untuk <strong>{{ $temp['name'] }}</strong>:</p>
            <p class="my-2 font-mono text-lg font-bold tracking-wider">{{ $temp['password'] }}</p>
            <p>Kata sandi ini hanya ditampilkan sekali. Pengguna wajib menggantinya saat masuk.</p>
            <a href="{{ $temp['wa'] }}" target="_blank" rel="noopener" class="btn-primary btn-sm mt-2">Kirim lewat WhatsApp</a>
        </div>
    @endif
</div>
