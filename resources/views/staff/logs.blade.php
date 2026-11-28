<x-layouts.staff title="Log aktivitas">
    <form class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input max-w-sm" placeholder="Cari aktivitas"><button class="btn-secondary">Cari</button></form>
    <div class="mt-4 card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>IP</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap text-xs">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td>{{ $log->description }} @if ($log->properties)<span class="text-xs text-slate-500">{{ json_encode($log->properties, JSON_UNESCAPED_UNICODE) }}</span>@endif</td>
                        <td class="text-xs text-slate-500">{{ $log->ip }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-layouts.staff>
