@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center justify-between gap-3 pt-2">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" class="inline-flex items-center justify-center min-h-11 px-4 rounded-full bg-nyakola-forest/5 text-nyakola-forest/40 text-xs font-bold cursor-not-allowed">
                ← Sebelumnya
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center justify-center min-h-11 px-4 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest hover:bg-nyakola-mint text-xs font-bold transition hc-panel hc-ink">
                ← Sebelumnya
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center justify-center min-h-11 px-4 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest hover:bg-nyakola-mint text-xs font-bold transition hc-panel hc-ink">
                Berikutnya →
            </a>
        @else
            <span aria-disabled="true" class="inline-flex items-center justify-center min-h-11 px-4 rounded-full bg-nyakola-forest/5 text-nyakola-forest/40 text-xs font-bold cursor-not-allowed">
                Berikutnya →
            </span>
        @endif
    </nav>
@endif
