@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
        <p class="text-xs font-semibold text-nyakola-forest/65 hc-muted">
            Menampilkan
            <strong class="text-nyakola-forest hc-ink">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</strong>
            dari
            <strong class="text-nyakola-forest hc-ink">{{ $paginator->total() }}</strong>
            · Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
        </p>

        <div class="flex flex-wrap items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="inline-flex items-center justify-center min-h-11 px-4 rounded-full bg-nyakola-forest/5 text-nyakola-forest/40 text-xs font-bold cursor-not-allowed">
                    ← Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center justify-center min-h-11 px-4 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest hover:bg-nyakola-mint text-xs font-bold transition hc-panel hc-ink">
                    ← Sebelumnya
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span aria-disabled="true" class="inline-flex items-center justify-center min-w-11 min-h-11 px-2 text-xs font-bold text-nyakola-forest/45">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex items-center justify-center min-w-11 min-h-11 px-3.5 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-extrabold shadow-sm">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" class="inline-flex items-center justify-center min-w-11 min-h-11 px-3.5 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest hover:bg-nyakola-mint text-xs font-bold transition hc-panel hc-ink" aria-label="Ke halaman {{ $page }}">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center justify-center min-h-11 px-4 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest hover:bg-nyakola-mint text-xs font-bold transition hc-panel hc-ink">
                    Berikutnya →
                </a>
            @else
                <span aria-disabled="true" class="inline-flex items-center justify-center min-h-11 px-4 rounded-full bg-nyakola-forest/5 text-nyakola-forest/40 text-xs font-bold cursor-not-allowed">
                    Berikutnya →
                </span>
            @endif
        </div>
    </nav>
@endif
