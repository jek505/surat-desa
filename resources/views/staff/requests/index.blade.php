@php use App\Enums\RequestStatus; @endphp
<x-layouts.staff title="Pengajuan surat">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-1 text-sm">
            @foreach (array_merge(RequestStatus::cases(), ['all']) as $s)
                @php $value = $s === 'all' ? 'all' : $s->value; @endphp
                <a href="{{ route('staff.requests.index', ['status' => $value] + request()->only('q', 'type')) }}"
                    class="rounded-lg px-3 py-1.5 {{ $status === $value ? 'bg-brand-600 font-semibold text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                    {{ $s === 'all' ? 'Semua' : $s->label() }}
                </a>
            @endforeach
        </div>
        @if (auth()->user()->hasRole(\App\Enums\Role::Admin, \App\Enums\Role::Operator))
            <a href="{{ route('staff.requests.offline') }}" class="btn-primary">+ Pengajuan offline</a>
        @endif
    </div>

    <form class="mt-4 flex flex-wrap gap-2">
        <input type="hidden" name="status" value="{{ $status }}">
        <input name="q" value="{{ $search }}" class="input max-w-xs" placeholder="Cari kode, nama pemohon, atau pemilik akun">
        <select name="type" class="input max-w-xs">
            <option value="">Semua jenis surat</option>
            @foreach ($types as $t)<option value="{{ $t->id }}" @selected(request('type') == $t->id)>{{ $t->name }}</option>@endforeach
        </select>
        <input type="date" name="date" value="{{ request('date') }}" class="input max-w-[170px]" title="Tanggal pengajuan">
        <button class="btn-secondary">Cari</button>
    </form>

    <div class="mt-4 card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Kode</th><th>Nama dalam surat</th><th>Jenis surat</th><th>Pemilik akun</th><th>Diajukan</th><th>Status</th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($requests as $r)
                    <tr class="cursor-pointer hover:bg-brand-50/60" onclick="if (! event.target.closest('a, button')) window.location = '{{ route('staff.requests.show', $r) }}'">
                        <td><a href="{{ route('staff.requests.show', $r) }}" class="link font-mono text-xs">{{ $r->code }}</a></td>
                        <td class="font-medium">{{ $r->subject_name }}</td>
                        <td>{{ $r->letterType->name }}</td>
                        <td>{{ $r->user?->name ?? 'Offline' }} @if ($r->user && $r->relationship !== \App\Enums\Relationship::Self)<span class="text-xs text-slate-500">({{ $r->relationship->label() }})</span>@endif</td>
                        <td class="whitespace-nowrap text-xs text-slate-500">{{ $r->created_at->locale('id')->translatedFormat('j M Y H:i') }}</td>
                        <td><x-status-badge :status="$r->status" /></td>
                        <td class="text-right">
                            @if ($r->user && in_array($r->status, [\App\Enums\RequestStatus::Ready, \App\Enums\RequestStatus::Completed], true))
                                <a href="{{ $r->whatsappUrl() }}" target="_blank" rel="noopener" title="{{ $r->whatsappLabel() }}" class="btn btn-sm bg-[#25D366] text-white hover:bg-[#1ebe5a]"><x-icon-wa /> WA</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty>Tidak ada pengajuan.</x-empty></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $requests->links() }}</div>
</x-layouts.staff>
