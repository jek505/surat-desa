@props(['status'])
@php
    use App\Enums\RequestStatus as S;
    // Status selalu dibedakan dengan ikon + teks, bukan warna saja.
    [$class, $icon] = match ($status) {
        S::Submitted => ['bg-[#e8ece9] text-[#3b4740]', 'clock'],
        S::NeedsRevision => ['bg-kuning-50 text-kuning-900', 'edit'],
        S::Approved => ['bg-brand-100 text-brand-800', 'check'],
        S::AwaitingSignature => ['bg-brand-100 text-brand-800', 'signature'],
        S::Ready => ['bg-stempel-50 text-stempel-700', 'check-circle'],
        S::Completed => ['bg-brand-700 text-white', 'check-double'],
        S::Rejected => ['bg-bahaya-50 text-bahaya-800', 'x'],
        S::Cancelled => ['bg-bahaya-50 text-bahaya-800', 'x-circle'],
        S::Expired => ['bg-[#e8ece9] text-[#3b4740]', 'hourglass'],
    };
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full py-1 pr-2.5 pl-2 text-xs font-bold whitespace-nowrap '.$class]) }}>
    <x-icon :name="$icon" class="size-3.5" stroke-width="2.4" />{{ $status->label() }}
</span>
