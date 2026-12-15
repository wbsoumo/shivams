@extends('layouts.storefront')

@php
    $autoCatSeo = ($siteSettings['seo_auto_product_meta'] ?? '1') === '1';
    $catSuffix = !empty($siteSettings['seo_title_suffix']) ? $siteSettings['seo_title_suffix'] : ($siteSettings['site_name'] ?? "Shivam's");
    $resolvedListTitle = $selectedPriceGroup
        ? ($selectedPriceGroup->name.' — Products — '.$catSuffix)
        : ($selectedCategory && $autoCatSeo && !empty($selectedCategory->meta_title)
            ? $selectedCategory->meta_title
            : (($selectedCategory ? $selectedCategory->name.' — ' : '').'Products — '.$catSuffix));
    $resolvedListCanonical = $selectedPriceGroup
        ? route('collections.show', $selectedPriceGroup->slug)
        : ($selectedCategory ? route('categories.show', $selectedCategory->slug) : route('products.index'));
@endphp

@section('title', $resolvedListTitle)
@section('canonical_url', $resolvedListCanonical)
@if($selectedCategory && $autoCatSeo)
    @section('og_title', $resolvedListTitle)
@endif
@if($selectedCategory && $autoCatSeo && (!empty($selectedCategory->meta_description) || !empty($selectedCategory->description)))
    @php $catMetaDesc = $selectedCategory->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $selectedCategory->description), 160); @endphp
    @section('meta_description', $catMetaDesc)
    @section('og_description', $catMetaDesc)
@endif
@if($selectedCategory && $autoCatSeo && !empty($selectedCategory->image))
    @section('og_image', $selectedCategory->image_url)
@endif

