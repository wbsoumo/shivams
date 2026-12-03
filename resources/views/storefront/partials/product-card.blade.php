@php
    $pricingService = app(\App\Services\PricingVisibilityService::class);
    $showProductPrice = $pricingService->canViewProductPrice(auth()->user(), $product);
    $moq = max(1, (int) $product->min_order_qty);
    $cartEntry = ($cartProductMap ?? [])[$product->id] ?? null;
    $inCartQty = $cartEntry ? max($moq, (int) $cartEntry['quantity']) : $moq;
    $updateUrl = $cartEntry ? route('cart.update', $cartEntry['item_id']) : '';
@endphp
<div class="shv-product-card">
    <a href="{{ route('products.show', $product->slug) }}" class="shv-product-img-wrap">
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" decoding="async">
        @if($product->is_new_launch)
            <span class="shv-product-badge shv-badge-new">New</span>
        @elseif($product->is_featured)
            <span class="shv-product-badge shv-badge-featured">Hot</span>
        @endif

        <span class="shv-stock-badge {{ $product->stock > 0 ? 'in-stock' : 'out-of-stock' }}">
            {{ $product->stock > 0 ? 'In Stock' : 'Out of Stock' }}
        </span>
    </a>

    <div class="shv-product-body">
        <div class="shv-product-category">{{ $product->category?->name ?? 'Accessory' }}</div>

        <div class="shv-product-title-row">
            <a href="{{ route('products.show', $product->slug) }}" class="shv-product-title">
                {{ $product->name }}
            </a>
            @if(!empty($product->sku))
                <span class="shv-product-sku" title="{{ $product->sku }}">{{ $product->sku }}</span>
            @endif
        </div>

        <div class="shv-price-box" data-ajax-cart-box="1" data-product-id="{{ $product->id }}" data-moq="{{ $moq }}"
            data-update-url="{{ $updateUrl }}">
            @if($showProductPrice)
                <div class="d-flex align-items-baseline flex-wrap mb-2">
                    <span
                        class="shv-price-current">{{ $currencySymbol }}{{ number_format((float) $product->price, 2) }}</span>
                    @if($product->mrp && (float) $product->mrp > (float) $product->price)
                        <span class="shv-price-mrp">{{ $currencySymbol }}{{ number_format((float) $product->mrp, 2) }}</span>
                    @endif
                </div>
            @endif

            <form action="{{ route('cart.add') }}" method="POST"
                class="shv-card-add-form {{ $cartEntry ? 'd-none' : '' }}" data-ajax-cart-form="1">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input
                    type="number"
                    name="quantity"
                    class="shv-card-qty-input"
                    value="{{ $moq }}"
                    min="{{ $moq }}"
                    max="10000"
                    inputmode="numeric"
                    title="Quantity (Min {{ $moq }})"
                    aria-label="Quantity for {{ $product->name }}"
                >
                <button type="submit" class="shv-btn-red flex-fill">
                    <i class="fas fa-cart-plus"></i> ADD TO CART
                </button>
            </form>

            <div class="shv-card-stepper {{ $cartEntry ? '' : 'd-none' }}" data-card-stepper="1">
                <button type="button" class="shv-stepper-btn" data-step="dec" title="Decrease quantity (Min {{ $moq }})"
                    {{ $inCartQty <= $moq ? 'disabled' : '' }}>
                    <i class="fas fa-minus"></i>
                </button>
                <input
                    type="number"
                    class="shv-stepper-input"
                    data-step-qty="1"
                    value="{{ $inCartQty }}"
                    min="{{ $moq }}"
                    max="10000"
                    inputmode="numeric"
                    aria-label="Cart quantity for {{ $product->name }}"
                >
                <button type="button" class="shv-stepper-btn" data-step="inc" title="Increase quantity">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
        </div>
    </div>
</div>