{{-- Pita peringatan sistem di dasbor (mockup: merah untuk galat, kuning untuk peringatan). --}}
@props(['issue'])
@php
    use App\Enums\Role;
    $admin = auth()->user()->hasRole(Role::Admin);
    $error = $issue['level'] === 'error';
    $pesan = match ($issue['key']) {
        'libreoffice' => '<strong>LibreOffice belum terpasang.</strong> Pratinjau warga dan PDF surat tidak bisa dibuat. Pengajuan tetap bisa diterima.',
        'scheduler' => 'Tugas terjadwal '.e(lcfirst($issue['status'])).', jadi kedaluwarsa pengajuan dan penghapusan data otomatis tertunda.',
        default => '<strong>'.e($issue['title']).': '.e($issue['status']).'.</strong> '.e($issue['detail']),
    };
@endphp
<div role="{{ $error ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-3 rounded-xl px-4 py-3.5 text-sm '.($error ? 'bg-bahaya-50 text-[#5E120B]' : 'bg-kuning-50 text-[#3D3300]')]) }}>
    <x-icon name="alert" class="size-5 flex-none" stroke-width="2" />
    <span class="flex-[1_1_300px]">{!! $pesan !!}@unless ($admin) Beri tahu admin.@endunless</span>
    @if ($admin)
        <a href="{{ route('staff.system') }}" class="font-bold text-current underline-offset-4 hover:underline">{{ $error ? 'Buka status sistem' : 'Lihat status sistem' }}</a>
    @endif
</div>
