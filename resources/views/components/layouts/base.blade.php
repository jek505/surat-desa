@props(['title' => null])
@php
    $brand = \App\Models\Setting::get('brand_color');
    $brand = \App\Support\Color::isHex($brand) ? $brand : '#1E4D3A';
    $village = \App\Models\Setting::get('village_name');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $brand }}">
    <title>{{ $title ? $title.' · ' : '' }}Layanan Surat {{ $village }}</title>
    <meta property="og:title" content="Layanan Surat {{ $village }}">
    <meta property="og:description" content="Ajukan surat keterangan dari rumah, ambil di kantor desa sekali saja.">
    <link rel="icon" href="{{ \App\Services\BrandingService::logoUrl() }}">
    {{-- Warna utama desa: satu warna dari pengaturan, turunan lainnya dihitung browser. --}}
    <style>
        :root {
            --color-brand-700: {{ $brand }};
            --color-brand-50: color-mix(in oklab, {{ $brand }} 8%, white);
            --color-brand-100: color-mix(in oklab, {{ $brand }} 15%, white);
            --color-brand-200: color-mix(in oklab, {{ $brand }} 25%, white);
            --color-brand-300: color-mix(in oklab, {{ $brand }} 45%, white);
            --color-brand-400: color-mix(in oklab, {{ $brand }} 65%, white);
            --color-brand-500: color-mix(in oklab, {{ $brand }} 82%, white);
            --color-brand-600: color-mix(in oklab, {{ $brand }} 92%, white);
            --color-brand-800: color-mix(in oklab, {{ $brand }} 82%, black);
            --color-brand-900: color-mix(in oklab, {{ $brand }} 68%, black);
        }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body {{ $attributes->merge(['class' => 'min-h-screen bg-page font-sans text-ink antialiased']) }}>
    {{ $slot }}
</body>
</html>
