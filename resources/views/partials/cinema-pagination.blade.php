@if ($paginator->hasPages())
    <nav class="cinema-pagination" aria-label="Phân trang">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true">← Trước</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">← Trước</a>
        @endif
        <span class="pagination-current" aria-current="page">Trang {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Sau →</a>
        @else
            <span aria-disabled="true">Sau →</span>
        @endif
    </nav>
@endif
