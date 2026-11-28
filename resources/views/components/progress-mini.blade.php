@props(['status'])
@php
    use App\Enums\RequestStatus;
    $i = $status->progressIndex();
    $total = count(RequestStatus::progressSteps());
@endphp
@if ($i >= 0)
    <div>
        <div class="flex gap-1" aria-hidden="true">
            @for ($n = 0; $n < $total; $n++)
                <span class="h-1.5 flex-1 rounded-full {{ $n <= $i ? ($status === RequestStatus::NeedsRevision ? 'bg-amber-400' : 'bg-brand-500') : 'bg-slate-200' }}"></span>
            @endfor
        </div>
        <p class="mt-1.5 text-xs text-slate-500">Tahap {{ $i + 1 }} dari {{ $total }}</p>
    </div>
@endif