@push('schema_json')
@if($selectedCategory)
@php
    $catBreadcrumb = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Products', 'item' => route('products.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $selectedCategory->name, 'item' => route('categories.show', $selectedCategory->slug)],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($catBreadcrumb, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endif
@endpush

@section('content')
@php
    $isCollection = !empty($selectedPriceGroup);
    $isAllAccessoriesView = !empty($isAllAccessories);
    $collectionBanners = $collectionBanners ?? collect();
    $categoryGroups = $categoryGroups ?? collect();
    $selectedCatSlug = $selectedCatSlug ?? 'all';
@endphp

@if($isAllAccessoriesView)
    <!-- SHIVAMS ALL ACCESSORIES: Top Header + Category Dropdown + Category-Wise Horizontal Scroll Rows -->
    <div class="shv-all-acc-top">
        <div class="shv-all-acc-waves" aria-hidden="true"></div>
        <div class="shv-container text-center position-relative" style="z-index: 2;">
            <h1 class="shv-all-acc-heading mb-1">
                <span>All Mobile</span>
                <span class="shv-all-acc-accent">
                    <i class="fas fa-crown shv-all-acc-crown" aria-hidden="true"></i>
                    Accessories
                    <svg class="shv-all-acc-swoosh" viewBox="0 0 180 12" fill="none" aria-hidden="true">
                        <path d="M4 9 C 56 2, 124 2, 176 7" stroke="#D91E2A" stroke-width="4" stroke-linecap="round" />
                    </svg>
                </span>
            </h1>

            @php
                $initialVisibleCount = $selectedCatSlug !== 'all'
                    ? (int) optional($categoryGroups->first(fn ($g) => $g['category']->slug === $selectedCatSlug))['products']?->count()
                    : ($totalAccessoriesCount ?? 0);
            @endphp

            <div class="small text-muted mb-3">
                Showing <span id="shvAllAccVisibleCount">{{ $initialVisibleCount }}</span> active product(s)
            </div>

            <!-- Category Selector Dropdown (No Price/Name Sorts) -->
            <div class="shv-pill-select-wrap">
                <i class="fas fa-sliders-h text-danger"></i>
                <select id="shvAllAccCategorySelect" class="shv-pill-select" data-dd-title="Filter Category" aria-label="Filter by Category">
                    <option value="all" {{ $selectedCatSlug === 'all' ? 'selected' : '' }}>Sort: All Categories</option>
                    @foreach($categoryGroups as $grp)
                        <option value="{{ $grp['category']->slug }}" {{ $selectedCatSlug === $grp['category']->slug ? 'selected' : '' }}>
                            {{ $grp['category']->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="shv-container pb-5">
        @if($categoryGroups->isEmpty())
            <div class="text-center py-5 bg-light rounded" style="border-radius: 16px;">
                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                <h5>No active products found</h5>
                <a href="{{ route('home') }}" class="shv-btn-red mt-2">Back to Home</a>
            </div>
        @else
            <div class="shv-all-acc-stack">
                @foreach($categoryGroups as $grp)
                    @php
                        $cat = $grp['category'];
                        $catProducts = $grp['products'];
                        $catLower = strtolower($cat->name);
                        $catIcon = match (true) {
                            str_contains($catLower, 'earbud') || str_contains($catLower, 'tws') => 'fa-headphones-alt',
                            str_contains($catLower, 'neckband') || str_contains($catLower, 'earphone') => 'fa-headphones',
                            str_contains($catLower, 'cable') => 'fa-plug',
                            str_contains($catLower, 'charger') => 'fa-bolt',
                            str_contains($catLower, 'power') => 'fa-battery-three-quarters',
                            str_contains($catLower, 'battery') => 'fa-car-battery',
                            str_contains($catLower, 'car') => 'fa-car',
                            str_contains($catLower, 'memory') || str_contains($catLower, 'card') => 'fa-sd-card',
                            str_contains($catLower, 'stand') => 'fa-mobile-alt',
                            default => 'fa-microchip',
                        };
                        $isHidden = $selectedCatSlug !== 'all' && $selectedCatSlug !== $cat->slug;
                    @endphp
                    <section
                        class="shv-all-acc-band {{ $isHidden ? 'd-none' : '' }}"
                        data-cat-slug="{{ $cat->slug }}"
                        data-cat-count="{{ $catProducts->count() }}"
                    >
                        <div class="shv-cat-ribbon-row">
                            <div class="shv-cat-ribbon-wrap">
                                <span class="shv-cat-ribbon-icon">
                                    <i class="fas {{ $catIcon }}"></i>
                                </span>
                                <div class="shv-cat-ribbon-bar">
                                    <span>{{ $cat->name }}</span>
                                </div>
                                <span class="shv-cat-ribbon-slashes" aria-hidden="true"></span>
                            </div>

                            <a href="{{ route('categories.show', $cat->slug) }}" class="shv-cat-all-btn">
                                <span>All</span>
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>

                        <div class="shv-all-acc-track">
                            @foreach($catProducts as $product)
                                <div class="shv-all-acc-slide">
                                    @include('storefront.partials.product-card', ['product' => $product])
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>

@elseif($isCollection)
    <!-- Running Schemes / Battery / Other Collections: Admin Scrollable Banner + Ribbon Bar + Normal Sort & Grid -->
    <div class="shv-container my-3 my-md-4 pb-4">
        @if($collectionBanners->isNotEmpty())
            <div class="shv-col-slider-wrap mb-3" data-shv-slider>
                <div class="shv-col-slider-card">
                    <div class="shv-hero-track" data-shv-slider-track>
                        @foreach($collectionBanners as $idx => $banner)
                            <div class="shv-hero-slide {{ $idx === 0 ? 'active' : '' }}" data-shv-slider-slide>
                                @if(!empty($banner->cta_link))
                                    <a href="{{ $banner->cta_link }}" class="d-block w-100">
                                        <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" class="shv-col-slide-img">
                                    </a>
                                @else
                                    <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" class="shv-col-slide-img">
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                @if($collectionBanners->count() > 1)
                    <div class="shv-carousel-dots" data-shv-slider-dots>
                        @foreach($collectionBanners as $idx => $banner)
                            <button type="button" class="shv-carousel-dot {{ $idx === 0 ? 'active' : '' }}" aria-label="Slide {{ $idx + 1 }}">
                                <span class="shv-carousel-dot-fill"></span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        @php
            $colSlugLower = strtolower($selectedPriceGroup->slug);
            $colIcon = match (true) {
                str_contains($colSlugLower, 'scheme') => 'fa-gift',
                str_contains($colSlugLower, 'battery') => 'fa-car-battery',
                default => 'fa-tags',
            };
            $nameParts = preg_split('/\s+/', trim($selectedPriceGroup->name));
            $lastWord = count($nameParts) > 1 ? array_pop($nameParts) : '';
            $firstWords = implode(' ', $nameParts);
        @endphp

        <!-- Centered Crimson Collection Ribbon -->
        <div class="shv-col-ribbon-wrap">
            <span class="shv-col-ribbon-icon">
                <i class="fas {{ $colIcon }}"></i>
            </span>
            <h1 class="shv-col-ribbon-pill mb-0">
                <span>{{ $firstWords }}</span>
                @if($lastWord !== '')
                    <span class="gold">{{ $lastWord }}</span>
                @endif
            </h1>
            <span class="shv-col-ribbon-rays" aria-hidden="true"></span>
        </div>

        <div class="text-center small text-muted mb-2">Showing {{ $products->total() }} active product(s)</div>

        <!-- Centered Normal Sort Dropdown -->
        <div class="text-center mb-3">
            <form method="GET" action="{{ url()->current() }}" class="d-inline-block">
                @if(request('q'))
                    <input type="hidden" name="q" value="{{ request('q') }}">
                @endif
                <div class="shv-pill-select-wrap">
                    <i class="fas fa-sliders-h text-danger"></i>
                    <select name="sort" class="shv-pill-select" data-dd-title="Sort Products" aria-label="Sort products" onchange="this.form.submit()">
                        <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Sort: Featured &amp; Latest</option>
                        <option value="name_asc" {{ $sort === 'name_asc' ? 'selected' : '' }}>Sort: Name A–Z</option>
                        @if($canViewPrices)
                            <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                            <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                        @endif
                    </select>
                </div>
            </form>
        </div>

        @if(!$canViewPrices)
            <div class="alert d-flex flex-wrap align-items-center justify-content-between mb-3" style="background: var(--shv-purple-soft); border: 1px solid #DDD6FE; color: var(--shv-purple); border-radius: 12px; gap: 10px;">
                <div class="small">
                    <i class="fas fa-lock mr-1"></i>
                    <strong>Prices Hidden:</strong>
                    @auth
                        Prices will display once your account is approved by Admin. You can still build and submit your order.
                    @else
                        Login with an approved account to view rates, or create an account to request price access.
                    @endauth
                </div>
                @auth
                    <a href="{{ route('account.section', 'price-access') }}" class="shv-btn-purple py-1 px-3" style="font-size: 12px;">Request Price Access</a>
                @else
                    <a href="{{ route('login') }}" class="shv-btn-purple py-1 px-3" style="font-size: 12px;">Login</a>
                @endauth
            </div>
        @endif

        @if($products->isEmpty())
            <div class="text-center py-5 bg-light rounded">
                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                <h5>No matching products found</h5>
                <p class="text-muted small">Try clearing your search or exploring all categories.</p>
                <a href="{{ route('products.index') }}" class="shv-btn-red">View All Products</a>
            </div>
        @else
            <div class="shv-product-grid">
                @foreach($products as $product)
                    @include('storefront.partials.product-card', ['product' => $product])
                @endforeach
            </div>

            @if($products->hasPages())
                <div class="mt-4 d-flex justify-content-center">
                    {{ $products->links('vendor.pagination.shivams') }}
                </div>
            @endif
        @endif
    </div>

@else
    <!-- Standard /products & /category/{slug} Page -->
    <div class="shv-container my-3 my-md-4 pb-4">
        <div class="row">
            @if(!$selectedCategory)
                <div class="col-lg-3 mb-4">
                    <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                        <div class="card-body py-3">
                            <button
                                type="button"
                                class="shv-cat-collapse-toggle"
                                data-toggle="collapse"
                                data-target="#shvCatalogCategoriesCollapse"
                                aria-expanded="false"
                                aria-controls="shvCatalogCategoriesCollapse"
                            >
                                <span class="d-flex align-items-center" style="gap: 8px;">
                                    <i class="fas fa-th-large text-danger"></i>
                                    <span>Categories</span>
                                    <span class="badge badge-light border text-muted font-weight-semibold" style="font-size: 11px;">{{ $categories->count() }}</span>
                                </span>
                                <span class="shv-cat-toggle-icon" aria-hidden="true">
                                    <i class="fas fa-chevron-down"></i>
                                </span>
                            </button>

                            <div id="shvCatalogCategoriesCollapse" class="collapse mt-2">
                                <div class="list-group list-group-flush">
                                    <a href="{{ route('products.index') }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center {{ !request()->boolean('new_launches') ? 'font-weight-bold text-danger' : '' }}">
                                        <span>All Products</span>
                                        <i class="fas fa-chevron-right small"></i>
                                    </a>
                                    <a href="{{ route('products.index', ['new_launches' => 1]) }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center {{ request()->boolean('new_launches') ? 'font-weight-bold text-danger' : '' }}">
                                        <span><i class="fas fa-sparkles text-warning mr-1"></i> New Launches</span>
                                        <i class="fas fa-chevron-right small"></i>
                                    </a>
                                    @foreach($categories as $cat)
                                        <a href="{{ route('categories.show', $cat->slug) }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center">
                                            <span>{{ $cat->name }}</span>
                                            <span class="badge badge-light border">{{ $cat->products_count }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="{{ $selectedCategory ? 'col-12' : 'col-lg-9' }}">
                @if($selectedCategory)
                    <!-- Compact Category Hero Header -->
                    <div class="shv-cat-page-hero mb-3">
                        <span class="shv-cat-page-wave" aria-hidden="true"></span>
                        <div class="shv-cat-page-main">
                            <div class="shv-cat-page-thumb">
                                <img src="{{ $selectedCategory->image_url }}" alt="{{ $selectedCategory->name }}">
                            </div>
                            <h1 class="shv-cat-page-title mb-0">
                                <span>{{ $selectedCategory->name }}</span>
                                <svg class="shv-cat-page-swoosh" viewBox="0 0 180 10" fill="none" aria-hidden="true">
                                    <path d="M4 7 C 56 2, 124 2, 176 6" stroke="#DC2626" stroke-width="3.6" stroke-linecap="round" />
                                </svg>
                            </h1>
                        </div>

                        <form method="GET" action="{{ url()->current() }}" class="shv-cat-page-sort">
                            @if(request('q'))
                                <input type="hidden" name="q" value="{{ request('q') }}">
                            @endif
                            <div class="shv-pill-select-wrap">
                                <i class="fas fa-sliders-h text-danger"></i>
                                <select name="sort" class="shv-pill-select" data-dd-title="Sort Products" aria-label="Sort products" onchange="this.form.submit()">
                                    <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Sort: Featured &amp; Latest</option>
                                    <option value="name_asc" {{ $sort === 'name_asc' ? 'selected' : '' }}>Sort: Name A–Z</option>
                                    @if($canViewPrices)
                                        <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                                        <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                                    @endif
                                </select>
                            </div>
                        </form>
                    </div>
                @else
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom" style="gap: 12px;">
                        <div>
                            <h1 class="h4 font-weight-bold mb-1">
                                @if(request()->boolean('new_launches'))
                                    New Launches
                                @else
                                    All Mobile Accessories
                                @endif
                            </h1>
                            <div class="small text-muted">Showing {{ $products->total() }} active product(s)</div>
                        </div>

                        <form method="GET" action="{{ url()->current() }}" class="d-flex align-items-center" style="gap: 8px;">
                            @if(request('q'))
                                <input type="hidden" name="q" value="{{ request('q') }}">
                            @endif
                            @if(request('new_launches'))
                                <input type="hidden" name="new_launches" value="1">
                            @endif
                            <div class="shv-pill-select-wrap">
                                <i class="fas fa-sliders-h text-danger"></i>
                                <select name="sort" class="shv-pill-select" data-dd-title="Sort Products" aria-label="Sort products" onchange="this.form.submit()">
                                    <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Sort: Featured &amp; Latest</option>
                                    <option value="name_asc" {{ $sort === 'name_asc' ? 'selected' : '' }}>Sort: Name A–Z</option>
                                    @if($canViewPrices)
                                        <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                                        <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                                    @endif
                                </select>
                            </div>
                        </form>
                    </div>
                @endif

                @if(!$canViewPrices)
                    <div class="alert d-flex flex-wrap align-items-center justify-content-between mb-3" style="background: var(--shv-purple-soft); border: 1px solid #DDD6FE; color: var(--shv-purple); border-radius: 12px; gap: 10px;">
                        <div class="small">
                            <i class="fas fa-lock mr-1"></i>
                            <strong>Prices Hidden:</strong>
                            @auth
                                Prices will display once your account is approved by Admin. You can still build and submit your order.
                            @else
                                Login with an approved account to view rates, or create an account to request price access.
                            @endauth
                        </div>
                        @auth
                            <a href="{{ route('account.section', 'price-access') }}" class="shv-btn-purple py-1 px-3" style="font-size: 12px;">Request Price Access</a>
                        @else
                            <a href="{{ route('login') }}" class="shv-btn-purple py-1 px-3" style="font-size: 12px;">Login</a>
                        @endauth
                    </div>
                @endif

                @if($products->isEmpty())
                    <div class="text-center py-5 bg-light rounded">
                        <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                        <h5>No matching products found</h5>
                        <p class="text-muted small">Try clearing your search or exploring all categories.</p>
                        <a href="{{ route('products.index') }}" class="shv-btn-red">View All Products</a>
                    </div>
                @else
                    <div class="{{ $selectedCategory ? 'shv-product-grid' : 'shv-catalog-grid' }}">
                        @foreach($products as $product)
                            @include('storefront.partials.product-card', ['product' => $product])
                        @endforeach
                    </div>

                    @if($products->hasPages())
                        <div class="mt-4 d-flex justify-content-center">
                            {{ $products->links('vendor.pagination.shivams') }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endif
@endsection
