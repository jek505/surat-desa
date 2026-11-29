{{-- Mockup "Pengajuan · daftar": nomor halaman 36 px, halaman aktif hijau --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Halaman" class="flex flex-wrap items-center justify-between gap-3 text-sm text-muted">
        <span>Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</span>
        <div class="flex flex-wrap items-center gap-1.5">
            @unless ($paginator->onFirstPage())
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex min-h-9 items-center rounded-lg border-[1.5px] border-line px-3 font-semibold text-brand-700 no-underline hover:border-brand-700">Sebelumnya</a>
            @endunless
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-1">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="flex min-h-9 min-w-9 items-center justify-center rounded-lg bg-brand-700 font-bold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="Halaman {{ $page }}" class="hidden min-h-9 min-w-9 items-center justify-center rounded-lg border-[1.5px] border-line text-brand-700 no-underline hover:border-brand-700 sm:flex">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex min-h-9 items-center rounded-lg border-[1.5px] border-line px-3 font-semibold text-brand-700 no-underline hover:border-brand-700">Berikutnya</a>
            @endif
        </div>
    </nav>
@endif
