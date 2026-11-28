@props(['status'])
@php
    $colors = [
        'blue' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-600/30',
        'indigo' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
        'green' => 'bg-green-50 text-green-700 ring-green-600/20',
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-500/20',
        'red' => 'bg-red-50 text-red-700 ring-red-600/20',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset whitespace-nowrap '.($colors[$status->color()] ?? $colors['slate'])]) }}>
    {{ $status->label() }}
</span>
