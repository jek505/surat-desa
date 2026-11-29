<x-layouts.staff title="Status sistem">
    @php
        $style = [
            'ok' => ['bg-brand-100 text-brand-800', 'check', 'border-line'],
            'warn' => ['bg-kuning-50 text-kuning-900', 'alert', 'border-kuning-700'],
            'error' => ['bg-bahaya-50 text-bahaya-800 anim-denyut', 'x', 'border-bahaya'],
            'off' => ['bg-[#e8ece9] text-[#3b4740]', 'clock', 'border-line'],
        ];
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="kode text-sm font-normal text-muted">Diperiksa {{ $checkedAt->translatedFormat('j M Y, H.i') }}</p>
        <a href="{{ route('staff.system') }}" class="btn-secondary btn-sm">Periksa ulang</a>
    </div>
    <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($checks as $c)
            @php [$badge, $icon, $border] = $style[$c['level']]; @endphp
            <article class="flex flex-col gap-3 rounded-2xl border-[1.5px] bg-white p-5 {{ $border }}">
                <div class="flex items-center gap-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $badge }}"><x-icon :name="$icon" class="size-[18px]" stroke-width="2.4" /></span>
                    <div>
                        <h2 class="font-extrabold">{{ $c['title'] }}</h2>
                        <p class="text-sm font-bold {{ explode(' ', $badge)[1] }}">{{ $c['status'] }}</p>
                    </div>
                </div>
                <p class="text-sm leading-relaxed text-[#3b4740]">{{ $c['detail'] }}</p>
                @if ($c['command'])
                    <code class="kode block overflow-x-auto rounded-lg bg-ink px-3 py-2.5 text-[13px] font-normal whitespace-nowrap text-brand-200">{{ $c['command'] }}</code>
                @endif
            </article>
        @endforeach
    </div>
</x-layouts.staff>
