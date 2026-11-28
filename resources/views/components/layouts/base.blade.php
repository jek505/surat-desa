@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1f5b95">
    <title>{{ $title ? $title.' · ' : '' }}Layanan Surat {{ \App\Models\Setting::get('village_name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body {{ $attributes->merge(['class' => 'min-h-screen bg-page font-sans text-slate-900 antialiased']) }}>
    {{ $slot }}
</body>
</html>
