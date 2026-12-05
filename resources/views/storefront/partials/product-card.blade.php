@php
    $pricingService = app(\App\Services\PricingVisibilityService::class);
    $cartService = app(\App\Services\CartService::class);
    $moqRequired = $moqRequired ?? $cartService->isMoqRequired();
    $priceData = $pricingService->getPriceDisplayData(auth()->user(), $product);
    $showProductPrice = $priceData['visible'];
    $showStockQty = $pricingService->canViewStockQuantity(auth()->user());
    $moq = $moqRequired ? max(1, (int) $product->min_order_qty) : 1;
    $cartEntry = ($cartProductMap ?? [])[$product->id] ?? null;
    $inCartQty = $cartEntry ? max($moq, (int) $cartEntry['quantity']) : $moq;
    $updateUrl = $cartEntry ? route('cart.update', $cartEntry['item_id']) : '';
    $removeUrl = $cartEntry ? route('cart.remove', $cartEntry['item_id']) : '';
@endphp
<div class="shv-product-card" data-category-slug="{{ $product->category?->slug ?? '' }}">
    <a href="{{ route('products.show', $product->slug) }}" class="shv-product-img-wrap">
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" decoding="async">
        @if($product->is_new_launch)
            <span class="shv-corner-ribbon shv-ribbon-new">NEW</span>
        @elseif($product->is_featured)
            <span class="shv-corner-ribbon shv-ribbon-hot">HOT</span>
        @endif

        <span class="shv-stock-badge {{ $product->stock > 0 ? 'in-stock' : 'out-of-stock' }}">
            <span class="shv-stock-dot"></span>
            <span>{{ $product->stock > 0 ? ($showStockQty ? 'In Stock ('.$product->stock.')' : 'In Stock') : 'Out of Stock' }}</span>
        </span>
    </a>

    <div class="shv-product-body">
        @if(!empty($product->display_model_number))
            <div class="shv-product-category" title="Model No: {{ $product->display_model_number }}">{{ $product->display_model_number }}</div>
        @endif

        <div class="shv-product-title-row">
            <a href="{{ route('products.show', $product->slug) }}" class="shv-product-title">
                {{ $product->name }}
            </a>
        </div>

        <div class="shv-price-box" data-ajax-cart-box="1" data-product-id="{{ $product->id }}" data-moq="{{ $moq }}"
            data-update-url="{{ $updateUrl }}" data-remove-url="{{ $removeUrl }}">
            @if($showProductPrice)
                @php
                    $primaryText = $pricingService->formatCompactPrice((float) $priceData['primary']);
                    $rpText = $priceData['secondary_rp'] !== null
                        ? $pricingService->formatCompactPrice((float) $priceData['secondary_rp'])
                        : null;
                @endphp
                <div class="d-flex align-items-baseline flex-wrap mb-2">
                    <span class="shv-price-current">{{ $currencySymbol }}{{ $primaryText }}@if($rpText !== null)<span class="shv-price-rp-inline">({{ $currencySymbol }}{{ $rpText }})</span>@endif</span>
                </div>
            @endif

            <form action="{{ route('cart.add', [], false) }}" method="POST"
                class="shv-card-add-form {{ $cartEntry ? 'd-none' : '' }}" data-ajax-cart-form="1">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                @if($moqRequired)
                    <input type="number" name="quantity" class="shv-card-qty-input" value="{{ $moq }}" min="{{ $moq }}"
                        max="10000" inputmode="numeric" title="Quantity (Min {{ $moq }})"
                        aria-label="Quantity for {{ $product->name }}">
                @else
                    <input type="hidden" name="quantity" value="1">
                @endif
                <button type="submit" class="shv-btn-red flex-fill">
                    <i class="fas fa-cart-plus"></i> ADD TO CART
                </button>
            </form>

            <div class="shv-card-stepper {{ $cartEntry ? '' : 'd-none' }}" data-card-stepper="1">
                <button type="button" class="shv-stepper-btn" data-step="dec"
                    title="{{ $inCartQty <= $moq ? 'Remove from cart (Min '.$moq.')' : 'Decrease quantity' }}">
                    <i class="fas {{ $inCartQty <= $moq ? 'fa-trash-alt' : 'fa-minus' }}"></i>
                </button>
                <input type="number" class="shv-stepper-input" data-step-qty="1" value="{{ $inCartQty }}"
                    min="{{ $moq }}" max="10000" inputmode="numeric"
                    aria-label="Cart quantity for {{ $product->name }}">
                <button type="button" class="shv-stepper-btn" data-step="inc" title="Increase quantity">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
        </div>
    </div>
</div>