@if ($paginator->hasPages())
    <nav class="pager" role="navigation" aria-label="Navigasi halaman">
        @if ($paginator->onFirstPage())
            <span class="pg disabled">‹ Sebelumnya</span>
        @else
            <a class="pg" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Sebelumnya</a>
        @endif

        <span class="pg-info">
            Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
            &middot; {{ number_format($paginator->total(), 0, ',', '.') }} data
        </span>

        @if ($paginator->hasMorePages())
            <a class="pg" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya ›</a>
        @else
            <span class="pg disabled">Berikutnya ›</span>
        @endif
    </nav>
@endif
