@if ($paginator->hasPages())
    <nav class="pagination-bar" aria-label="{{ __('ui.pagination.aria_label') }}">
        <div class="pagination-summary">
            {{ __('ui.pagination.showing', [
                'from' => $paginator->firstItem() ?? 0,
                'to' => $paginator->lastItem() ?? 0,
                'total' => $paginator->total(),
            ]) }}
        </div>

        <div class="pagination-links">
            @if ($paginator->onFirstPage())
                <span class="page-link is-disabled" aria-disabled="true">{{ __('ui.pagination.prev') }}</span>
            @else
                <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('ui.pagination.prev') }}</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="page-link is-disabled">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="page-link is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('ui.pagination.next') }}</a>
            @else
                <span class="page-link is-disabled" aria-disabled="true">{{ __('ui.pagination.next') }}</span>
            @endif
        </div>
    </nav>
@endif
