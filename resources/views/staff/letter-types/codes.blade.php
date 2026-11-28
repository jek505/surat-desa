<x-layouts.staff title="Daftar kode isian">
    <p class="text-sm text-slate-600">Klik kode untuk menyalin, lalu tempel di template Word. Kode buatan sendiri (huruf kecil, angka, garis bawah) otomatis menjadi kolom isian baru.</p>
    <div class="mt-4 card overflow-x-auto" x-data="{ copied: null }">
        <table class="table-base">
            <thead><tr><th>Kode</th><th>Isi</th><th>Kelompok</th><th>Contoh</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($catalog as $key => $item)
                    <tr>
                        <td><button type="button" @click="navigator.clipboard.writeText('{{ \App\Services\PlaceholderCatalog::tag($key) }}'); copied = '{{ $key }}'" class="rounded bg-slate-100 px-2 py-1 font-mono text-xs hover:bg-brand-100">{{ \App\Services\PlaceholderCatalog::tag($key) }}</button>
                            <span x-show="copied === '{{ $key }}'" x-cloak class="ml-1 text-xs text-green-700">disalin</span></td>
                        <td>{{ $item['label'] }}</td>
                        <td class="text-xs text-slate-500">{{ $item['group'] }}</td>
                        <td class="text-xs text-slate-500">{{ $item['sample'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.staff>
