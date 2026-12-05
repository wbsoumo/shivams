@extends('layouts.storefront')

@section('title', ($selectedCategory ? $selectedCategory->name.' — ' : '').'Products — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<div class="shv-container my-4">
    <div class="row">
        @if(empty($selectedPriceGroup))
        <!-- Sidebar Categories (Collapsible, collapsed by default) -->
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
                            <a href="{{ route('products.index') }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center {{ !$selectedCategory && !request()->boolean('new_launches') ? 'font-weight-bold text-danger' : '' }}">
                                <span>All Products</span>
                                <i class="fas fa-chevron-right small"></i>
                            </a>
                            <a href="{{ route('products.index', ['new_launches' => 1]) }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center {{ request()->boolean('new_launches') ? 'font-weight-bold text-danger' : '' }}">
                                <span><i class="fas fa-sparkles text-warning mr-1"></i> New Launches</span>
                                <i class="fas fa-chevron-right small"></i>
                            </a>
                            @foreach($categories as $cat)
                                <a href="{{ route('categories.show', $cat->slug) }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center {{ $selectedCategory && $selectedCategory->id === $cat->id ? 'font-weight-bold text-danger' : '' }}">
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

        <!-- Product Grid -->
        <div class="{{ !empty($selectedPriceGroup) ? 'col-12' : 'col-lg-9' }}">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom" style="gap: 12px;">
                <div>
                    <h1 class="h4 font-weight-bold mb-1">
                        @if(!empty($selectedPriceGroup))
                            {{ $selectedPriceGroup->name }}
                        @elseif($selectedCategory)
                            {{ $selectedCategory->name }}
                        @elseif(request()->boolean('new_launches'))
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
                    <select name="sort" class="form-control form-control-sm" onchange="this.form.submit()">
                        <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Sort: Featured &amp; Latest</option>
                        <option value="name_asc" {{ $sort === 'name_asc' ? 'selected' : '' }}>Sort: Name A–Z</option>
                        @if($canViewPrices)
                            <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                            <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                        @endif
                    </select>
                </form>
            </div>

            @if(!$canViewPrices)
                <div class="alert d-flex flex-wrap align-items-center justify-content-between mb-3" style="background: var(--shv-purple-soft); border: 1px solid #DDD6FE; color: var(--shv-purple); border-radius: 12px; gap: 10px;">
                    <div class="small">
                        <i class="fas fa-lock mr-1"></i>
                        <strong>Wholesale Prices Hidden:</strong>
                        @auth
                            Prices will display once your account is approved by Admin. You can still build and submit your order.
                        @else
                            Login with an approved account to view rates, or register as a retailer/wholesaler.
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
                <div class="{{ !empty($selectedPriceGroup) ? 'shv-product-grid' : 'shv-catalog-grid' }}">
                    @foreach($products as $product)
                        @include('storefront.partials.product-card', ['product' => $product])
                    @endforeach
                </div>

                <div class="mt-4 d-flex justify-content-center">
                    {{ $products->links('vendor.pagination.shivams') }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
