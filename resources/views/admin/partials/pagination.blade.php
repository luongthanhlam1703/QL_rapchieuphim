@if ($paginator->hasPages())
    <nav class="admin-pagination" aria-label="Phân trang">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" aria-label="Trang trước">‹</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Trang trước">‹</a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <span aria-disabled="true">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="Trang {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Trang sau">›</a>
        @else
            <span aria-disabled="true" aria-label="Trang sau">›</span>
        @endif
    </nav>
@endif
