@if ($paginator->hasPages())
    <nav class="shv-pagination-nav" aria-label="Page navigation">
        <ul class="shv-pagination">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <li class="shv-page-item disabled" aria-disabled="true" aria-label="@lang('pagination.previous')">
                    <span class="shv-page-link shv-page-arrow" aria-hidden="true">
                        <i class="fas fa-chevron-left"></i>
                    </span>
                </li>
            @else
                <li class="shv-page-item">
                    <a class="shv-page-link shv-page-arrow" href="{{ $paginator->previousPageUrl() }}" rel="prev"
                        aria-label="@lang('pagination.previous')">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <li class="shv-page-item disabled" aria-disabled="true">
                        <span class="shv-page-link shv-page-dots">{{ $element }}</span>
                    </li>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="shv-page-item active" aria-current="page">
                                <span class="shv-page-link">{{ $page }}</span>
                            </li>
                        @else
                            <li class="shv-page-item">
                                <a class="shv-page-link" href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <li class="shv-page-item">
                    <a class="shv-page-link shv-page-arrow" href="{{ $paginator->nextPageUrl() }}" rel="next"
                        aria-label="@lang('pagination.next')">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
            @else
                <li class="shv-page-item disabled" aria-disabled="true" aria-label="@lang('pagination.next')">
                    <span class="shv-page-link shv-page-arrow" aria-hidden="true">
                        <i class="fas fa-chevron-right"></i>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
