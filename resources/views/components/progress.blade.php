@props(['status'])
@php
    $steps = \App\Enums\RequestStatus::progressSteps();
    $current = $status->progressIndex();
@endphp
@if ($current >= 0)
    <ol class="flex items-start gap-1">
        @foreach ($steps as $i => $step)
            <li class="flex flex-1 flex-col items-center text-center">
                <div class="flex w-full items-center">
                    <div class="h-1 flex-1 {{ $i === 0 ? 'invisible' : ($i <= $current ? 'bg-brand-700' : 'bg-line') }}"></div>
                    <div class="flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $i < $current ? 'bg-brand-700 text-white' : ($i === $current ? 'bg-brand-700 text-white ring-4 ring-brand-100' : 'bg-line text-muted') }}">
                        @if ($i < $current) ✓ @else {{ $i + 1 }} @endif
                    </div>
                    <div class="h-1 flex-1 {{ $i === count($steps) - 1 ? 'invisible' : ($i < $current ? 'bg-brand-700' : 'bg-line') }}"></div>
                </div>
                <span class="mt-1.5 text-[11px] leading-tight {{ $i === $current ? 'font-semibold text-brand-800' : 'text-muted' }}">
                    {{ $i === 0 && $status === \App\Enums\RequestStatus::NeedsRevision ? 'Perlu Perbaikan' : $step->label() }}
                </span>
            </li>
        @endforeach
    </ol>
@endif
