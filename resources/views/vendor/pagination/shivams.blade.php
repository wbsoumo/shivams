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

            {{-- Compact Page Window: 1 2 3 ... 11 12 --}}
            @php
                $current = (int) $paginator->currentPage();
                $last = (int) $paginator->lastPage();
                if ($last <= 6) {
                    $pagesToShow = range(1, $last);
                } elseif ($current <= 2) {
                    $pagesToShow = [1, 2, 3, '...', $last - 1, $last];
                } elseif ($current === 3) {
                    $pagesToShow = [1, 2, 3, 4, '...', $last - 1, $last];
                } elseif ($current >= $last - 1) {
                    $pagesToShow = [1, 2, '...', $last - 2, $last - 1, $last];
                } elseif ($current === $last - 2) {
                    $pagesToShow = [1, 2, '...', $last - 3, $last - 2, $last - 1, $last];
                } else {
                    $pagesToShow = [1, '...', $current - 1, $current, $current + 1, '...', $last];
                }
            @endphp

            @foreach ($pagesToShow as $item)
                @if ($item === '...')
                    <li class="shv-page-item disabled" aria-disabled="true">
                        <span class="shv-page-link shv-page-dots">...</span>
                    </li>
                @elseif ($item === $current)
                    <li class="shv-page-item active" aria-current="page">
                        <span class="shv-page-link">{{ $item }}</span>
                    </li>
                @else
                    <li class="shv-page-item">
                        <a class="shv-page-link" href="{{ $paginator->url($item) }}">{{ $item }}</a>
                    </li>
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
