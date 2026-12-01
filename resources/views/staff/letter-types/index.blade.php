{{-- Mockup "Jenis surat & template" --}}
<x-layouts.staff title="Jenis surat & template">
    <x-slot:aksi>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('staff.letter-types.codes') }}" class="tekan inline-flex min-h-11 items-center rounded-[10px] border-[1.5px] border-brand-700 px-3.5 text-sm font-bold no-underline hover:bg-brand-50">Daftar kode isian</a>
            <a href="{{ route('staff.letter-types.create') }}" class="tekan inline-flex min-h-11 items-center gap-2 rounded-[10px] bg-brand-700 px-3.5 text-sm font-bold text-white no-underline hover:bg-brand-800 hover:text-white"><x-icon name="plus" class="size-[18px]" stroke-width="2.2" />Jenis surat baru</a>
        </div>
    </x-slot:aksi>
    <p class="-mt-4 mb-5 text-[15px] text-muted">Template Word dengan kode isian seperti <span class="font-mono font-bold text-ink">@{{nama}}</span>.</p>

    <div class="grid grid-cols-[repeat(auto-fill,minmax(320px,1fr))] gap-3.5">
        @foreach ($types as $i => $t)
            @php
                $aktif = $t->is_active && $t->current_version_id;
                [$label, $cls] = match (true) {
                    ! $t->current_version_id => ['Belum ada template', 'bg-kuning-50 text-kuning-900'],
                    $t->is_active => ['Aktif', 'bg-brand-100 text-brand-700'],
                    default => ['Nonaktif', 'bg-[#E8ECE9] text-[#3B4740]'],
                };
                $reqs = $t->needs_attachments ? $t->requirements : collect();
                $wajib = $reqs->where('is_required', true)->count();
                $berkas = $reqs->isEmpty() ? 'Tanpa berkas' : $reqs->count().' berkas'.($wajib ? ($wajib === $reqs->count() ? ' wajib' : '') : ' opsional');
            @endphp
            <a href="{{ route('staff.letter-types.edit', $t) }}" class="kartu-garis baris flex flex-col gap-3 rounded-2xl border-[1.5px] border-line bg-white p-[18px] text-ink no-underline hover:text-ink {{ $aktif ? '' : 'opacity-80' }}" style="animation-delay: {{ $i * 40 }}ms">
                <span class="flex items-center gap-3">
                    <span class="flex size-11 flex-none items-center justify-center rounded-xl bg-[#E4ECE6] text-brand-700"><x-icon :name="'surat-'.$t->code" class="size-[22px]" /></span>
                    <span class="min-w-0 flex-1"><strong class="block text-base">{{ $t->name }}</strong><span class="font-mono text-[13px] text-[#3B4740]">kode {{ $t->code }} · {{ $t->classification_code }}</span></span>
                    <span class="rounded-full px-2.5 py-[3px] text-xs font-bold whitespace-nowrap {{ $cls }}">{{ $label }}</span>
                </span>
                <span class="flex flex-wrap gap-4 border-t border-[#E4E9E5] pt-3 text-[13px] text-[#3B4740]">
                    <span>Template <strong class="font-mono text-ink">{{ $t->currentVersion ? 'v'.$t->currentVersion->version : '–' }}</strong></span>
                    <span>{{ $t->fields_count }} kolom tambahan</span>
                    <span>{{ $berkas }}</span>
                </span>
            </a>
        @endforeach
    </div>
    @if ($types->hasPages())
        <div class="mt-5">{{ $types->links() }}</div>
    @endif
</x-layouts.staff>
