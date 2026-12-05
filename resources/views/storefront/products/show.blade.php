@extends('layouts.storefront')

@section('title', $product->name.' — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<div class="shv-container my-3 my-md-4 shv-pd-wrap">
    <nav aria-label="breadcrumb" class="mb-2 mb-md-3 shv-pd-breadcrumb">
        <ol class="breadcrumb bg-transparent px-0 py-1 mb-0 small">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Products</a></li>
            @if($product->category)
                <li class="breadcrumb-item"><a href="{{ route('categories.show', $product->category->slug) }}">{{ $product->category->name }}</a></li>
            @endif
            <li class="breadcrumb-item active">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="card border-0 shadow-sm mb-4 mb-md-5 shv-pd-main-card">
        <div class="card-body p-0 p-md-5 shv-pd-main-body">
            <div class="row align-items-start">
                <div class="col-md-5 mb-3 mb-md-0">
                    @php
                        $galleryUrls = $product->gallery_urls;
                        $highlightBadge = $product->highlight_badge;
                        $featureHighlights = $product->feature_highlights;
                    @endphp
                    <div class="shv-product-detail-stage text-center">
                        @if($product->is_featured)
                            <span class="shv-pd-hot-badge"><i class="fas fa-fire"></i> HOT</span>
                        @elseif($product->is_new_launch)
                            <span class="shv-pd-hot-badge"><i class="fas fa-bolt"></i> NEW</span>
                        @endif

                        <span class="shv-pd-highlight-pill">
                            <i class="{{ $highlightBadge['icon'] }}"></i> {{ $highlightBadge['label'] }}
                        </span>

                        <img id="shvMainProductImg" src="{{ $galleryUrls[0] }}" alt="{{ $product->name }}" class="img-fluid rounded" style="max-height: 240px; max-width: 100%; width: auto; height: auto; object-fit: contain;">
                    </div>

                    @if(count($galleryUrls) > 1)
                        <div class="shv-pd-dots">
                            @foreach($galleryUrls as $gIdx => $gUrl)
                                <button type="button" class="shv-pd-dot shv-gallery-dot {{ $gIdx === 0 ? 'active' : '' }}" data-img="{{ $gUrl }}" aria-label="Image {{ $gIdx + 1 }}"></button>
                            @endforeach
                        </div>
                        <div class="d-none d-md-flex flex-wrap mt-2" style="gap: 8px;">
                            @foreach($galleryUrls as $gIdx => $gUrl)
                                <button
                                    type="button"
                                    class="btn p-1 bg-white shv-gallery-thumb {{ $gIdx === 0 ? 'border-danger' : 'border' }}"
                                    data-img="{{ $gUrl }}"
                                    data-idx="{{ $gIdx }}"
                                    style="width: 62px; height: 62px; border-width: 2px !important; border-radius: 10px; overflow: hidden;"
                                >
                                    <img src="{{ $gUrl }}" alt="" style="width: 100%; height: 100%; object-fit: contain;">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="col-md-7">
                    <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 8px;">
                        @if($product->category)
                            <span class="shv-pd-cat-pill">{{ $product->category->name }}</span>
                        @endif
                        <span class="shv-pd-model-pill">Model No: {{ $product->display_model_number }}</span>
                    </div>

                    <h1 class="shv-pd-title">{{ $product->name }}</h1>
                    @if($product->short_description)
                        <p class="shv-pd-short">{{ $product->short_description }}</p>
                    @endif

                    @php
                        $pricingService = app(\App\Services\PricingVisibilityService::class);
                        $priceData = $pricingService->getPriceDisplayData(auth()->user(), $product);
                        $showProductPrice = $priceData['visible'];
                        $showStockQty = $pricingService->canViewStockQuantity(auth()->user());
                    @endphp
                    <div class="shv-pd-price-card">
                        @if($showProductPrice)
                            @php
                                $primaryText = $pricingService->formatCompactPrice((float) $priceData['primary']);
                                $rpText = $priceData['secondary_rp'] !== null
                                    ? $pricingService->formatCompactPrice((float) $priceData['secondary_rp'])
                                    : null;
                            @endphp
                            <div class="d-flex align-items-baseline flex-wrap" style="gap: 8px;">
                                <span class="shv-pd-price-main mb-0">{{ $currencySymbol }}{{ $primaryText }}@if($rpText !== null)<span class="shv-price-rp-inline" style="font-size: 0.74em;">({{ $currencySymbol }}{{ $rpText }})</span>@endif</span>
                                @if($priceData['tier'] === 'rp')
                                    <span class="badge badge-light border">Retail Price (RP)</span>
                                @elseif($priceData['tier'] === 'wp')
                                    <span class="badge badge-light border">Wholesale Price (WP)</span>
                                @endif
                                <span class="small text-muted">/ {{ $product->unit }}</span>
                            </div>
                        @else
                            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
                                <div>
                                    <div class="font-weight-bold" style="color: var(--shv-purple);">
                                        <i class="fas fa-lock mr-1"></i> Price Visible to Approved Retailers &amp; Wholesalers
                                    </div>
                                    <div class="small text-muted">
                                        You can still add this product to your order or request price access from Admin.
                                    </div>
                                </div>
                                @auth
                                    <a href="{{ route('account.section', 'price-access') }}" class="shv-btn-purple py-2 px-3" style="font-size: 13px;">Request Price Access</a>
                                @else
                                    <a href="{{ route('login') }}" class="shv-btn-purple py-2 px-3" style="font-size: 13px;">Login to View Price</a>
                                @endauth
                            </div>
                        @endif
                    </div>

                    @if(!empty($featureHighlights))
                        <div class="shv-pd-features">
                            @foreach($featureHighlights as $point)
                                <div class="shv-pd-feature-item">
                                    <span class="shv-pd-feature-icon"><i class="{{ $point['icon'] }}"></i></span>
                                    <span class="shv-pd-feature-label">{{ $point['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @php
                        $moqRequired = $moqRequired ?? app(\App\Services\CartService::class)->isMoqRequired();
                        $pMoq = $moqRequired ? max(1, (int) $product->min_order_qty) : 1;
                    @endphp
                    <div class="shv-pd-meta-grid small">
                        <div class="shv-pd-meta-item">
                            <span class="shv-pd-meta-icon" style="background: #ECFDF5; color: #16A34A;"><i class="fas fa-box"></i></span>
                            <div>
                                <div class="text-muted">Availability:</div>
                                <div class="font-weight-bold {{ $product->stock > 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $product->stock > 0 ? ($showStockQty ? 'In Stock ('.$product->stock.' '.$product->unit.')' : 'In Stock') : 'Out of Stock' }}
                                </div>
                            </div>
                        </div>

                        <div class="shv-pd-meta-item">
                            <span class="shv-pd-meta-icon" style="background: #ECFDF5; color: #16A34A;"><i class="fas fa-shield-alt"></i></span>
                            <div>
                                <div class="text-muted">Warranty:</div>
                                <div class="font-weight-bold text-dark">{{ $product->warranty ?: 'Standard Brand Warranty' }}</div>
                            </div>
                        </div>

                        @if($moqRequired)
                            <div class="shv-pd-meta-item">
                                <span class="shv-pd-meta-icon" style="background: #F3E8FF; color: var(--shv-purple);"><i class="fas fa-layer-group"></i></span>
                                <div>
                                    <div class="text-muted">Min Order Qty:</div>
                                    <div class="font-weight-bold text-dark">{{ $product->min_order_qty }} {{ $product->unit }}</div>
                                </div>
                            </div>
                        @endif

                        <div class="shv-pd-meta-item">
                            <span class="shv-pd-meta-icon" style="background: #FDF1F2; color: var(--shv-red);"><i class="fas fa-truck"></i></span>
                            <div>
                                <div class="text-muted">Dispatch:</div>
                                <div class="font-weight-bold text-dark">Pan India</div>
                            </div>
                        </div>
                    </div>

                    @if(auth()->check() && auth()->user()->isOrderBlocked())
                        <div class="alert alert-danger small mb-4">
                            <i class="fas fa-ban mr-1"></i> {{ auth()->user()->blockMessage('placing new orders') }}
                        </div>
                    @else
                        <form action="{{ route('cart.add', [], false) }}" method="POST" class="mb-3">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <div class="mb-3">
                                <div class="shv-pd-qty-box">
                                    <button type="button" id="prodQtyDec" {{ $pMoq >= 1 ? 'disabled' : '' }}>−</button>
                                    <input type="number" id="prodQtyInput" name="quantity" min="{{ $pMoq }}" max="10000" value="{{ $pMoq }}" data-moq="{{ $pMoq }}">
                                    <button type="button" id="prodQtyInc">+</button>
                                </div>
                            </div>
                            <button type="submit" class="shv-pd-cart-btn">
                                <i class="fas fa-cart-plus"></i>
                                <span>Add to Order Cart</span>
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </form>
                    @endif

                    @if($product->description)
                        <div class="shv-pd-accordion mt-3" id="shvDescAccordion">
                            <button type="button" class="shv-pd-acc-toggle" data-acc-target="shvDescAccordion">
                                <span>Description</span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="shv-pd-acc-body">
                                <div class="px-3 pb-3 pt-1 small text-muted" style="white-space: pre-line;">{{ $product->description }}</div>
                            </div>
                        </div>
                    @endif

                    @if(!empty($product->specifications) && is_array($product->specifications))
                        <div class="shv-pd-accordion mt-2" id="shvSpecAccordion">
                            <button type="button" class="shv-pd-acc-toggle" data-acc-target="shvSpecAccordion">
                                <span>Specifications</span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="shv-pd-acc-body">
                                <div class="p-3 pt-1">
                                    <table class="table table-sm table-bordered mb-0 small">
                                        @foreach($product->specifications as $k => $v)
                                            <tr>
                                                <th class="bg-light" style="width: 38%;">{{ $k }}</th>
                                                <td>{{ $v }}</td>
                                            </tr>
                                        @endforeach
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($relatedProducts->isNotEmpty())
        <div class="shv-pd-related-wrap">
            <h3 class="h5 font-weight-bold mb-3">Related Products</h3>
            <div class="shv-product-grid">
                @foreach($relatedProducts as $rel)
                    @include('storefront.partials.product-card', ['product' => $rel])
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    function selectGalleryImage(imgUrl, activeIndex) {
        const mainImg = document.getElementById('shvMainProductImg');
        if (mainImg && imgUrl) mainImg.src = imgUrl;

        document.querySelectorAll('.shv-gallery-dot').forEach((d, idx) => {
            d.classList.toggle('active', idx === activeIndex);
        });
        document.querySelectorAll('.shv-gallery-thumb').forEach((b, idx) => {
            const active = idx === activeIndex;
            b.classList.toggle('border-danger', active);
            b.classList.toggle('border', !active);
        });
    }

    document.querySelectorAll('.shv-gallery-dot').forEach((dot, idx) => {
        dot.addEventListener('click', () => selectGalleryImage(dot.dataset.img, idx));
    });

    document.querySelectorAll('.shv-gallery-thumb').forEach((btn, idx) => {
        btn.addEventListener('click', () => selectGalleryImage(btn.dataset.img, idx));
    });

    document.querySelectorAll('[data-acc-target]').forEach((toggleBtn) => {
        toggleBtn.addEventListener('click', () => {
            const box = document.getElementById(toggleBtn.dataset.accTarget);
            box?.classList.toggle('is-open');
        });
    });

    const qtyInput = document.getElementById('prodQtyInput');
    const dec = document.getElementById('prodQtyDec');
    const inc = document.getElementById('prodQtyInc');
    if (!qtyInput || !dec || !inc) return;
    const moq = Math.max(1, parseInt(qtyInput.dataset.moq || '1', 10));

    function sync(val) {
        const clamped = Math.max(moq, Math.min(10000, parseInt(val || moq, 10)));
        qtyInput.value = clamped;
        dec.disabled = clamped <= moq;
    }

    inc.addEventListener('click', () => sync(parseInt(qtyInput.value || moq, 10) + 1));
    dec.addEventListener('click', () => sync(parseInt(qtyInput.value || moq, 10) - 1));
    qtyInput.addEventListener('change', () => sync(qtyInput.value));
})();
</script>
@endpush
