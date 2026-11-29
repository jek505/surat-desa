{{-- Survei kepuasan masyarakat (IKM sederhana) --}}
@php
    use App\Models\SatisfactionSurvey;
    $s = $summary;
    $maxDist = max(1, max($s['distribution']));
    $rate = $s['completed'] ? round($s['total'] / $s['completed'] * 100) : null;
    $gradeColor = match ($s['grade']['letter'] ?? null) {
        'A', 'B' => 'text-brand-700',
        'C' => 'text-kuning-700',
        'D' => 'text-bahaya-800',
        default => 'text-muted',
    };
@endphp
<x-layouts.staff title="Survei kepuasan" subtitle="Penilaian warga setelah surat diterima. Satu penilaian per pengajuan.">
    <form class="flex flex-wrap items-end gap-2.5">
        <label class="flex flex-col gap-1.5 text-sm font-semibold">Periode
            <select name="periode" onchange="this.form.submit()" class="input min-h-[46px] w-auto pr-9">
                <optgroup label="Bulan">
                    @foreach ($months as $m)
                        <option value="{{ $m->format('Y-m') }}" @selected($period === $m->format('Y-m'))>{{ $m->translatedFormat('F Y') }}</option>
                    @endforeach
                </optgroup>
                <optgroup label="Tahun">
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected($period === (string) $y)>Tahun {{ $y }}</option>
                    @endforeach
                </optgroup>
            </select>
        </label>
        <noscript><button class="btn-ghost min-h-[46px]">Tampilkan</button></noscript>
    </form>

    <div class="mt-5 grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-3">
        <div class="rounded-2xl border-[1.5px] border-line bg-white p-[18px]">
            <p class="text-sm font-semibold text-muted">Nilai IKM · {{ $label }}</p>
            <p class="mt-1 text-[34px] leading-none font-extrabold tabular-nums {{ $gradeColor }}">{{ $s['index'] !== null ? number_format($s['index'], 1, ',', '.') : '–' }}</p>
            <p class="mt-1.5 text-sm font-bold {{ $gradeColor }}">{{ $s['grade'] ? 'Mutu '.$s['grade']['letter'].' · '.$s['grade']['label'] : 'Belum ada penilaian' }}</p>
        </div>
        <div class="rounded-2xl border-[1.5px] border-line bg-white p-[18px]">
            <p class="text-sm font-semibold text-muted">Rata-rata bintang</p>
            <p class="mt-1 flex items-baseline gap-1.5">
                <span class="text-[34px] leading-none font-extrabold tabular-nums">{{ $s['average'] !== null ? number_format($s['average'], 2, ',', '.') : '–' }}</span>
                <span class="text-sm text-muted">dari 5</span>
            </p>
            <div class="mt-2 flex gap-0.5" aria-hidden="true">
                @for ($i = 1; $i <= 5; $i++)
                    <x-icon name="star" class="size-5 {{ $s['average'] !== null && $i <= round($s['average']) ? 'fill-kuning text-kuning' : 'text-line-strong' }}" stroke-width="1.6" />
                @endfor
            </div>
        </div>
        <div class="rounded-2xl border-[1.5px] border-line bg-white p-[18px]">
            <p class="text-sm font-semibold text-muted">Responden</p>
            <p class="mt-1 text-[34px] leading-none font-extrabold tabular-nums">{{ $s['total'] }}</p>
            <p class="mt-1.5 text-sm text-muted">{{ $rate !== null ? $rate.'% dari '.$s['completed'].' surat selesai' : 'Belum ada surat selesai' }}</p>
        </div>
    </div>

    <div class="mt-5 flex flex-wrap items-start gap-5">
        <section class="flex min-w-0 flex-[1_1_340px] flex-col gap-5">
            <div class="rounded-2xl border-[1.5px] border-line bg-white p-[22px]">
                <h2 class="text-base font-extrabold">Sebaran penilaian</h2>
                <ul class="mt-4 space-y-2.5">
                    @foreach ($s['distribution'] as $star => $n)
                        <li class="grid grid-cols-[130px_1fr_auto] items-center gap-3 text-sm" title="{{ $n }} penilaian {{ $star }} bintang">
                            <span class="flex items-center gap-1 font-semibold">{{ $star }} <x-icon name="star" class="size-4 fill-kuning text-kuning" /> <span class="text-xs font-normal text-muted">{{ SatisfactionSurvey::LABELS[$star] }}</span></span>
                            <span class="h-3 rounded-full bg-page"><span class="block h-3 rounded-full bg-brand-500" style="width: {{ $n / $maxDist * 100 }}%"></span></span>
                            <span class="w-8 text-right font-bold tabular-nums">{{ $n }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="rounded-2xl border-[1.5px] border-line bg-white p-[22px]">
                <h2 class="text-base font-extrabold">Per jenis surat</h2>
                @if ($s['per_type'])
                    <table class="mt-3 w-full text-sm">
                        <thead><tr class="text-left text-xs text-muted uppercase"><th class="py-2 font-bold">Jenis surat</th><th class="py-2 text-right font-bold">Responden</th><th class="py-2 text-right font-bold">Rata-rata</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($s['per_type'] as $row)
                                <tr><td class="py-2.5">{{ $row['name'] }}</td><td class="py-2.5 text-right tabular-nums">{{ $row['total'] }}</td><td class="py-2.5 text-right font-bold tabular-nums">{{ number_format($row['average'], 2, ',', '.') }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="mt-2 text-sm text-muted">Belum ada penilaian pada periode ini.</p>
                @endif
            </div>
        </section>

        <section class="flex min-w-0 flex-[1_1_380px] flex-col gap-3 rounded-2xl border-[1.5px] border-line bg-white p-[22px]">
            <h2 class="text-base font-extrabold">Saran dari warga</h2>
            @forelse ($s['comments'] as $c)
                <article class="rounded-xl bg-page p-3.5">
                    <div class="flex items-center justify-between gap-2 text-xs text-muted">
                        <span class="flex items-center gap-0.5" aria-label="{{ $c->rating }} bintang">
                            @for ($i = 1; $i <= 5; $i++)
                                <x-icon name="star" class="size-3.5 {{ $i <= $c->rating ? 'fill-kuning text-kuning' : 'text-line-strong' }}" />
                            @endfor
                        </span>
                        <span>{{ $c->letterType?->name }} · {{ $c->created_at->translatedFormat('j M Y') }}</span>
                    </div>
                    <p class="mt-1.5 text-sm whitespace-pre-line">{{ $c->comment }}</p>
                </article>
            @empty
                <p class="text-sm text-muted">Belum ada saran pada periode ini.</p>
            @endforelse
        </section>
    </div>

    <p class="mt-5 text-xs text-muted">Nilai IKM = rata-rata bintang × 20. Mutu pelayanan mengikuti rentang Permenpan-RB No. 14 Tahun 2017: A 88,31–100 · B 76,61–88,30 · C 65,00–76,60 · D di bawah 65. Ini survei sederhana satu pertanyaan, bukan survei 9 unsur lengkap.</p>
</x-layouts.staff>
