{{-- Mockup "Log aktivitas" --}}
@php
    $ctl = 'min-h-[42px] rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-700 focus:outline-none';
    $gaya = function (string $aksi) {
        return match (true) {
            in_array($aksi, ['nik.viewed', 'account.password_reset', 'account.verify_failed', 'account.phone_changed', 'account.photo_removed', 'attachment.viewed'], true) => ['eye', 'bg-kuning-50 text-kuning-900'],
            str_starts_with($aksi, 'letter.downloaded'), $aksi === 'agenda.exported', $aksi === 'account.data_exported' => ['download', 'bg-[#E8ECE9] text-[#3B4740]'],
            str_contains($aksi, 'approved'), str_contains($aksi, 'activated'), str_contains($aksi, 'signed'), str_contains($aksi, 'completed') => ['check', 'bg-brand-100 text-brand-700'],
            str_contains($aksi, 'rejected'), str_contains($aksi, 'cancelled'), str_contains($aksi, 'deleted') => ['x', 'bg-bahaya-50 text-bahaya-800'],
            str_starts_with($aksi, 'account.'), str_starts_with($aksi, 'staff.') => ['user', 'bg-[#E8ECE9] text-[#3B4740]'],
            default => ['doc', 'bg-[#E8ECE9] text-[#3B4740]'],
        };
    };
    $tanggalSebelumnya = null;
@endphp
<x-layouts.staff title="Log aktivitas" subtitle="Catatan siapa melakukan apa. Tidak bisa diubah atau dihapus dari aplikasi.">
    <form class="flex flex-wrap gap-2.5" x-data @change="$el.requestSubmit()">
        <select name="petugas" aria-label="Saring petugas" class="{{ $ctl }}">
            <option value="">Semua petugas</option>
            @foreach ($staff as $s)<option value="{{ $s->id }}" @selected(request('petugas') == $s->id)>{{ $s->name }}</option>@endforeach
        </select>
        <select name="aksi" aria-label="Saring jenis aksi" class="{{ $ctl }}">
            <option value="">Semua aksi</option>
            @foreach ($groups as $k => $label)<option value="{{ $k }}" @selected(request('aksi') === $k)>{{ $label }}</option>@endforeach
        </select>
        <input type="date" name="tanggal" value="{{ request('tanggal') }}" aria-label="Tanggal" class="{{ $ctl }}">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode, nama, atau nomor" aria-label="Cari aktivitas" class="{{ $ctl }} min-w-[220px] flex-1">
        <button class="sr-only">Saring</button>
    </form>

    <section class="mt-4 overflow-hidden rounded-2xl border-[1.5px] border-line bg-white">
        @forelse ($logs as $i => $log)
            @php
                [$ikon, $warna] = $gaya($log->action);
                $tgl = $log->created_at->translatedFormat('l, j F Y');
            @endphp
            @if ($tgl !== $tanggalSebelumnya)
                <p class="border-t border-[#E4E9E5] bg-[#F7F9F7] px-[18px] py-2 text-xs font-bold tracking-[0.04em] text-muted uppercase first:border-t-0">{{ $tgl }}</p>
                @php $tanggalSebelumnya = $tgl; @endphp
            @endif
            <div class="baris flex flex-wrap items-center gap-3.5 border-t border-[#E4E9E5] px-[18px] py-3" style="animation-delay: {{ min($i, 15) * 25 }}ms">
                <span class="w-[54px] font-mono text-sm text-muted">{{ $log->created_at->format('H.i') }}</span>
                <span class="flex size-8 flex-none items-center justify-center rounded-lg {{ $warna }}"><x-icon :name="$ikon" class="size-4" stroke-width="2.2" /></span>
                <span class="min-w-[260px] flex-1 text-sm">
                    <strong>{{ $log->user?->name ?? 'Sistem' }}</strong> · {{ $log->description }}
                    @if ($log->properties)
                        <span class="block text-xs text-muted">{{ collect($log->properties)->map(fn ($v, $k) => str_replace('_', ' ', $k).': '.(is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE)))->join(' · ') }}</span>
                    @endif
                </span>
                <span class="font-mono text-xs text-muted">{{ $log->ip }}</span>
            </div>
        @empty
            <p class="px-[18px] py-8 text-center text-sm text-muted">Tidak ada aktivitas yang cocok.</p>
        @endforelse
        @if ($logs->hasPages())
            <div class="border-t border-[#E4E9E5] px-4 py-3">{{ $logs->links() }}</div>
        @endif
    </section>
</x-layouts.staff>
