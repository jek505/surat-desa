{{-- Mockup "Buku agenda" --}}
@php
    use App\Enums\Role;
    use Illuminate\Support\Str;
    $canManage = auth()->user()->hasRole(Role::Admin, Role::Operator);
    $ctl = 'min-h-[42px] rounded-[10px] border-[1.5px] border-line-strong bg-white px-2.5 text-sm text-ink focus:border-brand-700 focus:outline-none';
@endphp
<x-layouts.staff title="Buku agenda surat keluar" subtitle="Disimpan permanen, termasuk surat yang dibatalkan.">
    <x-slot:aksi>
        <div class="flex flex-wrap gap-2">
            @if ($canManage)
                <a href="{{ route('staff.agenda.manual') }}" class="tekan inline-flex min-h-11 items-center gap-2 rounded-[10px] border-[1.5px] border-brand-700 px-3.5 text-sm font-bold no-underline hover:bg-brand-50">Catat surat manual</a>
            @endif
            <a href="{{ route('staff.agenda.export', request()->query()) }}" class="tekan inline-flex min-h-11 items-center gap-2 rounded-[10px] bg-brand-700 px-3.5 text-sm font-bold text-white no-underline hover:bg-brand-800 hover:text-white"><x-icon name="download" class="size-[18px]" stroke-width="2" />Unduh CSV</a>
        </div>
    </x-slot:aksi>

    <form class="flex flex-wrap items-end gap-2.5" x-data @change="$el.requestSubmit()">
        <label class="flex flex-col gap-1 text-[13px] font-semibold">Dari tanggal<input type="date" name="from" value="{{ request('from') }}" class="{{ $ctl }}"></label>
        <label class="flex flex-col gap-1 text-[13px] font-semibold">Sampai<input type="date" name="to" value="{{ request('to') }}" class="{{ $ctl }}"></label>
        <label class="flex flex-col gap-1 text-[13px] font-semibold">Jenis surat
            <select name="type" class="{{ $ctl }}"><option value="">Semua</option>@foreach ($types as $t)<option value="{{ $t->id }}" @selected(request('type') == $t->id)>{{ Str::after($t->name, 'Surat ') }}</option>@endforeach</select>
        </label>
        <label class="flex flex-col gap-1 text-[13px] font-semibold">Keterangan
            <select name="status" class="{{ $ctl }}"><option value="">Semua</option><option value="active" @selected(request('status') === 'active')>Berlaku</option><option value="cancelled" @selected(request('status') === 'cancelled')>Dibatalkan</option></select>
        </label>
        <label class="flex flex-[1_1_200px] flex-col gap-1 text-[13px] font-semibold">Cari<input type="search" name="q" value="{{ request('q') }}" placeholder="Nomor atau nama" class="{{ $ctl }}"></label>
        <button class="sr-only">Terapkan</button>
    </form>

    <section class="mt-4 overflow-hidden rounded-2xl border-[1.5px] border-line bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#F7F9F7] text-left text-xs tracking-[0.04em] text-muted uppercase">
                        <th class="px-4 py-3">Nomor surat</th><th class="px-2 py-3">Tanggal</th><th class="px-2 py-3">Jenis</th><th class="px-2 py-3">Atas nama</th><th class="px-2 py-3">Asal</th><th class="px-4 py-3">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($letters as $i => $l)
                        @php
                            $batal = $l->isCancelled();
                            $asal = $l->is_manual ? 'Catat manual' : ($l->letterRequest?->user_id ? 'Online' : 'Datang langsung');
                        @endphp
                        <tr class="baris border-t border-[#E4E9E5] {{ $batal ? 'text-muted' : 'text-ink' }}" style="animation-delay: {{ min($i, 12) * 25 }}ms" x-data="{ batalkan: false }">
                            <td class="px-4 py-3 font-mono text-[15px] font-bold whitespace-nowrap {{ $batal ? 'line-through' : '' }}">
                                @if ($l->letterRequest)<a href="{{ route('staff.requests.show', $l->letterRequest) }}" class="text-current">{{ $l->number }}</a>@else{{ $l->number }}@endif
                            </td>
                            <td class="px-2 py-3 whitespace-nowrap">{{ $l->issued_on->translatedFormat('j M Y') }}</td>
                            <td class="px-2 py-3">{{ Str::after($l->letterType->name, 'Surat ') }}</td>
                            <td class="px-2 py-3 font-semibold">{{ $l->subject_name }}</td>
                            <td class="px-2 py-3 text-[13px]">{{ $asal }}</td>
                            <td class="px-4 py-3">
                                <span @class(['inline-flex items-center rounded-full px-2.5 py-[3px] text-xs font-bold', 'bg-bahaya-50 text-bahaya-800' => $batal, 'bg-brand-100 text-brand-700' => ! $batal])>{{ $batal ? 'Dibatalkan' : 'Berlaku' }}</span>
                                @if ($l->handed_over_at)
                                    <span class="mt-0.5 block text-xs text-muted">Diserahkan {{ $l->handed_over_at->translatedFormat('j M') }} · {{ $l->recipient_name }}</span>
                                @elseif ($batal && $l->cancel_reason)
                                    <span class="mt-0.5 block text-xs">{{ $l->cancel_reason }}</span>
                                @endif
                                @if ($l->is_manual && ! $batal && $canManage)
                                    <button type="button" x-show="! batalkan" @click="batalkan = true" class="mt-1 block text-xs font-bold text-bahaya-800 hover:underline">Batalkan</button>
                                    <form method="POST" action="{{ route('staff.agenda.cancel', $l) }}" x-show="batalkan" x-cloak class="buka mt-1.5 flex gap-1.5">
                                        @csrf
                                        <input name="reason" required placeholder="Alasan pembatalan" data-label="Alasan pembatalan" class="min-h-9 min-w-0 flex-1 rounded-lg border-[1.5px] border-line-strong px-2 text-xs focus:border-brand-700 focus:outline-none">
                                        <button class="min-h-9 rounded-lg bg-bahaya px-2.5 text-xs font-bold text-white">Batalkan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-muted">Belum ada surat yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($letters->hasPages())
            <div class="border-t border-[#E4E9E5] px-4 py-3">{{ $letters->links() }}</div>
        @endif
    </section>
</x-layouts.staff>
