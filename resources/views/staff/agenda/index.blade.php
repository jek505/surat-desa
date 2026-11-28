<x-layouts.staff title="Buku agenda surat keluar">
    <form class="flex flex-wrap items-end gap-2">
        <div><label class="label">Dari</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
        <div><label class="label">Sampai</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
        <div><label class="label">Jenis</label>
            <select name="type" class="input"><option value="">Semua</option>@foreach ($types as $t)<option value="{{ $t->id }}" @selected(request('type') == $t->id)>{{ $t->name }}</option>@endforeach</select>
        </div>
        <div><label class="label">Status</label>
            <select name="status" class="input"><option value="">Semua</option><option value="active" @selected(request('status') === 'active')>Berlaku</option><option value="cancelled" @selected(request('status') === 'cancelled')>Dibatalkan</option></select>
        </div>
        <div><label class="label">Cari</label><input name="q" value="{{ request('q') }}" class="input" placeholder="Nomor atau nama"></div>
        <button class="btn-secondary">Terapkan</button>
        <a href="{{ route('staff.agenda.export', request()->query()) }}" class="btn-secondary">Ekspor CSV (Excel)</a>
        @if (auth()->user()->hasRole(\App\Enums\Role::Admin, \App\Enums\Role::Operator))
            <a href="{{ route('staff.agenda.manual') }}" class="btn-primary ml-auto">+ Input surat manual</a>
        @endif
    </form>

    <div class="mt-4 card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Nomor surat</th><th>Tanggal</th><th>Jenis</th><th>Nama</th><th>Penandatangan</th><th>Status</th><th>Penyerahan</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($letters as $l)
                    <tr class="{{ $l->isCancelled() ? 'bg-red-50/40 text-slate-400' : '' }}">
                        <td class="font-mono text-xs">
                            @if ($l->letterRequest)<a href="{{ route('staff.requests.show', $l->letterRequest) }}" class="link">{{ $l->number }}</a>@else{{ $l->number }}@endif
                            @if ($l->is_manual)<span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 font-sans text-[10px] text-slate-600">manual</span>@endif
                        </td>
                        <td class="whitespace-nowrap">{{ $l->issued_on->format('d/m/Y') }}</td>
                        <td>{{ $l->letterType->name }}</td>
                        <td class="font-medium">{{ $l->subject_name }}</td>
                        <td class="text-xs">{{ $l->signatory_name }}</td>
                        <td>
                            <span class="text-xs font-medium {{ $l->isCancelled() ? 'text-red-700' : 'text-green-700' }}">{{ $l->status->label() }}</span>
                            @if ($l->is_manual && ! $l->isCancelled() && auth()->user()->hasRole(\App\Enums\Role::Admin, \App\Enums\Role::Operator))
                                <form method="POST" action="{{ route('staff.agenda.cancel', $l) }}" x-data class="mt-1" @submit="const r = prompt('Alasan pembatalan:'); if (! r) { $event.preventDefault(); } else { $el.querySelector('[name=reason]').value = r; }">
                                    @csrf<input type="hidden" name="reason"><button class="text-xs text-red-700 hover:underline">Batalkan</button>
                                </form>
                            @endif
                        </td>
                        <td class="text-xs">{{ $l->handed_over_at ? $l->handed_over_at->format('d/m/Y').' · '.$l->recipient_name : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty>Belum ada surat.</x-empty></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $letters->links() }}</div>
</x-layouts.staff>
