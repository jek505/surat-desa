<x-layouts.staff title="Jenis surat & template">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">Jenis surat aktif dengan template akan tampil di form pengajuan warga.</p>
        <div class="flex gap-2">
            <a href="{{ route('staff.letter-types.codes') }}" class="btn-secondary">Daftar kode isian</a>
            <a href="{{ route('staff.letter-types.create') }}" class="btn-primary">+ Jenis surat baru</a>
        </div>
    </div>
    <div class="mt-4 card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Jenis surat</th><th>Kode klasifikasi</th><th>Template</th><th>Kolom tambahan</th><th>Berkas pendukung</th><th>Penandatangan</th><th>Status</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($types as $t)
                    <tr>
                        <td><a href="{{ route('staff.letter-types.edit', $t) }}" class="link">{{ $t->name }}</a></td>
                        <td class="font-mono text-xs">{{ $t->classification_code }}</td>
                        <td>{{ $t->currentVersion ? 'Versi '.$t->currentVersion->version : '—' }}</td>
                        <td>{{ $t->fields_count }}</td>
                        <td>{{ $t->needs_attachments ? $t->requirements_count.' berkas' : 'Tidak perlu' }}</td>
                        <td class="text-xs">{{ $t->signatory?->title ?? '—' }}</td>
                        <td>
                            @if (! $t->current_version_id)
                                <span class="text-xs font-medium text-amber-700">Belum ada template</span>
                            @elseif ($t->is_active)
                                <span class="text-xs font-medium text-green-700">Aktif</span>
                            @else
                                <span class="text-xs font-medium text-slate-500">Nonaktif</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.staff>
