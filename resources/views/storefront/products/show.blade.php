@extends('layouts.storefront')

@php
    $autoProductSeo = ($siteSettings['seo_auto_product_meta'] ?? '1') === '1';
    $siteSuffix = !empty($siteSettings['seo_title_suffix']) ? $siteSettings['seo_title_suffix'] : ($siteSettings['site_name'] ?? "Shivam's");
    $pdSeoTitle = ($autoProductSeo && !empty($product->meta_title))
        ? $product->meta_title
        : ($product->name.' — '.$siteSuffix);
    $pdSeoDesc = ($autoProductSeo && !empty($product->meta_description))
        ? $product->meta_description
        : ($product->short_description ?: \Illuminate\Support\Str::limit(trim(strip_tags((string) $product->description)), 160));
@endphp

@section('title', $pdSeoTitle)
@if($autoProductSeo && !empty($pdSeoDesc))
    @section('meta_description', $pdSeoDesc)
    @section('og_description', $pdSeoDesc)
@endif
@if($autoProductSeo)
    @section('og_type', 'product')
    @section('og_title', $pdSeoTitle)
    @section('og_image', $product->image_url)
@endif
@section('canonical_url', route('products.show', $product->slug))

@push('schema_json')
@php
    $crawlerPriceData = app(\App\Services\PricingVisibilityService::class)->getPriceDisplayData(null, $product);
    $pdBreadcrumb = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => array_values(array_filter([
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Home',
                'item' => route('home'),
            ],
            $product->category ? [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => $product->category->name,
                'item' => route('categories.show', $product->category->slug),
            ] : null,
            [
                '@type' => 'ListItem',
                'position' => $product->category ? 3 : 2,
                'name' => $product->name,
                'item' => route('products.show', $product->slug),
            ],
        ])),
    ];
    $productSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'image' => [$product->image_url],
        'description' => $pdSeoDesc ?: $product->name,
        'sku' => $product->sku,
        'mpn' => $product->display_model_number,
        'brand' => [
            '@type' => 'Brand',
            'name' => $siteSettings['site_name'] ?? "Shivam's",
        ],
        'category' => $product->category?->name,
        'offers' => ($crawlerPriceData['visible'] ?? false) && $crawlerPriceData['primary'] !== null ? [
            '@type' => 'Offer',
            'url' => route('products.show', $product->slug),
            'priceCurrency' => 'INR',
            'price' => number_format((float) $crawlerPriceData['primary'], 2, '.', ''),
            'availability' => $product->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        ] : null,
    ]);
