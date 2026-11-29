{{-- Mockup "Tinjau template baru" --}}
@php
    use App\Services\DocumentRenderer;
    use App\Services\PlaceholderCatalog as P;
    use Illuminate\Support\Str;
    $r = $draft['report'];
    $katalog = P::builtIn();
    $kolom = $type->fields()->pluck('label', 'key');
    $versi = (int) $type->versions()->max('version') + 1;
    $baris = collect($r['known'])->map(fn ($k) => [$k, $katalog[$k]['label'] ?? (($kolom[$k] ?? null) ? 'Kolom tambahan yang sudah ada' : 'Dikenal'), 'ok', null])
        ->concat(collect($r['custom'])->map(fn ($k) => [$k, 'Belum dikenal. Akan jadi kolom isian baru di formulir warga.', 'baru', null]))
        ->concat(collect($r['typo'])->map(fn ($saran, $k) => [$k, 'Tidak dikenal, mungkin maksud Anda '.P::tag($saran).'.', 'salah', $saran]))
        ->values();
    $gaya = [
        'ok' => ['bg-brand-700', 'check', 'bg-white'],
        'baru' => ['bg-[#C98F00]', 'plus', 'bg-[#FFFBEB]'],
        'salah' => ['bg-bahaya', 'x', 'bg-[#FFF5F4]'],
    ];
@endphp
<x-layouts.staff title="Tinjau template baru" :kepala="false">
    <a href="{{ route('staff.letter-types.edit', $type) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold no-underline hover:text-ink"><x-icon name="arrow-left" class="size-4" stroke-width="2.2" />{{ Str::after($type->name, 'Surat ') }}</a>
    <h1 class="mt-2.5 text-[28px] leading-tight font-extrabold tracking-[-0.02em]">Tinjau template baru</h1>
    <p class="mt-1 text-[15px] text-muted"><span class="font-mono font-bold text-ink">{{ $draft['name'] }}</span> · akan menjadi versi {{ $versi }}</p>

    <div class="mt-3.5 flex flex-wrap gap-2.5">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-100 px-3 py-[5px] text-[13px] font-bold text-brand-700"><x-icon name="check" class="size-3.5" stroke-width="2.6" />{{ count($r['known']) }} dikenal</span>
        @if ($r['custom'])<span class="inline-flex items-center gap-1.5 rounded-full bg-kuning-50 px-3 py-[5px] text-[13px] font-bold text-kuning-900"><x-icon name="plus" class="size-3.5" stroke-width="2.6" />{{ count($r['custom']) }} kolom baru</span>@endif
        @if ($r['typo'])<span class="inline-flex items-center gap-1.5 rounded-full bg-bahaya-50 px-3 py-[5px] text-[13px] font-bold text-bahaya-800"><x-icon name="x" class="size-3.5" stroke-width="2.6" />{{ count($r['typo']) }} salah ketik</span>@endif
    </div>

    <div class="mt-[18px] flex flex-wrap items-start gap-[18px]">
        <section class="min-w-0 flex-[3_1_460px] overflow-hidden rounded-2xl border-[1.5px] border-line bg-white">
            @forelse ($baris as $i => [$kode, $ket, $jenis, $saran])
                @php [$dot, $ikon, $bg] = $gaya[$jenis]; @endphp
                <div class="cek-masuk flex flex-wrap items-center gap-3 px-[18px] py-3 {{ $bg }} {{ $i ? 'border-t border-[#E4E9E5]' : '' }}" style="animation-delay: {{ min($i, 15) * 60 }}ms">
                    <span class="flex size-[26px] flex-none items-center justify-center rounded-full text-white {{ $dot }}"><x-icon :name="$ikon" class="size-3.5" stroke-width="3" /></span>
                    <span class="min-w-[200px] font-mono text-[15px] font-bold">{{ P::tag($kode) }}</span>
                    <span class="min-w-[160px] flex-1 text-sm text-[#3B4740]">{{ $ket }}</span>
                </div>
            @empty
                <p class="px-[18px] py-4 text-sm text-kuning-900">Tidak ada kode isian sama sekali. Surat akan tercetak tanpa data pemohon.</p>
            @endforelse
        </section>

        <aside class="flex min-w-0 flex-[2_1_300px] flex-col gap-3.5">
            <section class="rounded-2xl border-[1.5px] border-line bg-white p-4">
                <h2 class="text-[15px] font-extrabold">Pratinjau dengan data contoh</h2>
                @if (DocumentRenderer::isAvailable())
                    <div class="mt-2.5"><x-letter-preview :src="route('staff.letter-types.review-preview', $type)" :staff="true" /></div>
                @else
                    <div class="mt-2.5 flex h-[220px] flex-col items-center justify-center gap-1.5 rounded-lg border-[1.5px] border-dashed border-line-strong bg-[#F7F9F7] p-3 text-center">
                        <div class="h-[76px] w-[90px]"><x-pati pose="bingung" /></div>
                        <span class="text-[13px] text-[#3B4740]">Pratinjau muncul setelah LibreOffice terpasang.</span>
                    </div>
                @endif
            </section>
            @if ($r['typo'])
                <div class="rounded-xl bg-bahaya-50 p-3.5 text-sm leading-normal text-[#5E120B]">Perbaiki {{ count($r['typo']) }} salah ketik di file Word lalu unggah ulang sebelum menerbitkan. Surat lama tetap memakai versi saat diterbitkan.</div>
            @else
                <div class="rounded-xl bg-brand-100 p-3.5 text-sm leading-normal text-brand-700">Siap diterbitkan. Surat lama tetap memakai versi saat diterbitkan.@if ($r['custom']) Label kolom baru bisa diubah setelahnya.@endif</div>
            @endif
            <div class="flex gap-2">
                @if ($r['typo'])
                    <button type="button" disabled class="min-h-12 flex-1 rounded-[10px] bg-[#E8ECE9] text-[15px] font-bold text-[#3B4740]">Terbitkan versi {{ $versi }}</button>
                @else
                    <form method="POST" action="{{ route('staff.letter-types.publish', $type) }}" class="flex flex-1">@csrf<button class="tekan min-h-12 flex-1 rounded-[10px] bg-brand-700 text-[15px] font-bold text-white hover:bg-brand-800">Terbitkan versi {{ $versi }}</button></form>
                @endif
                <form method="POST" action="{{ route('staff.letter-types.cancel-review', $type) }}">@csrf<button class="tekan min-h-12 rounded-[10px] border-[1.5px] border-line bg-white px-4 text-[15px] font-bold">Batal</button></form>
            </div>
        </aside>
    </div>
</x-layouts.staff>
