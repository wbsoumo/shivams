@extends('layouts.storefront')

@section('title', $product->name.' — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<div class="shv-container my-4">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb bg-transparent px-0 small">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Products</a></li>
            @if($product->category)
                <li class="breadcrumb-item"><a href="{{ route('categories.show', $product->category->slug) }}">{{ $product->category->name }}</a></li>
            @endif
            <li class="breadcrumb-item active">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="card border-0 shadow-sm mb-5" style="border-radius: 20px;">
        <div class="card-body p-4 p-md-5">
            <div class="row align-items-start">
                <div class="col-md-5 mb-4 mb-md-0">
                    @php $galleryUrls = $product->gallery_urls; @endphp
                    <div class="shv-product-detail-stage p-3 rounded text-center mb-3 d-flex align-items-center justify-content-center" style="background: #F9FAFB; border: 1px solid #ECEEF2;">
                        <img id="shvMainProductImg" src="{{ $galleryUrls[0] }}" alt="{{ $product->name }}" class="img-fluid rounded" style="max-height: 100%; max-width: 100%; width: auto; height: auto; object-fit: contain;">
                    </div>
                    @if(count($galleryUrls) > 1)
                        <div class="d-flex flex-wrap" style="gap: 8px;">
                            @foreach($galleryUrls as $gIdx => $gUrl)
                                <button
                                    type="button"
                                    class="btn p-1 bg-white shv-gallery-thumb {{ $gIdx === 0 ? 'border-danger' : 'border' }}"
                                    data-img="{{ $gUrl }}"
                                    style="width: 68px; height: 68px; border-width: 2px !important; border-radius: 10px; overflow: hidden;"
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
                            <span class="badge badge-light border px-2 py-1">{{ $product->category->name }}</span>
                        @endif
                        <span class="badge badge-secondary px-2 py-1">Model No: {{ $product->display_model_number }}</span>
                        @if($product->warranty)
                            <span class="badge badge-light border text-success px-2 py-1"><i class="fas fa-shield-alt mr-1"></i>Warranty: {{ $product->warranty }}</span>
                        @endif
                        @if($product->is_new_launch)
                            <span class="badge px-2 py-1 text-white" style="background: var(--shv-purple);">New Launch</span>
                        @endif
                    </div>

                    <h1 class="h3 font-weight-bold mb-2">{{ $product->name }}</h1>
                    @if($product->short_description)
                        <p class="text-muted mb-3">{{ $product->short_description }}</p>
                    @endif

                    @php
                        $pricingService = app(\App\Services\PricingVisibilityService::class);
                        $priceData = $pricingService->getPriceDisplayData(auth()->user(), $product);
                        $showProductPrice = $priceData['visible'];
                        $showStockQty = $pricingService->canViewStockQuantity(auth()->user());
                    @endphp
                    <div class="p-3 rounded mb-4" style="background: #F9FAFB; border: 1px solid #E5E7EB;">
                        @if($showProductPrice)
                            @php
                                $primaryText = $pricingService->formatCompactPrice((float) $priceData['primary']);
                                $rpText = $priceData['secondary_rp'] !== null
                                    ? $pricingService->formatCompactPrice((float) $priceData['secondary_rp'])
                                    : null;
                            @endphp
                            <div class="d-flex align-items-baseline flex-wrap" style="gap: 8px;">
                                <span class="h2 font-weight-bold text-danger mb-0">{{ $currencySymbol }}{{ $primaryText }}@if($rpText !== null)<span class="shv-price-rp-inline">({{ $currencySymbol }}{{ $rpText }})</span>@endif</span>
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

                    @php
                        $moqRequired = $moqRequired ?? app(\App\Services\CartService::class)->isMoqRequired();
                        $pMoq = $moqRequired ? max(1, (int) $product->min_order_qty) : 1;
                    @endphp
                    <div class="row small mb-4">
                        <div class="col-6 col-sm-3 mb-2">
                            <div class="text-muted">Availability</div>
                            <div class="font-weight-bold {{ $product->stock > 0 ? 'text-success' : 'text-danger' }}">
                                {{ $product->stock > 0 ? ($showStockQty ? 'In Stock ('.$product->stock.' '.$product->unit.')' : 'In Stock') : 'Out of Stock' }}
                            </div>
                        </div>
                        @if($moqRequired)
                            <div class="col-6 col-sm-3 mb-2">
                                <div class="text-muted">Min Order Qty</div>
                                <div class="font-weight-bold">{{ $product->min_order_qty }} {{ $product->unit }}</div>
                            </div>
                        @endif
                        <div class="col-6 col-sm-3 mb-2">
                            <div class="text-muted">Warranty</div>
                            <div class="font-weight-bold text-dark">
                                <i class="fas fa-shield-alt text-success mr-1"></i>{{ $product->warranty ?: 'Standard Brand Warranty' }}
                            </div>
                        </div>
                        <div class="col-6 col-sm-3 mb-2">
                            <div class="text-muted">Dispatch</div>
                            <div class="font-weight-bold">Pan India</div>
                        </div>
                    </div>

                    @if(auth()->check() && auth()->user()->isOrderBlocked())
                        <div class="alert alert-danger small mb-4">
                            <i class="fas fa-ban mr-1"></i> {{ auth()->user()->blockMessage('placing new orders') }}
                        </div>
                    @else
                        <form action="{{ route('cart.add', [], false) }}" method="POST" class="d-flex flex-wrap align-items-center mb-4" style="gap: 12px;">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <div class="input-group" style="width: 170px;">
                                <div class="input-group-prepend">
                                    <button type="button" class="btn btn-outline-secondary" id="prodQtyDec" {{ $pMoq >= 1 ? 'disabled' : '' }}>-</button>
                                </div>
                                <input type="number" id="prodQtyInput" name="quantity" class="form-control text-center font-weight-bold" min="{{ $pMoq }}" max="10000" value="{{ $pMoq }}" data-moq="{{ $pMoq }}">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary" id="prodQtyInc">+</button>
                                </div>
                            </div>
                            <button type="submit" class="shv-btn-red">
                                <i class="fas fa-cart-plus"></i> Add to Order Cart
                            </button>
                        </form>
                    @endif

                    @if($product->description)
                        <div class="mb-3">
                            <h5 class="font-weight-bold h6 text-uppercase text-muted">Description</h5>
                            <p class="mb-0" style="white-space: pre-line;">{{ $product->description }}</p>
                        </div>
                    @endif

                    @if(!empty($product->specifications) && is_array($product->specifications))
                        <div class="mt-4">
                            <h5 class="font-weight-bold h6 text-uppercase text-muted mb-2">Specifications</h5>
                            <table class="table table-sm table-bordered mb-0">
                                @foreach($product->specifications as $k => $v)
                                    <tr>
                                        <th class="bg-light" style="width: 35%;">{{ $k }}</th>
                                        <td>{{ $v }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($relatedProducts->isNotEmpty())
        <h3 class="h5 font-weight-bold mb-3">Related Products</h3>
        <div class="shv-product-grid">
            @foreach($relatedProducts as $rel)
                @include('storefront.partials.product-card', ['product' => $rel])
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.shv-gallery-thumb').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const mainImg = document.getElementById('shvMainProductImg');
        if (mainImg) mainImg.src = btn.dataset.img;
        document.querySelectorAll('.shv-gallery-thumb').forEach(b => {
            b.classList.remove('border-danger');
            b.classList.add('border');
        });
        btn.classList.remove('border');
        btn.classList.add('border-danger');
    });
});

(function () {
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
