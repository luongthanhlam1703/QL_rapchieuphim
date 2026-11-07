@if ($paginator->total() > 0)
    <div class="ledger-footer">
        <div aria-hidden="true"></div>
        @if ($paginator->hasPages())
            <nav class="ledger-pagination" aria-label="Phân trang">
                @if ($paginator->onFirstPage())<span aria-disabled="true">Trước</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev">Trước</a>@endif
                @foreach ($elements as $element)
                    @if (is_string($element))<span class="pagination-gap">{{ $element }}</span>@endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page === $paginator->currentPage())<span class="active" aria-current="page">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
                        @endforeach
                    @endif
                @endforeach
                @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">Sau</a>@else<span aria-disabled="true">Sau</span>@endif
            </nav>
        @else
            <div></div>
        @endif
        <p class="ledger-range">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} / {{ $paginator->total() }} {{ $itemLabel }}</p>
    </div>
@endif