@endphp
<script type="application/ld+json">{!! json_encode($pdBreadcrumb, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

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
                        @if($product->is_hot)
                            <span class="shv-pd-hot-badge"><i class="fas fa-fire"></i> HOT</span>
                        @elseif($product->is_new_launch)
                            <span class="shv-pd-hot-badge"><i class="fas fa-bolt"></i> NEW</span>
                        @endif

                        <span class="shv-pd-highlight-pill">
                            <i class="{{ $highlightBadge['icon'] }}"></i> {{ $highlightBadge['label'] }}
                        </span>

                        <div class="shv-pd-track {{ count($galleryUrls) <= 1 ? 'shv-pd-track--single' : '' }}" id="shvPdTrack">
                            @foreach($galleryUrls as $gUrl)
                                <div class="shv-pd-slide">
                                    <img src="{{ $gUrl }}" alt="{{ $product->name }}" class="img-fluid rounded">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if(count($galleryUrls) > 1)
                        <div class="shv-pd-dots">
                            @foreach($galleryUrls as $gIdx => $gUrl)
                                <button type="button" class="shv-pd-dot shv-gallery-dot {{ $gIdx === 0 ? 'active' : '' }}" data-idx="{{ $gIdx }}" aria-label="Image {{ $gIdx + 1 }}"></button>
                            @endforeach
                        </div>
                        <div class="d-none d-md-flex flex-wrap mt-2" style="gap: 8px;">
                            @foreach($galleryUrls as $gIdx => $gUrl)
                                <button
                                    type="button"
                                    class="btn p-1 bg-white shv-gallery-thumb {{ $gIdx === 0 ? 'border-danger' : 'border' }}"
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
                                <span class="small text-muted">/ {{ $product->unit }}</span>
                            </div>
                        @else
                            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
                                <div>
                                    <div class="font-weight-bold" style="color: var(--shv-purple);">
                                        <i class="fas fa-lock mr-1"></i> Price Visible to Approved Accounts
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
                        @php
                            $cartEntry = ($cartProductMap ?? [])[$product->id] ?? null;
                            $inCartQty = $cartEntry ? max($pMoq, (int) $cartEntry['quantity']) : $pMoq;
                            $updateUrl = $cartEntry ? route('cart.update', $cartEntry['item_id']) : '';
                            $removeUrl = $cartEntry ? route('cart.remove', $cartEntry['item_id']) : '';
                        @endphp
                        <div class="mb-3" data-ajax-cart-box="1" data-product-id="{{ $product->id }}" data-moq="{{ $pMoq }}"
                            data-update-url="{{ $updateUrl }}" data-remove-url="{{ $removeUrl }}">
                            <form action="{{ route('cart.add', [], false) }}" method="POST"
                                class="{{ $cartEntry ? 'd-none' : '' }}" data-ajax-cart-form="1">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <div class="mb-3 d-flex justify-content-center">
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

                            <div class="shv-card-stepper mx-auto {{ $cartEntry ? '' : 'd-none' }}" data-card-stepper="1" style="max-width: 280px; height: 46px;">
                                <button type="button" class="shv-stepper-btn" data-step="dec"
                                    title="{{ $inCartQty <= $pMoq ? 'Remove from cart (Min '.$pMoq.')' : 'Decrease quantity' }}">
                                    <i class="fas {{ $inCartQty <= $pMoq ? 'fa-trash-alt' : 'fa-minus' }}"></i>
                                </button>
                                <input type="number" class="shv-stepper-input" data-step-qty="1" value="{{ $inCartQty }}"
                                    min="{{ $pMoq }}" max="10000" inputmode="numeric" aria-label="Cart quantity">
                                <button type="button" class="shv-stepper-btn" data-step="inc" title="Increase quantity">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <div class="mt-2 mx-auto small {{ $cartEntry ? '' : 'd-none' }}" data-cart-status="1" style="max-width: 280px;">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i> Added to Order Cart</span>
                                    <a href="{{ route('cart.index') }}" class="text-danger font-weight-bold">View Cart <i class="fas fa-arrow-right ml-1"></i></a>
                                </div>
                            </div>
                        </div>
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
    const pdTrack = document.getElementById('shvPdTrack');
    const pdDots = Array.from(document.querySelectorAll('.shv-gallery-dot'));
    const pdThumbs = Array.from(document.querySelectorAll('.shv-gallery-thumb'));

    function syncGalleryIndicators(activeIndex) {
        pdDots.forEach((d, idx) => d.classList.toggle('active', idx === activeIndex));
        pdThumbs.forEach((b, idx) => {
            const active = idx === activeIndex;
            b.classList.toggle('border-danger', active);
            b.classList.toggle('border', !active);
        });
    }

    function goToGallerySlide(index) {
        if (!pdTrack || pdTrack.clientWidth <= 0) return;
        pdTrack.scrollTo({
            left: index * pdTrack.clientWidth,
            behavior: 'smooth',
        });
        syncGalleryIndicators(index);
    }

    pdDots.forEach((dot, idx) => {
        dot.addEventListener('click', () => goToGallerySlide(idx));
    });

    pdThumbs.forEach((btn, idx) => {
        btn.addEventListener('click', () => goToGallerySlide(idx));
    });

    let pdScrollTimer = null;
    pdTrack?.addEventListener('scroll', () => {
        if (pdTrack.clientWidth <= 0) return;
        clearTimeout(pdScrollTimer);
        pdScrollTimer = setTimeout(() => {
            const snapped = Math.round(pdTrack.scrollLeft / pdTrack.clientWidth);
            syncGalleryIndicators(snapped);
        }, 80);
    }, { passive: true });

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
