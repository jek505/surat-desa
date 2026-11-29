{{-- Mockup "Pengajuan · daftar" --}}
@php
    use App\Enums\Relationship;
    use App\Enums\RequestStatus;
    use App\Enums\Role;
    use Illuminate\Support\Str;
    $select = 'min-h-11 rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 text-[15px] text-ink focus:border-brand-700 focus:outline-none';
    $label = fn (RequestStatus $s) => match ($s) { RequestStatus::NeedsRevision => 'Perlu perbaikan', RequestStatus::Ready => 'Siap diambil', default => $s->label() };
@endphp
<x-layouts.staff title="Pengajuan" subtitle="Semua pengajuan, termasuk yang dibuat petugas untuk warga yang datang langsung.">
    <x-slot:aksi>
        @if (auth()->user()->hasRole(Role::Admin, Role::Operator))
            <a href="{{ route('staff.requests.offline') }}" class="tekan inline-flex min-h-11 items-center gap-2 rounded-[10px] bg-brand-700 px-4 text-sm font-bold text-white no-underline hover:bg-brand-800 hover:text-white"><x-icon name="plus" class="size-[18px]" stroke-width="2.2" />Pengajuan warga datang langsung</a>
        @endif
    </x-slot:aksi>

    <form class=" flex flex-wrap items-center gap-2.5" x-data @change="$el.requestSubmit()">
        <label class="flex min-h-11 flex-[2_1_260px] items-center gap-2 rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 focus-within:border-brand-700">
            <x-icon name="search" class="size-[18px] text-muted" stroke-width="2" />
            <input type="search" name="q" value="{{ $search }}" aria-label="Cari pengajuan" placeholder="Cari kode, nama pemohon, atau pemilik akun" class="min-w-0 flex-1 bg-transparent text-[15px] text-ink focus:outline-none">
        </label>
        <select name="status" aria-label="Saring status" class="{{ $select }} flex-[1_1_160px]">
            <option value="all">Semua status</option>
            @foreach (RequestStatus::cases() as $s)<option value="{{ $s->value }}" @selected($status === $s->value)>{{ $label($s) }}</option>@endforeach
        </select>
        <select name="type" aria-label="Saring jenis surat" class="{{ $select }} flex-[1_1_160px]">
            <option value="">Semua jenis surat</option>
            @foreach ($types as $t)<option value="{{ $t->id }}" @selected(request('type') == $t->id)>{{ Str::after($t->name, 'Surat ') }}</option>@endforeach
        </select>
        <input type="date" name="date" value="{{ request('date') }}" aria-label="Tanggal masuk" class="{{ $select }} flex-[0_1_170px]">
        <button class="sr-only">Cari</button>
    </form>

    <section class="mt-4 overflow-hidden rounded-2xl border-[1.5px] border-line bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#F7F9F7] text-left text-xs tracking-[0.04em] text-muted uppercase">
                        <th class="px-4 py-3 font-bold">Kode</th>
                        <th class="px-2 py-3 font-bold">Pemohon</th>
                        <th class="px-2 py-3 font-bold">Jenis surat</th>
                        <th class="px-2 py-3 font-bold">Masuk</th>
                        <th class="px-4 py-3 font-bold">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $i => $r)
                        <tr class="baris cursor-pointer border-t border-[#E4E9E5] hover:bg-page" style="animation-delay: {{ min($i, 12) * 30 }}ms"
                            onclick="if (! event.target.closest('a, button')) window.location = '{{ route('staff.requests.show', $r) }}'">
                            <td class="px-4 py-3"><a href="{{ route('staff.requests.show', $r) }}" class="font-mono text-[15px] font-bold whitespace-nowrap">{{ $r->code }}</a></td>
                            <td class="px-2 py-3">
                                <strong class="block">{{ $r->subject_name }}</strong>
                                <span class="text-xs text-muted">
                                    @if (! $r->user)
                                        datang langsung
                                    @elseif ($r->relationship === Relationship::Self)
                                        akun sendiri
                                    @else
                                        oleh {{ $r->user->name }}, {{ Str::lower($r->relationship->label()) }}
                                    @endif
                                </span>
                            </td>
                            <td class="px-2 py-3">{{ Str::after($r->letterType->name, 'Surat ') }}</td>
                            <td class="px-2 py-3 whitespace-nowrap text-[#3B4740]">{{ $r->created_at->translatedFormat('j M, H.i') }}</td>
                            <td class="px-4 py-3">
                                <span class="flex items-center gap-2">
                                    <x-status-badge :status="$r->status" />
                                    @if ($r->contactPhone() && in_array($r->status, [RequestStatus::Ready, RequestStatus::Completed], true))
                                        <a href="{{ $r->whatsappUrl() }}" target="_blank" rel="noopener" title="{{ $r->whatsappLabel() }}" aria-label="{{ $r->whatsappLabel() }}" class="flex size-8 items-center justify-center rounded-lg border-[1.5px] border-line text-[#1A7F45] hover:border-[#1A7F45]"><x-icon-wa class="size-4" /></a>
                                    @endif
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <div class="mx-auto h-[110px] w-[130px]"><x-pati pose="bingung" /></div>
                                <p class="mt-2 text-sm font-semibold">Tidak ada pengajuan yang cocok.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->total())
            <div class="border-t border-[#E4E9E5] px-4 py-3">{{ $requests->links() }}</div>
        @endif
    </section>
</x-layouts.staff>
