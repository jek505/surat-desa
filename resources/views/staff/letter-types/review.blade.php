@php $r = $draft['report']; @endphp
<x-layouts.staff :title="'Periksa template: '.$type->name">
    <div class="grid gap-6 xl:grid-cols-[1fr_460px]">
        <section class="card p-5">
            <h2 class="font-semibold">Hasil pemeriksaan "{{ $draft['name'] }}"</h2>
            <p class="mt-1 text-sm text-muted">Sistem menemukan {{ count($r['placeholders']) }} kode isian.</p>

            @if ($r['typo'])
                <div class="mt-4 rounded-lg border border-bahaya/30 bg-bahaya-50 p-4">
                    <p class="font-semibold text-bahaya-800">🔴 Kemungkinan salah ketik</p>
                    <ul class="mt-2 space-y-1 text-sm text-bahaya-800">
                        @foreach ($r['typo'] as $wrong => $suggest)
                            <li><code>{{ \App\Services\PlaceholderCatalog::tag($wrong) }}</code> → mungkin maksud Anda <code class="font-bold">{{ \App\Services\PlaceholderCatalog::tag($suggest) }}</code></li>
                        @endforeach
                    </ul>
                    <p class="mt-2 text-sm text-bahaya-800">Perbaiki di file Word lalu unggah ulang. Template belum bisa diterbitkan.</p>
                </div>
            @endif

            @if ($r['custom'])
                <div class="mt-4 rounded-lg border border-kuning/50 bg-kuning-50 p-4">
                    <p class="font-semibold text-kuning-900">🟡 Kode baru, akan menjadi kolom isian di form</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($r['custom'] as $key)<code class="rounded bg-white px-2 py-1 text-sm">{{ \App\Services\PlaceholderCatalog::tag($key) }}</code>@endforeach
                    </div>
                    <p class="mt-2 text-sm text-kuning-900">Label kolom bisa diubah setelah diterbitkan.</p>
                </div>
            @endif

            @if ($r['known'])
                <div class="mt-4 rounded-lg border border-brand-200 bg-brand-50 p-4">
                    <p class="font-semibold text-brand-800">🟢 Kode dikenali</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($r['known'] as $key)<code class="rounded bg-white px-2 py-1 text-xs">{{ \App\Services\PlaceholderCatalog::tag($key) }}</code>@endforeach
                    </div>
                </div>
            @endif

            @if (! $r['placeholders'])
                <p class="mt-4 rounded-lg bg-kuning-50 p-3 text-sm text-kuning-900">Tidak ada kode isian sama sekali. Surat akan tercetak tanpa data pemohon.</p>
            @endif

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <form method="POST" action="{{ route('staff.letter-types.cancel-review', $type) }}">@csrf<button class="btn-secondary">Batal</button></form>
                @unless ($r['typo'])
                    <form method="POST" action="{{ route('staff.letter-types.publish', $type) }}">@csrf<button class="btn-primary">Terbitkan sebagai versi baru</button></form>
                @endunless
            </div>
        </section>
        <section class="card p-5">
            <h2 class="font-semibold">Pratinjau dengan data contoh</h2>
            <div class="mt-3"><x-letter-preview :src="route('staff.letter-types.review-preview', $type)" :staff="true" /></div>
        </section>
    </div>
</x-layouts.staff>
