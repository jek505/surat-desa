{{-- Mockup "Daftar kode isian" --}}
@php
    use App\Services\PlaceholderCatalog as P;
    $judul = ['Data diri' => 'Data orang yang dibuatkan surat', 'Pengajuan' => 'Pengajuan', 'Surat' => 'Surat', 'Desa' => 'Desa'];
    $grup = collect($catalog)->groupBy(fn ($i) => $i['group'], true);
@endphp
<x-layouts.staff title="Daftar kode isian" :kepala="false">
    <a href="{{ route('staff.letter-types.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold no-underline hover:text-ink"><x-icon name="arrow-left" class="size-4" stroke-width="2.2" />Jenis surat</a>
    <h1 class="mt-2.5 text-[28px] leading-tight font-extrabold tracking-[-0.02em]">Daftar kode isian</h1>
    <p class="mt-1 max-w-[640px] text-[15px] text-muted">Salin kode lalu tempel di template Word. Kode yang tidak ada di daftar ini akan menjadi kolom isian baru.</p>

    <div class="mt-5 flex max-w-[900px] flex-col gap-[18px]" x-data="{ tersalin: null, salin(k) { try { navigator.clipboard.writeText(k) } catch (e) {} this.tersalin = k; setTimeout(() => this.tersalin === k && (this.tersalin = null), 1800) } }">
        @foreach ($grup as $nama => $items)
            <section class="overflow-hidden rounded-2xl border-[1.5px] border-line bg-white">
                <h2 class="bg-[#F7F9F7] px-[18px] py-3.5 text-[13px] font-bold tracking-[0.06em] text-muted uppercase">{{ $judul[$nama] ?? $nama }}</h2>
                @foreach ($items as $key => $item)
                    @php $tag = P::tag($key); @endphp
                    <div class="flex flex-wrap items-center gap-3 border-t border-[#E4E9E5] px-[18px] py-2.5">
                        <span class="w-[230px] font-mono text-[15px] font-bold">{{ $tag }}</span>
                        <span class="min-w-[160px] flex-1 text-sm">{{ $item['label'] }}</span>
                        <span class="min-w-[180px] font-mono text-[13px] text-muted">{{ $item['sample'] }}</span>
                        <button type="button" @click="salin(@js($tag))" aria-label="Salin {{ $tag }}"
                            class="tekan min-h-9 flex-none rounded-lg border-[1.5px] px-3 text-[13px] font-bold"
                            :class="tersalin === @js($tag) ? 'border-brand-700 bg-brand-700 text-white' : 'border-line bg-white text-brand-700'"
                            x-text="tersalin === @js($tag) ? 'Tersalin' : 'Salin'">Salin</button>
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>
</x-layouts.staff>
