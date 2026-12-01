@php
    $pricingService = app(\App\Services\PricingVisibilityService::class);
    $showProductPrice = $pricingService->canViewProductPrice(auth()->user(), $product);
@endphp
<div class="shv-product-card">
    <a href="{{ route('products.show', $product->slug) }}" class="shv-product-img-wrap">
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
        @if($product->is_new_launch)
            <span class="shv-product-badge shv-badge-new">New</span>
        @elseif($product->is_featured)
            <span class="shv-product-badge shv-badge-featured">Hot</span>
        @endif
    </a>
    <div class="shv-product-body">
        <div class="shv-product-meta">
            <span>{{ $product->category?->name ?? 'Accessory' }}</span>
            <span>{{ $product->sku }}</span>
        </div>
        <a href="{{ route('products.show', $product->slug) }}" class="shv-product-title" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 38px;">
            {{ $product->name }}
        </a>
        @if($product->short_description)
            <p class="small text-muted mb-2" style="line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 32px;">
                {{ $product->short_description }}
            </p>
        @endif

        <div class="shv-price-box">
            @if($showProductPrice)
                <div class="d-flex align-items-baseline flex-wrap mb-2">
                    <span class="shv-price-current">{{ $currencySymbol }}{{ number_format((float) $product->price, 2) }}</span>
                    @if($product->mrp && (float) $product->mrp > (float) $product->price)
                        <span class="shv-price-mrp">{{ $currencySymbol }}{{ number_format((float) $product->mrp, 2) }}</span>
                    @endif
                </div>
            @endif

            <div class="d-flex align-items-center justify-content-between small text-muted mb-2">
                <span>MOQ: {{ $product->min_order_qty }} {{ $product->unit }}</span>
                <span class="{{ $product->stock > 0 ? 'text-success' : 'text-danger' }} font-weight-bold">
                    {{ $product->stock > 0 ? 'In Stock' : 'Out of Stock' }}
                </span>
            </div>

            <form action="{{ route('cart.add') }}" method="POST">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="quantity" value="{{ $product->min_order_qty }}">
                <button type="submit" class="shv-btn-red w-100 py-2" style="font-size: 13px; letter-spacing: 0.02em;">
                    <i class="fas fa-cart-plus"></i> ADD TO CART
                </button>
            </form>
        </div>
    </div>
</div>
