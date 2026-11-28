<x-layouts.staff title="Antrean tanda tangan & pengambilan">
    <section class="card" x-data="{ all: false }">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold">Menunggu tanda tangan ({{ $requests->count() }})</h2>
            <p class="text-sm text-slate-500">Centang surat yang sudah ditandatangani dan distempel, lalu tandai sekaligus.</p>
        </div>
        <form method="POST" action="{{ route('staff.signatures.sign') }}">
            @csrf
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead><tr><th class="w-10"><input type="checkbox" x-model="all" @change="$root.querySelectorAll('.pick').forEach(c => c.checked = all)" class="rounded"></th><th>Nomor surat</th><th>Jenis</th><th>Nama</th><th>Status</th><th></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($requests as $r)
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="{{ $r->id }}" class="pick rounded"></td>
                                <td class="font-mono text-xs">{{ $r->letter?->number }}</td>
                                <td>{{ $r->letterType->name }}</td>
                                <td class="font-medium">{{ $r->subject_name }}</td>
                                <td><x-status-badge :status="$r->status" /></td>
                                <td><a href="{{ route('staff.requests.show', $r) }}" class="link text-xs">Detail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-empty>Tidak ada surat yang menunggu tanda tangan.</x-empty></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($requests->isNotEmpty())
                <div class="border-t border-slate-200 px-5 py-3 text-right">
                    <button class="btn-primary">Tandai terpilih sudah ditandatangani</button>
                </div>
            @endif
        </form>
    </section>

    <section class="mt-6 card">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold">Siap diambil ({{ $ready->count() }})</h2>
            <p class="text-sm text-slate-500">Tekan <strong>Kabari</strong> untuk mengirim pesan WhatsApp bahwa surat siap diambil. Saat warga datang, cocokkan kode pengajuan lalu catat penyerahan.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Kode</th><th>Nomor surat</th><th>Jenis</th><th>Nama</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($ready as $r)
                        <tr>
                            <td class="font-mono text-xs font-semibold">{{ $r->code }}</td>
                            <td class="font-mono text-xs">{{ $r->letter?->number }}</td>
                            <td>{{ $r->letterType->name }}</td>
                            <td class="font-medium">{{ $r->subject_name }}</td>
                            <td class="whitespace-nowrap text-right">
                                @if ($r->user)
                                    <a href="{{ $r->whatsappUrl() }}" target="_blank" rel="noopener" class="btn btn-sm bg-[#25D366] text-white hover:bg-[#1ebe5a]"><x-icon-wa /> Kabari</a>
                                @endif
                                <a href="{{ route('staff.requests.show', $r) }}" class="btn-secondary btn-sm">Serahkan</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty>Belum ada surat yang siap diambil.</x-empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.staff>
