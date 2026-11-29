{{-- Logo desa dari Pengaturan desa; bila belum diunggah, tampil lambang huruf awal desa. --}}
<img src="{{ \App\Services\BrandingService::logoUrl() }}" alt="Logo {{ \App\Models\Setting::get('village_name') }}"
    {{ $attributes->merge(['class' => 'size-10 shrink-0 rounded-full bg-white object-contain']) }}>
