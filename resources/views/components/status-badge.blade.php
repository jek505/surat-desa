@props(['status'])
@php
    use App\Enums\RequestStatus as S;
    // Mockup "Lencana status": status selalu dibedakan dengan ikon + teks, bukan warna saja.
    [$label, $class, $d] = match ($status) {
        S::Submitted => ['Diajukan', 'bg-[#E8ECE9] text-[#3B4740]', 'M12 21a9 9 0 1 0 0-18a9 9 0 0 0 0 18zM12 7v5l3 2'],
        S::NeedsRevision => ['Perlu perbaikan', 'bg-kuning-50 text-kuning-900', 'M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z'],
        S::Approved => ['Disetujui', 'bg-brand-100 text-brand-700', 'M5 12.5l4.5 4.5L19 7'],
        S::AwaitingSignature => ['Menunggu TTD', 'bg-brand-100 text-brand-700', 'M3 17c3-3 5 1 8-2s4-6 6-3M3 21h18'],
        S::Ready => ['Siap diambil', 'bg-stempel-50 text-stempel-700', 'M12 21a9 9 0 1 0 0-18a9 9 0 0 0 0 18zM8.5 12l2.5 2.5 4.5-5'],
        S::Completed => ['Selesai', 'bg-brand-700 text-white', 'M2 12.5l4 4L15 7.5M10 15.5l1 1L20.5 7'],
        S::Rejected => ['Ditolak', 'bg-bahaya-50 text-bahaya-800', 'M6 6l12 12M18 6L6 18'],
        S::Cancelled => ['Dibatalkan', 'bg-bahaya-50 text-bahaya-800', 'M12 21a9 9 0 1 0 0-18a9 9 0 0 0 0 18zM5.6 5.6l12.8 12.8'],
        S::Expired => ['Kedaluwarsa', 'bg-[#E8ECE9] text-[#3B4740]', 'M6 3h12M6 21h12M7 3c0 5 10 6 10 9s-10 4-10 9M17 3c0 5-10 6-10 9'],
    };
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full py-1 pr-2.5 pl-2 text-[13px] font-bold whitespace-nowrap '.$class]) }}>
    <x-icon :d="$d" class="size-3.5" stroke-width="2.4" />{{ $label }}
</span>
