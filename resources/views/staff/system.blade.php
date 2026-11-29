{{-- Mockup "Status sistem" --}}
@php
    $style = [
        'ok' => ['bg-brand-100 text-brand-700', 'M5 12.5l4.5 4.5L19 7', 'border-line', ''],
        'warn' => ['bg-kuning-50 text-kuning-900', 'M12 8v5M12 16.5h.01', 'border-[#C98F00]', ''],
        'error' => ['bg-bahaya-50 text-bahaya-800', 'M6 6l12 12M18 6L6 18', 'border-bahaya', 'denyut-merah'],
        'off' => ['bg-[#E8ECE9] text-[#3B4740]', 'M8 12h8', 'border-line', ''],
    ];
@endphp
<x-layouts.staff title="Status sistem" :kepala="false">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-[30px] leading-tight font-extrabold tracking-[-0.025em]">Status sistem</h1>
            <p class="mt-1 font-mono text-sm text-muted">Diperiksa {{ $checkedAt->translatedFormat('j M Y, H.i') }}</p>
        </div>
        <a href="{{ route('staff.system') }}" class="tekan inline-flex min-h-11 items-center rounded-[10px] border-[1.5px] border-brand-700 bg-white px-4 text-sm font-bold no-underline hover:bg-brand-50">Periksa ulang</a>
    </div>
    @if (session()->hasAny(['success', 'error', 'warning']))<div class="mt-4"><x-flash /></div>@endif
    <div class="mt-5 grid grid-cols-[repeat(auto-fill,minmax(320px,1fr))] gap-3.5">
        @foreach ($checks as $i => $c)
            @php [$badge, $d, $border, $anim] = $style[$c['level']]; @endphp
            <article class="baris flex flex-col gap-2.5 rounded-2xl border-[1.5px] bg-white p-[18px] {{ $border }}" style="animation-delay: {{ $i * 50 }}ms">
                <div class="flex items-center gap-3">
                    <span class="flex size-9 flex-none items-center justify-center rounded-full {{ $badge }} {{ $anim }}"><x-icon :d="$d" class="size-[18px]" stroke-width="2.6" /></span>
                    <div class="flex-1">
                        <h2 class="text-base font-extrabold">{{ $c['title'] }}</h2>
                        <span class="text-[13px] font-bold {{ explode(' ', $badge)[1] }}">{{ $c['status'] }}</span>
                    </div>
                </div>
                <p class="text-sm leading-[1.55] text-[#3B4740]">{{ $c['detail'] }}</p>
                @if ($c['command'])
                    <code class="block overflow-x-auto rounded-lg bg-ink px-3 py-2.5 font-mono text-[13px] whitespace-nowrap text-brand-200">{{ $c['command'] }}</code>
                @endif
            </article>
        @endforeach
    </div>
</x-layouts.staff>
