@if($paginator->hasPages())
    <nav role="navigation" class="shop-pagination" aria-label="{{ __('Catalog pages') }}">
        @if($paginator->firstItem())
            <p class="shop-pagination-summary">
                {{ __('Showing :first–:last of :total products', [
                    'first' => $paginator->firstItem(),
                    'last' => $paginator->lastItem(),
                    'total' => $paginator->total(),
                ]) }}
            </p>
        @endif
        <div class="shop-pagination-links">
            @if($paginator->onFirstPage())
                <span class="shop-page shop-page-prev" role="link" aria-disabled="true" aria-label="{{ __('Previous page') }}">
                    <x-icon name="chevron-down" />
                </span>
            @else
                <a class="shop-page shop-page-prev" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('Previous page') }}">
                    <x-icon name="chevron-down" />
                </a>
            @endif

            <span class="shop-page shop-page-compact" aria-current="page">
                {{ __('Page :page of :total', ['page' => $paginator->currentPage(), 'total' => $paginator->lastPage()]) }}
            </span>
            @foreach($elements as $element)
                @if(is_string($element))
                    <span class="shop-page shop-page-number shop-page-gap">{{ $element }}</span>
                @else
                    @foreach($element as $page => $url)
                        @if($page === $paginator->currentPage())
                            <span class="shop-page shop-page-number" aria-current="page" aria-label="{{ __('Page :page of :total', ['page' => $page, 'total' => $paginator->lastPage()]) }}">{{ $page }}</span>
                        @else
                            <a class="shop-page shop-page-number" href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if($paginator->hasMorePages())
                <a class="shop-page shop-page-next" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('Next page') }}">
                    <x-icon name="chevron-down" />
                </a>
            @else
                <span class="shop-page shop-page-next" role="link" aria-disabled="true" aria-label="{{ __('Next page') }}">
                    <x-icon name="chevron-down" />
                </span>
            @endif
        </div>
    </nav>
@endif
