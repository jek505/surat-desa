@php use App\Enums\AccountStatus; @endphp
<x-layouts.staff title="Akun warga">
    <div class="flex flex-wrap gap-1 text-sm">
        @foreach (array_merge(AccountStatus::cases(), ['all']) as $st)
            @php $value = $st === 'all' ? 'all' : $st->value; @endphp
            <a href="{{ route('staff.citizens.index', ['status' => $value, 'q' => $search]) }}"
                class="rounded-lg px-3 py-1.5 {{ $status === $value ? 'bg-brand-700 font-semibold text-white' : 'bg-white text-muted ring-1 ring-line hover:bg-page' }}">
                {{ $st === 'all' ? 'Semua' : $st->label() }}
            </a>
        @endforeach
    </div>
    <form class="mt-4 flex gap-2">
        <input type="hidden" name="status" value="{{ $status }}">
        <input name="q" value="{{ $search }}" class="input max-w-sm" placeholder="Cari nama, nomor WA, atau NIK lengkap">
        <button class="btn-secondary">Cari</button>
    </form>

    @if ($status === 'pending')
        <p class="mt-4 flex items-start gap-2 rounded-xl bg-kuning-50 px-4 py-3 text-sm text-kuning-900"><x-icon name="info" class="mt-0.5 size-4 shrink-0" /> Cocokkan nama, NIK, dan foto (bila ada) dengan buku induk penduduk desa. Bila ragu, hubungi warga lewat WhatsApp sebelum mengaktifkan.</p>
    @endif

    <div class="mt-4 card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Nama</th><th>NIK</th><th>WhatsApp</th><th>Daftar</th><th>Status</th><th class="text-right">Tindakan</th></tr></thead>
            <tbody class="divide-y divide-line">
                @forelse ($users as $u)
                    <tr x-data="{ reject: false }">
                        <td>
                            <div class="flex items-center gap-3">
                                <x-avatar :user="$u" size="size-10" />
                                <div><a href="{{ route('staff.citizens.show', $u) }}" class="link font-semibold">{{ $u->name }}</a><p class="text-xs text-muted">{{ $u->letter_requests_count }} pengajuan</p></div>
                            </div>
                        </td>
                        <td x-data="revealNik('{{ route('staff.citizens.nik', $u) }}')">
                            <span class="kode text-xs" x-text="nik ?? '{{ $u->maskedNik() }}'"></span>
                            <button type="button" x-show="! nik" @click="show()" class="ml-1 text-xs link">Lihat</button>
                        </td>
                        <td class="whitespace-nowrap">{{ \App\Support\Phone::display($u->phone) }}</td>
                        <td class="whitespace-nowrap text-xs text-muted">{{ $u->created_at->locale('id')->translatedFormat('j M Y H:i') }}</td>
                        <td><span class="tag bg-{{ $u->status->color() }}-50 text-{{ $u->status->color() }}-700">{{ $u->status->label() }}</span></td>
                        <td class="text-right">
                            <div class="flex flex-wrap justify-end gap-1.5">
                                <a href="{{ $u->whatsappUrl('Halo '.$u->name.', kami dari kantor '.\App\Models\Setting::get('village_name').' terkait pendaftaran akun layanan surat Anda.') }}" target="_blank" rel="noopener" class="btn-secondary btn-sm">WA</a>
                                @if ($u->status !== AccountStatus::Active)
                                    <form method="POST" action="{{ route('staff.citizens.activate', $u) }}">@csrf<button class="btn-primary btn-sm">Aktifkan</button></form>
                                @endif
                                @if ($u->status === AccountStatus::Pending)
                                    <button type="button" @click="reject = ! reject" class="btn-secondary btn-sm text-bahaya">Tolak</button>
                                @endif
                            </div>
                            <form x-show="reject" x-cloak method="POST" action="{{ route('staff.citizens.reject', $u) }}" class="mt-2 flex gap-2">
                                @csrf
                                <input name="reason" class="input py-1.5" placeholder="Alasan penolakan" required>
                                <button class="btn-danger btn-sm">Kirim</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty>Tidak ada akun.</x-empty></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.staff>
