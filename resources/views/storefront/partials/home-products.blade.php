<div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap: 10px;">
    <div class="d-flex align-items-center" style="gap: 10px;">
        <span class="shv-heading-accent"></span>
        <h2 class="h4 font-weight-bold mb-0">Products</h2>
    </div>
    <a href="{{ route('explore.categories') }}" class="shv-btn-outline shv-view-all-pill">
        <i class="fas fa-th-large"></i> View All
    </a>
</div>

@if($categories->isNotEmpty())
    <div class="shv-cat-filter-wrap mb-3">
        <div class="shv-cat-filter-strip" id="shvHomeCatFilter">
            <a href="{{ route('home') }}#home-products"
                class="shv-cat-filter-pill {{ $selectedCategorySlug === '' ? 'active' : '' }}"
                data-filter-cat="all">
                <i class="fas fa-th-large"></i>
                <span>All Products</span>
            </a>
            @foreach($categories as $cat)
                @php
                    $catLower = strtolower($cat->name);
                    $catIcon = match (true) {
                        str_contains($catLower, 'earbud') || str_contains($catLower, 'tws') => 'fa-headphones-alt',
                        str_contains($catLower, 'neckband') || str_contains($catLower, 'earphone') => 'fa-headphones',
                        str_contains($catLower, 'cable') => 'fa-plug',
                        str_contains($catLower, 'charger') => 'fa-bolt',
                        str_contains($catLower, 'power') => 'fa-battery-three-quarters',
                        str_contains($catLower, 'battery') => 'fa-car-battery',
                        str_contains($catLower, 'car') => 'fa-car',
                        str_contains($catLower, 'stand') => 'fa-mobile-alt',
                        default => 'fa-microchip',
                    };
                @endphp
                <a href="{{ route('home', ['category' => $cat->slug]) }}#home-products"
                    class="shv-cat-filter-pill {{ $selectedCategorySlug === $cat->slug ? 'active' : '' }}"
                    data-filter-cat="{{ $cat->slug }}"
                    data-cat-url="{{ route('categories.show', $cat->slug) }}">
                    <i class="fas {{ $catIcon }}"></i>
                    <span>{{ $cat->name }}</span>
                </a>
            @endforeach
        </div>
    </div>
@endif

@if($products->isNotEmpty())
    <div class="shv-product-grid" id="shvHomeProductsGrid">
        @foreach($products as $product)
            @include('storefront.partials.product-card', ['product' => $product])
        @endforeach
    </div>

    @if($products->hasPages())
        <div class="mt-3 mb-0 d-flex justify-content-center w-100">
            {{ $products->fragment('home-products')->links('vendor.pagination.shivams') }}
        </div>
    @endif
@else
    <div id="shvHomeFilterEmpty" class="text-center py-4 bg-light rounded mt-3">
        <p class="small text-muted mb-2">
            @if($selectedCategory)
                No active products found in {{ $selectedCategory->name }}.
            @else
                No active products found in this category.
            @endif
        </p>
        <div class="d-flex justify-content-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('home') }}#home-products" class="shv-btn-outline py-2 px-4 shv-home-reset-filter"
                style="font-size: 13px;">
                Show All Products
            </a>
            @if($selectedCategory)
                <a href="{{ route('categories.show', $selectedCategory->slug) }}" class="shv-btn-red py-2 px-4"
                    style="font-size: 13px;">
                    Browse Category Products
                </a>
            @endif
        </div>
    </div>
@endif
