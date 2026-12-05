@extends('layouts.storefront')

@section('title', 'Order Cart — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<!-- Top Curved Red Banner -->
<section class="shv-cart-hero">
    <div class="shv-container shv-cart-hero-inner">
        <div class="shv-cart-hero-copy">
            <h1 class="shv-cart-hero-title">
                <i class="fas fa-shopping-cart"></i>
                <span>Your Order Cart</span>
            </h1>
            <p class="shv-cart-hero-sub mb-0">Review your items &amp; place your order</p>
        </div>

        <div class="shv-cart-hero-art" aria-hidden="true">
            <svg viewBox="0 0 150 105" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Soft floor shadow -->
                <ellipse cx="82" cy="96" rx="44" ry="5" fill="#111827" fill-opacity="0.18"/>
                <!-- Back stacked box -->
                <g transform="rotate(-7 76 34)">
                    <rect x="52" y="10" width="44" height="36" rx="4" fill="#D4A373" stroke="#9C6644" stroke-width="1.5"/>
                    <path d="M52 21 H96" stroke="#B08968" stroke-width="1.5"/>
                    <rect x="69" y="10" width="10" height="11" fill="#E6CCB2" fill-opacity="0.75"/>
                    <text x="74" y="34" text-anchor="middle" fill="#FFFFFF" font-size="11" font-weight="900" font-family="sans-serif">S</text>
                </g>
                <!-- Front left parcel box -->
                <g transform="rotate(6 56 48)">
                    <rect x="38" y="28" width="38" height="34" rx="4" fill="#E6B88A" stroke="#A47148" stroke-width="1.5"/>
                    <rect x="53" y="28" width="8" height="10" fill="#F5DFC6" fill-opacity="0.8"/>
                    <text x="57" y="51" text-anchor="middle" fill="#FFFFFF" font-size="10" font-weight="900" font-family="sans-serif">S</text>
                </g>
                <!-- Front right parcel box -->
                <g transform="rotate(-4 94 46)">
                    <rect x="74" y="26" width="38" height="36" rx="4" fill="#C68B59" stroke="#8C5832" stroke-width="1.5"/>
                    <rect x="89" y="26" width="8" height="10" fill="#DDB892" fill-opacity="0.75"/>
                    <text x="93" y="50" text-anchor="middle" fill="#FFFFFF" font-size="10" font-weight="900" font-family="sans-serif">S</text>
                </g>
                <!-- Shopping cart metallic basket & red handle -->
                <path d="M124 20 H112 L100 68 H44 L34 36 H108" stroke="#E5E7EB" stroke-width="4.2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M113 18 H128" stroke="#DC2626" stroke-width="5.5" stroke-linecap="round"/>
                <path d="M36 42 H105 L99 68 H44 Z" fill="#FFFFFF" fill-opacity="0.22" stroke="#D1D5DB" stroke-width="2" stroke-linejoin="round"/>
                <!-- Basket grid lines -->
                <path d="M48 42 L53 68 M62 42 L65 68 M76 42 L77 68 M90 42 L89 68 M39 51 H103 M42 60 H101" stroke="#E5E7EB" stroke-width="1.5" stroke-opacity="0.85"/>
                <!-- Lower frame + wheels -->
                <path d="M44 68 L41 79 H104" stroke="#9CA3AF" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="50" cy="87" r="6.5" fill="#1F2937" stroke="#E5E7EB" stroke-width="2"/>
                <circle cx="50" cy="87" r="2.2" fill="#9CA3AF"/>
                <circle cx="96" cy="87" r="6.5" fill="#1F2937" stroke="#E5E7EB" stroke-width="2"/>
                <circle cx="96" cy="87" r="2.2" fill="#9CA3AF"/>
            </svg>
        </div>
    </div>

    <svg class="shv-cart-hero-wave" viewBox="0 0 1440 70" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 32 C 420 82, 1020 -10, 1440 42 L 1440 70 L 0 70 Z" fill="#F8F9FA"/>
    </svg>
</section>

<div class="shv-container shv-cart-main pb-5">
    <!-- Add More Products Pill Button -->
    <div class="shv-cart-add-more-wrap">
        <a href="{{ route('products.index') }}" class="shv-cart-add-more-btn">
            <span class="shv-cart-add-plus"><i class="fas fa-plus"></i></span>
            <span>Add More Products</span>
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
            $subtotal = 0;
            $totalQty = 0;
        @endphp

        <div class="row">
            <!-- Cart Item Cards -->
            <div class="col-lg-8 mb-3 mb-lg-0">
                <div class="shv-cart-cards">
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
                        <div class="shv-cart-card" data-cart-row="{{ $item->id }}">
                            <!-- Top Row: Thumbnail + Category Pill / Name / Model + Remove -->
                            <div class="shv-cart-card-top">
                                <a href="{{ route('products.show', $p->slug) }}" class="shv-cart-card-thumb">
                                    <img src="{{ $p->image_url }}" alt="{{ $p->name }}">
                                </a>

                                <div class="shv-cart-card-info">
                                    @if($p->category)
                                        <span class="shv-cart-cat-pill">{{ $p->category->name }}</span>
                                    @endif
                                    <a href="{{ route('products.show', $p->slug) }}" class="shv-cart-card-title">
                                        {{ $p->name }}
                                    </a>
                                    <div class="shv-cart-card-model">Model No: {{ $p->display_model_number }}</div>
                                    @if($moqRequired && $moq > 1)
                                        <div class="shv-cart-card-moq">MOQ: {{ $moq }} {{ $p->unit }}</div>
                                    @endif
                                </div>

                                <form action="{{ route('cart.remove', $item) }}" method="POST" class="flex-shrink-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="shv-cart-trash-btn" title="Remove">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>

                            <!-- Rate & Non-Strikethrough RP Row -->
                            @if($anyVisiblePrices)
                                <div class="shv-cart-rate-row">
                                    <span class="shv-cart-rate-label">Rate:</span>
                                    @if($itemPriceVisible)
                                        <span class="shv-cart-rate-price">{{ $currencySymbol }}{{ number_format($unitPrice, 2) }}</span>
                                        @if($priceData['secondary_rp'] !== null)
                                            <span class="shv-cart-rate-rp">(RP: {{ $currencySymbol }}{{ number_format((float) $priceData['secondary_rp'], 2) }})</span>
                                        @endif
                                    @else
                                        <span class="text-muted small">Price Hidden</span>
                                    @endif
                                </div>
                            @endif

                            <!-- Bottom Controls: Pill Quantity Stepper + Line Total Badge -->
                            <div class="shv-cart-card-bottom">
                                <form action="{{ route('cart.update', $item) }}" method="POST" class="shv-cart-qty-form" data-moq="{{ $moq }}" data-remove-url="{{ route('cart.remove', $item) }}">
                                    @csrf
                                    @method('PATCH')
                                    <div class="shv-cart-qty-pill">
                                        <button
                                            type="button"
                                            class="shv-cart-qty-btn shv-qty-dec"
                                            title="{{ $item->quantity <= $moq ? 'Remove from cart (Min '.$moq.')' : 'Decrease quantity' }}"
                                        >
                                            <i class="fas {{ $item->quantity <= $moq ? 'fa-trash-alt text-danger' : 'fa-minus' }}"></i>
                                        </button>
                                        <input
                                            type="number"
                                            name="quantity"
                                            value="{{ $item->quantity }}"
                                            min="{{ $moq }}"
                                            max="10000"
                                            class="shv-cart-qty-input shv-qty-input"
                                            aria-label="Quantity for {{ $p->name }}"
                                        >
                                        <button type="button" class="shv-cart-qty-btn shv-qty-inc" title="Increase quantity">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                    <div class="text-danger shv-moq-msg d-none" style="font-size: 11px; margin-top: 4px;">
                                        Min order qty is {{ $moq }} {{ $p->unit }}
                                    </div>
                                </form>

                                @if($anyVisiblePrices)
                                    <div class="shv-cart-total-wrap">
                                        <span class="shv-cart-total-label">Total:</span>
                                        <span class="shv-cart-total-badge shv-line-total">
                                            @if($itemPriceVisible)
                                                {{ $currencySymbol }}{{ number_format($lineTotal, 2) }}
                                            @else
                                                &mdash;
                                            @endif
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Order Summary Card -->
            <div class="col-lg-4">
                <div class="shv-cart-summary-card">
                    <div class="shv-cart-summary-header">
                        <span class="shv-cart-summary-icon">
                            <i class="fas fa-receipt"></i>
                        </span>
                        <h5 class="shv-cart-summary-title mb-0">Order Summary</h5>
                    </div>

                    <div class="shv-cart-summary-body">
                        <div class="shv-cart-summary-row">
                            <span class="shv-cart-summary-key">
                                <i class="fas fa-box text-danger"></i>
                                <span>Products</span>
                            </span>
                            <span class="shv-cart-summary-val" id="shvCartProductsCount">{{ $items->count() }}</span>
                        </div>

                        <div class="shv-cart-summary-row mb-3">
                            <span class="shv-cart-summary-key">
                                <i class="fas fa-layer-group text-danger"></i>
                                <span>Total Quantity</span>
                            </span>
                            <span class="shv-cart-summary-val" id="shvCartTotalQty">{{ $totalQty }} pcs</span>
                        </div>

                        @if($anyVisiblePrices)
                            <div class="shv-cart-summary-est">
                                <span class="shv-cart-est-key">
                                    <span class="shv-cart-wallet-badge"><i class="fas fa-wallet"></i></span>
                                    <span>Estimated Total</span>
                                </span>
                                <span class="shv-cart-est-pill" id="shvCartSubtotal">{{ $currencySymbol }}{{ number_format($subtotal, 2) }}</span>
                            </div>
                        @else
                            <div class="p-3 rounded small mb-3" style="background: var(--shv-purple-soft); color: var(--shv-purple);">
                                <i class="fas fa-info-circle mr-1"></i>
                                Prices are currently hidden for these items. You can still submit your order without online payment and our team will share your quote.
                            </div>
                        @endif

                        <div class="shv-cart-note-pill">
                            <i class="fas fa-shield-alt"></i>
                            <span>No online payment required at checkout.</span>
                        </div>

                        @auth
                            @if(auth()->user()->isOrderBlocked())
                                <div class="alert alert-danger small mb-0">
                                    <i class="fas fa-ban mr-1"></i> {{ auth()->user()->blockMessage('placing new orders') }}
                                </div>
                            @else
                                <a href="{{ route('checkout.index') }}" class="shv-cart-submit-btn">
                                    <i class="fas fa-paper-plane"></i>
                                    <span>Proceed to Submit Order</span>
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="shv-cart-submit-btn mb-2">
                                <i class="fas fa-sign-in-alt"></i>
                                <span>Login to Submit Order</span>
                                <i class="fas fa-arrow-right"></i>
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
