@php use App\Enums\RequestStatus; @endphp
<x-layouts.staff title="Pengajuan surat">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-1 text-sm">
            @foreach (array_merge(RequestStatus::cases(), ['all']) as $s)
                @php $value = $s === 'all' ? 'all' : $s->value; @endphp
                <a href="{{ route('staff.requests.index', ['status' => $value] + request()->only('q', 'type')) }}"
                    class="rounded-full px-3.5 py-1.5 font-semibold {{ $status === $value ? 'bg-ink text-white' : 'bg-white text-muted ring-1 ring-line hover:text-ink hover:ring-line-strong' }}">
                    {{ $s === 'all' ? 'Semua' : $s->label() }}
                </a>
            @endforeach
        </div>
        @if (auth()->user()->hasRole(\App\Enums\Role::Admin, \App\Enums\Role::Operator))
            <a href="{{ route('staff.requests.offline') }}" class="btn-primary"><x-icon name="user-plus" class="size-4" /> Warga datang langsung</a>
        @endif
    </div>

    <form class="mt-4 flex flex-wrap gap-2">
        <input type="hidden" name="status" value="{{ $status }}">
        <label class="relative min-w-60 flex-1 sm:max-w-sm">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
            <input type="search" name="q" value="{{ $search }}" class="input pl-10" placeholder="Cari kode, nama pemohon, atau pemilik akun" aria-label="Cari pengajuan">
        </label>
        <select name="type" class="input max-w-xs">
            <option value="">Semua jenis surat</option>
            @foreach ($types as $t)<option value="{{ $t->id }}" @selected(request('type') == $t->id)>{{ $t->name }}</option>@endforeach
        </select>
        <input type="date" name="date" value="{{ request('date') }}" class="input max-w-[170px]" title="Tanggal pengajuan">
        <button class="btn-secondary">Cari</button>
    </form>

    <div class="mt-4 card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Kode</th><th>Pemohon</th><th>Jenis surat</th><th>Masuk</th><th>Status</th><th></th></tr></thead>
            <tbody class="divide-y divide-line">
                @forelse ($requests as $r)
                    <tr class="cursor-pointer hover:bg-brand-50/60" onclick="if (! event.target.closest('a, button')) window.location = '{{ route('staff.requests.show', $r) }}'">
                        <td><a href="{{ route('staff.requests.show', $r) }}" class="kode text-[13px] text-brand-700 hover:underline">{{ $r->code }}</a></td>
                        <td>
                            <strong class="block">{{ $r->subject_name }}</strong>
                            <span class="text-xs text-muted">
                                @if (! $r->user) Datang langsung
                                @elseif ($r->relationship === \App\Enums\Relationship::Self) Akun sendiri
                                @else {{ $r->relationship->label() }} dari {{ $r->user->name }}
                                @endif
                            </span>
                        </td>
                        <td>{{ $r->letterType->name }}</td>
                        <td class="whitespace-nowrap text-xs text-muted">{{ $r->created_at->translatedFormat('j M, H:i') }}<span class="block">{{ $r->created_at->diffForHumans() }}</span></td>
                        <td><x-status-badge :status="$r->status" /></td>
                        <td class="text-right">
                            @if ($r->user && in_array($r->status, [\App\Enums\RequestStatus::Ready, \App\Enums\RequestStatus::Completed], true))
                                <a href="{{ $r->whatsappUrl() }}" target="_blank" rel="noopener" title="{{ $r->whatsappLabel() }}" class="btn-wa btn-sm"><x-icon-wa /> WA</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty>Tidak ada pengajuan.</x-empty></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $requests->links() }}</div>
</x-layouts.staff>
