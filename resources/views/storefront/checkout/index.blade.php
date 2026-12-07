@extends('layouts.storefront')

@section('title', 'Submit Order — ' . ($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
    @php
        $subtotal = 0;
        $totalQty = 0;
        $anyVisiblePrices = false;
        $authUser = auth()->user();
        $hasErrors = $errors->any();
    @endphp

    <div class="shv-checkout-shell">
        <div class="shv-container shv-checkout-container">
            <!-- Top Checkout Hero Strip -->
            <div class="shv-chk-hero">
                <div class="shv-chk-hero-row">
                    <div class="shv-chk-hero-left">
                        <span class="shv-chk-hero-icon" aria-hidden="true">
                            <i class="fas fa-shopping-cart"></i>
                        </span>
                        <div>
                            <h1 class="shv-chk-hero-title">Submit Your Order</h1>
                            <span class="shv-chk-nopay-badge">(No Online Payment)</span>
                        </div>
                    </div>

                    <div class="shv-chk-hero-boxes" aria-hidden="true">
                        <svg viewBox="0 0 120 90" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <!-- Back taller shipping box -->
                            <rect x="48" y="8" width="60" height="68" rx="4" fill="#D9A875" stroke="#B6824E" stroke-width="1.5"/>
                            <path d="M48 22 H108" stroke="#B6824E" stroke-width="1.2"/>
                            <rect x="72" y="8" width="12" height="22" fill="#F3D9B5" opacity="0.7"/>
                            <!-- Front wide shipping box -->
                            <rect x="10" y="34" width="66" height="48" rx="4" fill="#E8BE8C" stroke="#C08D55" stroke-width="1.5"/>
                            <path d="M10 47 H76" stroke="#C08D55" stroke-width="1.2"/>
                            <rect x="37" y="34" width="12" height="20" fill="#F8E7CD" opacity="0.8"/>
                            <!-- Subtle shipping label -->
                            <rect x="17" y="56" width="18" height="12" rx="2" fill="#FFF8EE" stroke="#D1A675" stroke-width="1"/>
                        </svg>
                    </div>
                </div>

                <!-- Sweeping Crimson Hero Wave -->
                <svg class="shv-chk-hero-wave" viewBox="0 0 600 34" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0,16 C120,34 260,4 410,18 C500,26 560,12 600,4 L600,34 L0,34 Z" fill="#DC2626" opacity="0.9"/>
                    <path d="M0,22 C160,36 330,10 600,14 L600,34 L0,34 Z" fill="#FFFFFF"/>
                </svg>
            </div>

            <form action="{{ route('checkout.store') }}" method="POST" id="shvCheckoutForm"
                class="shv-chk-form {{ $hasErrors ? 'has-errors' : '' }}" data-checkout-step="1">
                @csrf

                <div class="shv-chk-grid">
                    <!-- Step 1: Delivery & Business Details -->
                    <div class="shv-chk-step-pane shv-chk-step-details is-step-active" id="shvCheckoutStep1">
                        <div class="shv-chk-card">
                            <div class="shv-chk-card-head">
                                <span class="shv-chk-card-badge">
                                    <i class="fas fa-truck"></i>
                                </span>
                                <h2 class="shv-chk-card-title">Delivery &amp; Business Details</h2>
                            </div>

                            <div class="shv-chk-card-body">
                                @if($hasErrors)
                                    <div class="alert alert-danger small mb-3" style="border-radius: 12px;">
                                        <ul class="mb-0 pl-3">
                                            @foreach($errors->all() as $err)
                                                <li>{{ $err }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <div class="shv-chk-fields">
                                    <div class="shv-chk-field">
                                        <span class="shv-chk-field-ico"><i class="fas fa-user"></i></span>
                                        <div class="shv-chk-field-main">
                                            <label for="chkCustomerName" class="shv-chk-label">Customer Name <span class="text-danger">*</span></label>
                                            <input type="text" id="chkCustomerName" name="customer_name" class="shv-chk-input" required
                                                value="{{ old('customer_name', $user->name) }}" placeholder="Your full name">
                                        </div>
                                    </div>

                                    <div class="shv-chk-field">
                                        <span class="shv-chk-field-ico"><i class="fas fa-store"></i></span>
                                        <div class="shv-chk-field-main">
                                            <label for="chkShopName" class="shv-chk-label">Shop / Firm Name</label>
                                            <input type="text" id="chkShopName" name="shop_name" class="shv-chk-input"
                                                value="{{ old('shop_name', $user->shop_name) }}" placeholder="e.g. Shree Ganesh Mobiles">
                                        </div>
                                    </div>

                                    <div class="shv-chk-field">
                                        <span class="shv-chk-field-ico"><i class="fas fa-phone-alt"></i></span>
                                        <div class="shv-chk-field-main">
                                            <label for="chkMobile" class="shv-chk-label">Contact Number <span class="text-danger">*</span></label>
                                            <input type="text" id="chkMobile" name="mobile" class="shv-chk-input tabular-nums" required
                                                value="{{ old('mobile', $user->mobile) }}" placeholder="10-digit mobile number">
                                        </div>
                                    </div>

                                    <div class="shv-chk-field">
                                        <span class="shv-chk-field-ico"><i class="fas fa-envelope"></i></span>
                                        <div class="shv-chk-field-main">
                                            <label for="chkEmail" class="shv-chk-label">Email Address</label>
                                            <input type="email" id="chkEmail" name="email" class="shv-chk-input"
                                                value="{{ old('email', $user->email) }}" placeholder="you@example.com">
                                        </div>
                                    </div>

                                    <div class="shv-chk-field">
                                        <span class="shv-chk-field-ico"><i class="fas fa-map-marker-alt"></i></span>
                                        <div class="shv-chk-field-main">
                                            <label for="chkAddress" class="shv-chk-label">Delivery Address <span class="text-danger">*</span></label>
                                            <input type="text" id="chkAddress" name="address" class="shv-chk-input" required
                                                value="{{ old('address', $user->address) }}" placeholder="Shop no., street, landmark">
                                        </div>
                                    </div>

                                    <div class="shv-chk-triple-row">
                                        <div class="shv-chk-mini-field">
                                            <label for="chkCity" class="shv-chk-label-sm">City</label>
                                            <input type="text" id="chkCity" name="city" class="shv-chk-input"
                                                value="{{ old('city', $user->city) }}" placeholder="City">
                                        </div>
                                        <div class="shv-chk-mini-field">
                                            <label for="chkState" class="shv-chk-label-sm">State</label>
                                            <input type="text" id="chkState" name="state" class="shv-chk-input"
                                                value="{{ old('state', $user->state) }}" placeholder="State">
                                        </div>
                                        <div class="shv-chk-mini-field">
                                            <label for="chkPincode" class="shv-chk-label-sm">Pincode</label>
                                            <input type="text" id="chkPincode" name="pincode" class="shv-chk-input tabular-nums"
                                                value="{{ old('pincode', $user->pincode) }}" placeholder="Pincode">
                                        </div>
                                    </div>

                                    <div class="shv-chk-field">
                                        <span class="shv-chk-field-ico"><i class="fas fa-sticky-note"></i></span>
                                        <div class="shv-chk-field-main">
                                            <label for="chkOrderNotes" class="shv-chk-label">Order Notes / Transport Preference</label>
                                            <input type="text" id="chkOrderNotes" name="order_notes" class="shv-chk-input"
                                                value="{{ old('order_notes') }}" placeholder="Preferred transport, GST note, packing instructions...">
                                        </div>
                                    </div>
                                </div>

                                <div class="d-lg-none mt-4">
                                    <button type="button" id="shvCheckoutContinueBtn" class="shv-chk-primary-btn">
                                        <span>Continue to Order Items</span>
                                        <i class="fas fa-arrow-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Order Items & Final Confirmation -->
                    <div class="shv-chk-step-pane shv-chk-step-items" id="shvCheckoutStep2">
                        <div class="shv-chk-card shv-chk-items-card">
                            <span class="shv-chk-items-wave-corner" aria-hidden="true"></span>

                            <div class="shv-chk-items-head">
                                <div class="d-flex align-items-center" style="gap: 10px;">
                                    <span class="shv-chk-card-badge">
                                        <i class="fas fa-cubes"></i>
                                    </span>
                                    <h2 class="shv-chk-card-title mb-0">Order Items ({{ $items->count() }})</h2>
                                </div>

                                <button type="button" id="shvCheckoutBackBtn" class="shv-chk-back-btn d-lg-none">
                                    <i class="fas fa-arrow-left"></i> Edit Details
                                </button>
                            </div>

                            <div class="shv-chk-items-list">
                                @foreach($items as $item)
                                    @php
                                        $unitPrice = $pricingService->getEffectiveUnitPrice($authUser, $item->product);
                                        $itemPriceVisible = $unitPrice !== null;
                                        if ($itemPriceVisible) {
                                            $anyVisiblePrices = true;
                                        }
                                        $lineTotal = $itemPriceVisible ? ($unitPrice * $item->quantity) : 0;
                                        $subtotal += $lineTotal;
                                        $totalQty += $item->quantity;
                                    @endphp
                                    <div class="shv-chk-item-row">
                                        <div class="shv-chk-item-thumb">
                                            <img src="{{ $item->product->image_url }}" alt="{{ $item->product->name }}" loading="lazy">
                                        </div>
                                        <div class="shv-chk-item-info">
                                            <div class="shv-chk-item-name">{{ $item->product->name }}</div>
                                            <div class="shv-chk-item-meta">
                                                Model No: {{ $item->product->display_model_number }} &bull; Qty: {{ $item->quantity }}
                                            </div>
                                        </div>
                                        <div class="shv-chk-item-price">
                                            @if($itemPriceVisible)
                                                {{ $currencySymbol }}{{ number_format($lineTotal, 2) }}
                                            @else
                                                <span class="text-muted small font-weight-semibold">Price Hidden</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="shv-chk-qty-pill">
                                <span class="shv-chk-qty-left">
                                    <i class="fas fa-shopping-cart text-danger"></i>
                                    <span>Total Quantity</span>
                                </span>
                                <span class="shv-chk-qty-val">{{ $totalQty }} pcs</span>
                            </div>

                            @if($anyVisiblePrices)
                                <div class="shv-chk-total-bar">
                                    <div class="shv-chk-total-label">Order Total</div>
                                    <div class="shv-chk-total-val">{{ $currencySymbol }}{{ number_format($subtotal, 2) }}</div>
                                </div>
                            @endif

                            <div class="shv-chk-pdf-note">
                                <span class="shv-chk-pdf-badge" aria-hidden="true">
                                    <i class="fas fa-file-pdf"></i>
                                </span>
                                <span>
                                    An official Order PDF will be generated automatically and shared with Shivam's Admin team upon submission.
                                </span>
                            </div>

                            <button type="submit" class="shv-chk-primary-btn">
                                <i class="fas fa-check-circle"></i>
                                <span>Confirm &amp; Submit Order</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Bottom Subtle Crimson Curve Decoration -->
        <svg class="shv-chk-bottom-wave" viewBox="0 0 1200 42" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,26 C310,46 740,0 1200,24 L1200,42 L0,42 Z" fill="#DC2626" opacity="0.88"/>
            <path d="M0,34 C420,12 840,42 1200,28 L1200,42 L0,42 Z" fill="#B91C1C" opacity="0.65"/>
        </svg>
    </div>
@endsection
