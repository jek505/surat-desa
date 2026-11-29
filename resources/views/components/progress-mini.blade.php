@props(['status', 'since' => null])
@php
    use App\Enums\RequestStatus;
    $i = $status->progressIndex();
    $total = count(RequestStatus::progressSteps());
    $phrase = match ($status) {
        RequestStatus::Submitted => 'menunggu diperiksa petugas',
        RequestStatus::NeedsRevision => 'menunggu perbaikan Anda',
        RequestStatus::Approved => 'disetujui, surat sedang dicetak',
        RequestStatus::AwaitingSignature => 'menunggu tanda tangan Kepala Desa',
        RequestStatus::Ready => 'siap diambil',
        default => null,
    };
    $when = null;
    if ($since) {
        $days = (int) $since->copy()->startOfDay()->diffInDays(today());
        $when = match (true) { $days <= 0 => 'sejak hari ini', $days === 1 => 'sejak kemarin', default => "sejak {$days} hari lalu" };
    }
@endphp
@if ($i >= 0)
    <span class="block">
        <span class="flex gap-1" aria-hidden="true">
            @for ($n = 0; $n < $total; $n++)
                <span @class(['relative h-1.5 flex-1 rounded-[3px]', 'bg-brand-700' => $n <= $i, 'bg-line' => $n > $i])>
                    @if ($n === $i)
                        <span class="titik absolute -top-[3px] -right-1 size-3 rounded-full bg-brand-700"></span>
                    @endif
                </span>
            @endfor
        </span>
        <span class="mt-2.5 block text-sm text-muted">Tahap {{ $i + 1 }} dari {{ $total }}@if ($phrase) · {{ $phrase }}@endif @if ($when){{ $when }}@endif</span>
    </span>
@endif
