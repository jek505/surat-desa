@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Halaman" class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <p class="text-muted">
            Menampilkan <span class="kode text-ink">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            dari <span class="kode text-ink">{{ $paginator->total() }}</span>
        </p>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="flex size-10 items-center justify-center rounded-lg text-line-strong" aria-disabled="true" aria-label="Sebelumnya"><x-icon name="back" class="size-4" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex size-10 items-center justify-center rounded-lg text-ink hover:bg-white hover:ring-1 hover:ring-line" aria-label="Sebelumnya"><x-icon name="back" class="size-4" /></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="hidden px-1 text-muted sm:inline">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="kode flex size-10 items-center justify-center rounded-lg bg-ink text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="kode hidden size-10 items-center justify-center rounded-lg text-ink hover:bg-white hover:ring-1 hover:ring-line sm:flex" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex h-10 items-center gap-1 rounded-lg px-3 font-semibold text-brand-700 hover:bg-white hover:ring-1 hover:ring-line" aria-label="Berikutnya">Berikutnya <x-icon name="chevron" class="size-4" /></a>
            @else
                <span class="flex size-10 items-center justify-center rounded-lg text-line-strong" aria-disabled="true" aria-label="Berikutnya"><x-icon name="chevron" class="size-4" /></span>
            @endif
        </div>
    </nav>
@endif
