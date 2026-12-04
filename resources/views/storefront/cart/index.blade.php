@extends('layouts.storefront')

@section('title', 'Order Cart — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<div class="shv-container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4" style="gap: 10px;">
        <h1 class="h4 font-weight-bold mb-0">Your Order Cart</h1>
        <a href="{{ route('products.index') }}" class="small font-weight-bold text-danger">
            <i class="fas fa-plus-circle mr-1"></i> Add More Products
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3">
            <i class="fas fa-exclamation-triangle mr-1"></i> {{ $errors->first() }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    @if($items->isEmpty())
        <div class="card border-0 shadow-sm p-5 text-center" style="border-radius: 18px;">
            <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
            <h4 class="font-weight-bold">Your order cart is empty</h4>
            <p class="text-muted small mb-4">Browse Shivam's mobile accessories and add items to build your order.</p>
            <div>
                <a href="{{ route('products.index') }}" class="shv-btn-red">Browse Products</a>
            </div>
        </div>
    @else
        @php
            $authUser = auth()->user();
            $moqRequired = $moqRequired ?? app(\App\Services\CartService::class)->isMoqRequired();
            $anyVisiblePrices = $items->contains(fn ($i) => $i->product && $pricingService->canViewProductPrice($authUser, $i->product));
        @endphp
        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 16px;">
                    @if($anyVisiblePrices)
                        <div class="shv-cart-grid-head has-prices d-none d-md-grid bg-light small font-weight-bold text-muted px-3 py-2 border-bottom">
                            <div>Product</div>
                            <div>Unit Price</div>
                            <div>Order Quantity</div>
                            <div class="text-right">Total</div>
                            <div></div>
                        </div>
                    @else
                        <div class="shv-cart-grid-head d-none d-md-grid bg-light small font-weight-bold text-muted px-3 py-2 border-bottom">
                            <div>Product</div>
                            <div>Order Quantity</div>
                            <div></div>
                        </div>
                    @endif

                    <div class="shv-cart-list">
                        @php $subtotal = 0; $totalQty = 0; @endphp
                        @foreach($items as $item)
                            @php
                                $p = $item->product;
                                $moq = $moqRequired ? max(1, (int) $p->min_order_qty) : 1;
                                $priceData = $pricingService->getPriceDisplayData($authUser, $p);
                                $itemPriceVisible = $priceData['visible'];
                                $unitPrice = (float) ($priceData['primary'] ?? 0.0);
                                $lineTotal = $itemPriceVisible ? ($unitPrice * $item->quantity) : 0.0;
                                $subtotal += $lineTotal;
                                $totalQty += $item->quantity;
                            @endphp
                            <div class="shv-cart-item {{ $anyVisiblePrices ? 'has-prices' : '' }}" data-cart-row="{{ $item->id }}">
                                <!-- Product Info + Mobile Top Remove -->
                                <div class="shv-cart-product-cell">
                                    <a href="{{ route('products.show', $p->slug) }}" class="shv-cart-thumb">
                                        <img src="{{ $p->image_url }}" alt="{{ $p->name }}">
                                    </a>
                                    <div class="min-w-0 flex-fill">
                                        <a href="{{ route('products.show', $p->slug) }}" class="font-weight-bold text-dark d-block" style="line-height: 1.3;">{{ $p->name }}</a>
                                        <div class="small text-muted mt-1">
                                            Model No: {{ $p->display_model_number }}
                                        </div>
                                        @if($moqRequired)
                                            <div class="small font-weight-bold mt-1" style="color: var(--shv-purple);">
                                                MOQ: {{ $moq }} {{ $p->unit }}
                                            </div>
                                        @endif
                                    </div>
                                    <form action="{{ route('cart.remove', $item) }}" method="POST" class="d-md-none flex-shrink-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Remove"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>

                                @if($anyVisiblePrices)
                                    <!-- Unit Price -->
                                    <div class="shv-cart-unit-cell">
                                        <span class="d-md-none text-muted small mr-1">Rate:</span>
                                        @if($itemPriceVisible)
                                            <span class="font-weight-bold text-dark">{{ $currencySymbol }}{{ number_format($unitPrice, 2) }}</span>
                                            @if($priceData['secondary_rp'] !== null)
                                                <span class="small text-muted d-md-block">(RP: {{ $currencySymbol }}{{ number_format((float) $priceData['secondary_rp'], 2) }})</span>
                                            @endif
                                        @else
                                            <span class="text-muted small">Price Hidden</span>
                                        @endif
                                    </div>
                                @endif

                                <!-- Quantity Controls -->
                                <div class="shv-cart-qty-cell">
                                    <form action="{{ route('cart.update', $item) }}" method="POST" class="shv-cart-qty-form" data-moq="{{ $moq }}" data-remove-url="{{ route('cart.remove', $item) }}">
                                        @csrf
                                        @method('PATCH')
                                        <div class="input-group input-group-sm" style="width: 148px;">
                                            <div class="input-group-prepend">
                                                <button
                                                    type="button"
                                                    class="btn btn-outline-secondary shv-qty-dec"
                                                    title="{{ $item->quantity <= $moq ? 'Remove from cart (Min '.$moq.')' : 'Decrease quantity' }}"
                                                >
                                                    <i class="fas {{ $item->quantity <= $moq ? 'fa-trash-alt text-danger' : 'fa-minus' }}" style="font-size: 10px;"></i>
                                                </button>
                                            </div>
                                            <input
                                                type="number"
                                                name="quantity"
                                                value="{{ $item->quantity }}"
                                                min="{{ $moq }}"
                                                max="10000"
                                                class="form-control text-center font-weight-bold shv-qty-input"
                                                aria-label="Quantity for {{ $p->name }}"
                                            >
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-outline-secondary shv-qty-inc" title="Increase quantity">
                                                    <i class="fas fa-plus" style="font-size: 10px;"></i>
                                                </button>
                                                <button type="submit" class="btn btn-outline-danger shv-qty-save" title="Save quantity">
                                                    <i class="fas fa-check" style="font-size: 10px;"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="text-danger shv-moq-msg d-none" style="font-size: 11px; margin-top: 4px;">
                                            Min order qty is {{ $moq }} {{ $p->unit }}
                                        </div>
                                    </form>
                                </div>

                                @if($anyVisiblePrices)
                                    <!-- Line Total -->
                                    <div class="shv-cart-total-cell">
                                        <span class="d-md-none text-muted small mr-1">Total:</span>
                                        <span class="font-weight-bold text-danger shv-line-total">
                                            @if($itemPriceVisible)
                                                {{ $currencySymbol }}{{ number_format($lineTotal, 2) }}
                                            @else
                                                <span class="text-muted font-weight-normal small">—</span>
                                            @endif
                                        </span>
                                    </div>
                                @endif

                                <!-- Desktop Trash Remove -->
                                <div class="d-none d-md-flex justify-content-end align-items-center">
                                    <form action="{{ route('cart.remove', $item) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm text-danger" title="Remove"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <h5 class="font-weight-bold mb-3">Order Summary</h5>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Products</span>
                            <span class="font-weight-bold" id="shvCartProductsCount">{{ $items->count() }}</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-3">
                            <span class="text-muted">Total Quantity</span>
                            <span class="font-weight-bold" id="shvCartTotalQty">{{ $totalQty }} pcs</span>
                        </div>
                        @if($anyVisiblePrices)
                            <div class="border-top pt-3 d-flex justify-content-between align-items-center mb-3">
                                <span class="font-weight-bold">Estimated Total</span>
                                <span class="h4 font-weight-bold text-danger mb-0" id="shvCartSubtotal">{{ $currencySymbol }}{{ number_format($subtotal, 2) }}</span>
                            </div>
                        @else
                            <div class="p-3 rounded small mb-3" style="background: var(--shv-purple-soft); color: var(--shv-purple);">
                                <i class="fas fa-info-circle mr-1"></i>
                                Prices are currently hidden for these items. You can still submit your order without online payment and our team will share your quote.
                            </div>
                        @endif

                        <div class="small text-muted mb-3">
                            <i class="fas fa-shield-alt text-success mr-1"></i> No online payment required at checkout.
                        </div>

                        @auth
                            @if(auth()->user()->isOrderBlocked())
                                <div class="alert alert-danger small mb-0">
                                    <i class="fas fa-ban mr-1"></i> {{ auth()->user()->blockMessage('placing new orders') }}
                                </div>
                            @else
                                <a href="{{ route('checkout.index') }}" class="shv-btn-red w-100 py-2">
                                    Proceed to Submit Order <i class="fas fa-arrow-right"></i>
                                </a>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="shv-btn-red w-100 py-2 mb-2">
                                Login to Submit Order <i class="fas fa-arrow-right"></i>
                            </a>
                            <a href="{{ route('register') }}" class="shv-btn-outline w-100 py-2">
                                Register New Account
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    function sameOriginUrl(rawUrl) {
        if (!rawUrl) return rawUrl;
        try {
            const parsed = new URL(rawUrl, window.location.origin);
            return parsed.pathname + parsed.search;
        } catch (e) {
            return rawUrl;
        }
    }

    document.querySelectorAll('.shv-cart-qty-form').forEach(function (form) {
        const moq = Math.max(1, parseInt(form.dataset.moq || '1', 10));
        const input = form.querySelector('.shv-qty-input');
        const decBtn = form.querySelector('.shv-qty-dec');
        const incBtn = form.querySelector('.shv-qty-inc');
        const msg = form.querySelector('.shv-moq-msg');
        const row = form.closest('[data-cart-row]');

        function syncButtons(val) {
            if (!decBtn) return;
            decBtn.disabled = false;
            const isAtMoq = parseInt(val || moq, 10) <= moq;
            decBtn.title = isAtMoq ? ('Remove from cart (Min ' + moq + ')') : 'Decrease quantity';
            const icon = decBtn.querySelector('i');
            if (icon) {
                icon.className = 'fas ' + (isAtMoq ? 'fa-trash-alt text-danger' : 'fa-minus');
            }
        }
        syncButtons(input?.value || moq);

        async function removeRowItem() {
            const removeUrl = form.dataset.removeUrl;
            if (!removeUrl) return;

            if (decBtn) decBtn.disabled = true;
            try {
                const body = new FormData();
                body.append('_method', 'DELETE');

                const res = await fetch(sameOriginUrl(removeUrl), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                    },
                    body: body,
                });

                if (!res.ok) {
                    window.location.reload();
                    return;
                }

                const data = await res.json();
                if (data.item_count === 0) {
                    window.location.reload();
                    return;
                }

                row?.remove();
                const productsCountEl = document.getElementById('shvCartProductsCount');
                if (productsCountEl && data.item_count !== undefined) {
                    productsCountEl.textContent = data.item_count;
                }
                const totalQtyEl = document.getElementById('shvCartTotalQty');
                if (totalQtyEl && data.total_quantity !== undefined) {
                    totalQtyEl.textContent = data.total_quantity + ' pcs';
                }
                const subtotalEl = document.getElementById('shvCartSubtotal');
                if (subtotalEl && data.subtotal_formatted) {
                    subtotalEl.textContent = data.subtotal_formatted;
                }
                document.querySelectorAll('.shv-cart-badge').forEach(b => {
                    if (data.cart_count !== undefined) b.textContent = data.cart_count;
                });
            } catch (e) {
                window.location.reload();
            }
        }

        async function sendUpdate(newQty) {
            const qty = Math.max(moq, Math.min(10000, parseInt(newQty || moq, 10)));
            input.value = qty;
            syncButtons(qty);

            try {
                const body = new FormData(form);
                body.set('quantity', qty);

                const res = await fetch(sameOriginUrl(form.action), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                    },
                    body: body,
                });

                if (!res.ok) {
                    const err = await res.json().catch(() => ({}));
                    if (msg) {
                        msg.textContent = err.message || ('Min order qty is ' + moq);
                        msg.classList.remove('d-none');
                    }
                    return;
                }

                const data = await res.json();
                if (msg) msg.classList.add('d-none');
                input.value = data.quantity;
                syncButtons(data.quantity);

                const lineTotalCell = row?.querySelector('.shv-line-total');
                if (lineTotalCell && data.line_total_formatted) {
                    lineTotalCell.textContent = data.line_total_formatted;
                }

                const totalQtyEl = document.getElementById('shvCartTotalQty');
                if (totalQtyEl && data.total_quantity !== undefined) {
                    totalQtyEl.textContent = data.total_quantity + ' pcs';
                }

                const subtotalEl = document.getElementById('shvCartSubtotal');
                if (subtotalEl && data.subtotal_formatted) {
                    subtotalEl.textContent = data.subtotal_formatted;
                }

                document.querySelectorAll('.shv-cart-badge').forEach(b => {
                    if (data.cart_count !== undefined) b.textContent = data.cart_count;
                });
            } catch (e) {
                form.submit();
            }
        }

        incBtn?.addEventListener('click', function () {
            const current = parseInt(input.value || moq, 10);
            sendUpdate(current + 1);
        });

        decBtn?.addEventListener('click', function () {
            const current = parseInt(input.value || moq, 10);
            if (current <= moq) {
                removeRowItem();
                return;
            }
            sendUpdate(current - 1);
        });

        input?.addEventListener('change', function () {
            const typed = parseInt(input.value || '0', 10);
            if (!isNaN(typed) && typed < moq) {
                removeRowItem();
                return;
            }
            if (isNaN(typed)) {
                input.value = moq;
                sendUpdate(moq);
                return;
            }
            if (msg) msg.classList.add('d-none');
            sendUpdate(typed);
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const typed = parseInt(input.value || '0', 10);
            if (!isNaN(typed) && typed < moq) {
                removeRowItem();
                return;
            }
            if (isNaN(typed)) {
                input.value = moq;
                sendUpdate(moq);
                return;
            }
            sendUpdate(typed);
        });
    });
});
</script>
@endpush
