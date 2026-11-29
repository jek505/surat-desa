{{--
    Pratinjau ringkas surat (mockup "Detail + pratinjau"): kop, judul, isian, cap air "DRAFT – BELUM SAH".
    - rows: [label => nilai] dari server, atau
    - alpine: ekspresi Alpine yang menghasilkan [[label, nilai], ...] (dipakai di langkah pratinjau formulir).
--}}
@props(['title', 'rows' => [], 'alpine' => null, 'tinggi' => 'h-[250px]'])
<div {{ $attributes->merge(['class' => "relative overflow-hidden rounded-[4px] border border-line bg-white px-[18px] py-4 font-mono text-[9.5px] leading-[1.55] text-ink sm:text-[11px] $tinggi"]) }}>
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
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 flex flex-col items-center justify-around">
        <span class="-rotate-[28deg] font-sans text-[22px] font-extrabold whitespace-nowrap text-[rgba(180,35,24,.28)]">DRAFT – BELUM SAH</span>
        <span class="-rotate-[28deg] font-sans text-[22px] font-extrabold whitespace-nowrap text-[rgba(180,35,24,.28)]">DRAFT – BELUM SAH</span>
    </div>
</div>
