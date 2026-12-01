{{--
    Pratinjau surat sesuai template Word: kop, isi paragraf, tabel, cap air "DRAFT – BELUM SAH".
    - blocks: struktur paragraf/tabel dari DocxTemplate::previewBlocks() (bila tersedia)
    - values: [kode => nilai] dari server, atau
    - alpine: ekspresi Alpine untuk mode ringkas cadangan (saat template tidak tersedia).
--}}
@props(['title', 'rows' => [], 'alpine' => null, 'blocks' => [], 'values' => [], 'live' => false, 'tinggi' => 'min-h-[250px]'])
@php
    $isi = function (string $text) use ($values): string {
        return preg_replace_callback('/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/', function ($m) use ($values) {
            $v = $values[$m[1]] ?? '';

            return $v !== '' && $v !== null ? (string) $v : '…';
        }, $text);
    };
    $alignClass = fn (string $align) => match ($align) {
        'center' => 'text-center',
        'right' => 'text-right',
        'justify' => 'text-justify',
        default => 'text-left',
    };
@endphp
<div {{ $attributes->merge(['class' => "relative overflow-hidden rounded-[4px] border border-line bg-white px-[18px] py-4 font-serif text-[10.5px] leading-[1.55] text-ink sm:text-[12px] $tinggi"]) }}>
    @if (! empty($blocks))
        <div class="space-y-1.5">
            @foreach ($blocks as $block)
                @if ($block['type'] === 'p')
                    @if (empty($block['runs']))
                        <div class="h-2"></div>
                    @else
                        <p class="{{ $alignClass($block['align']) }} {{ $block['border'] ? 'border-b-2 border-ink pb-1.5 mb-2' : '' }}">
                            @foreach ($block['runs'] as $run)
                                @php $cls = trim(($run['bold'] ? 'font-bold ' : '').($run['underline'] ? 'underline' : '')); @endphp
                                @if ($live)
                                    <span @if ($cls) class="{{ $cls }}" @endif x-text="renderTeks(@js($run['text']))"></span>
                                @else
                                    <span @if ($cls) class="{{ $cls }}" @endif>{{ $isi($run['text']) }}</span>
                                @endif
                            @endforeach
                        </p>
                    @endif
                @elseif ($block['type'] === 'table')
                    <table class="my-1.5 w-full border-collapse">
                        @foreach ($block['rows'] as $row)
                            <tr>
                                @foreach ($row as $cell)
                                    <td class="pr-2 align-top">
                                        @foreach ($cell as $p)
                                            <div class="{{ $alignClass($p['align']) }}">
                                                @foreach ($p['runs'] as $run)
                                                    @php $cls = trim(($run['bold'] ? 'font-bold ' : '').($run['underline'] ? 'underline' : '')); @endphp
                                                    @if ($live)
                                                        <span @if ($cls) class="{{ $cls }}" @endif x-text="renderTeks(@js($run['text']))"></span>
                                                    @else
                                                        <span @if ($cls) class="{{ $cls }}" @endif>{{ $isi($run['text']) }}</span>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </table>
                @endif
            @endforeach
        </div>
    @else
        <div class="text-center font-sans text-[11px] font-extrabold uppercase sm:text-[13px]">Pemerintah {{ \App\Models\Setting::get('village_name') }}</div>
        <div class="mt-1 border-t-2 border-ink pt-px"><div class="border-t border-ink"></div></div>
        <div class="mt-2 text-center font-bold uppercase underline">{{ $title }}</div>
        <div class="text-center">Nomor: …/…/…</div>
        <div class="mt-2">Yang bertanda tangan di bawah ini menerangkan bahwa:</div>
        <table class="mt-1 border-collapse">
            @if ($alpine)
                <template x-for="([label, nilai], i) in {{ $alpine }}" :key="i">
                    <tr><td class="pr-1 align-top whitespace-nowrap" x-text="label"></td><td class="pr-1 align-top">:</td><td class="align-top break-words" x-text="nilai || '…'"></td></tr>
                </template>
            @else
                @foreach ($rows as $label => $nilai)
                    <tr><td class="pr-1 align-top whitespace-nowrap">{{ $label }}</td><td class="pr-1 align-top">:</td><td class="align-top break-words">{{ $nilai !== '' && $nilai !== null ? $nilai : '…' }}</td></tr>
                @endforeach
            @endif
        </table>
        <div class="mt-1.5">Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</div>
    @endif
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 flex flex-col items-center justify-around">
        <span class="-rotate-[28deg] font-sans text-[22px] font-extrabold whitespace-nowrap text-[rgba(180,35,24,.28)]">DRAFT – BELUM SAH</span>
        <span class="-rotate-[28deg] font-sans text-[22px] font-extrabold whitespace-nowrap text-[rgba(180,35,24,.28)]">DRAFT – BELUM SAH</span>
    </div>
</div>
