@extends('layouts.storefront')

@section('title', 'Order Confirmed — ' . $order->order_number)

@section('content')
    @php
        $siteName = $siteSettings['site_name'] ?? "Shivam's";
        $fullAddress = collect([$order->address, $order->city, $order->state, $order->pincode])->filter()->implode(', ');
    @endphp

    <div class="shv-success-shell">
        <div class="shv-container shv-success-container">
            <div class="shv-success-card">
                <!-- Sweeping Top Decorative Crimson Curve -->
                <svg class="shv-success-top-wave" viewBox="0 0 600 72" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0,0 L600,0 L600,28 C440,70 250,4 0,48 Z" fill="#EF233C" opacity="0.22" />
                    <path d="M0,0 L210,0 C115,18 55,22 0,38 Z" fill="#DC2626" />
                    <path d="M440,0 L600,0 L600,20 C540,14 490,8 440,0 Z" fill="#B91C1C" opacity="0.7" />
                </svg>

                <div class="shv-success-body">
                    <!-- Parcel Box + Green Checkmark Celebration Graphic -->
                    <div class="shv-success-graphic" aria-hidden="true">
                        <svg viewBox="0 0 220 130" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <!-- Celebration confetti rays -->
                            <path d="M56 30 L68 42" stroke="#16A34A" stroke-width="4" stroke-linecap="round" />
                            <path d="M78 16 L84 32" stroke="#22C55E" stroke-width="3.5" stroke-linecap="round" />
                            <path d="M164 30 L152 42" stroke="#16A34A" stroke-width="4" stroke-linecap="round" />
                            <path d="M142 16 L136 32" stroke="#22C55E" stroke-width="3.5" stroke-linecap="round" />
                            <path d="M38 66 L52 72" stroke="#EF233C" stroke-width="3" stroke-linecap="round" />
                            <path d="M40 84 L54 84" stroke="#FACC15" stroke-width="3" stroke-linecap="round" />
                            <path d="M182 66 L168 72" stroke="#FACC15" stroke-width="3" stroke-linecap="round" />
                            <path d="M180 84 L166 84" stroke="#EF233C" stroke-width="3" stroke-linecap="round" />

                            <!-- Back open flaps of shipping box -->
                            <path d="M74 52 L110 38 L146 52 L110 66 Z" fill="#B4763E" />
                            <path d="M74 52 L56 42 L94 30 L110 38 Z" fill="#E8B982" />
                            <path d="M146 52 L164 42 L126 30 L110 38 Z" fill="#F0C794" />

                            <!-- Green circular check badge rising inside box -->
                            <circle cx="110" cy="40" r="24" fill="#22C55E" stroke="#16A34A" stroke-width="2" />
                            <circle cx="110" cy="40" r="20" fill="url(#shvSuccGreen)" />
                            <path d="M99 40 L107 48 L122 32" stroke="#FFFFFF" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" />

                            <!-- Front box faces -->
                            <path d="M74 54 L110 66 L110 116 L74 102 Z" fill="#DF9E5D" />
                            <path d="M110 66 L146 54 L146 102 L110 116 Z" fill="#F3BA78" />
                            <!-- Side flaps -->
                            <path d="M74 54 L54 64 L88 76 L110 66 Z" fill="#EBB57A" />
                            <path d="M146 54 L166 64 L132 76 L110 66 Z" fill="#F7CFA0" />
                            <!-- Red ribbon bookmark tag on left face -->
                            <path d="M84 58 L97 62 L97 92 L90 86 L84 92 Z" fill="#DC2626" />
                            <!-- Brand wordmark on box front -->
                            <text x="128" y="92" fill="#B91C1C" font-family="Arial, sans-serif" font-size="8.5" font-weight="900" text-anchor="middle" transform="skewY(-18) translate(0,42)">SHIVAM'S</text>

                            <defs>
                                <linearGradient id="shvSuccGreen" x1="90" y1="20" x2="130" y2="60" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#4ADE80" />
                                    <stop offset="100%" stop-color="#16A34A" />
                                </linearGradient>
                            </defs>
                        </svg>
                    </div>

                    <!-- Bold Success Heading -->
                    <h1 class="shv-success-title">
                        Order Submitted
                        <span class="shv-success-accent">
                            Successfully!
                            <svg class="shv-success-swoosh" viewBox="0 0 210 12" fill="none" aria-hidden="true">
                                <path d="M4 9 C 68 2, 142 2, 206 7" stroke="#DC2626" stroke-width="4" stroke-linecap="round" />
                            </svg>
                        </span>
                    </h1>

                    <p class="shv-success-sub">
                        Thank you! Your order has been received and is being processed.
                    </p>

                    <!-- Order Reference Blush Box -->
                    <div class="shv-success-ref-box">
                        <span class="shv-success-ref-icon" aria-hidden="true">
                            <i class="fas fa-shopping-bag"></i>
                        </span>
                        <div class="shv-success-ref-text">
                            <span class="shv-success-ref-label">Order Reference</span>
                            <strong class="shv-success-ref-num tabular-nums">{{ $order->order_number }}</strong>
                        </div>
                    </div>

                    <!-- 3 Action Pill Buttons -->
                    <div class="shv-success-actions">
                        <a href="{{ route('orders.pdf', $order->order_number) }}" class="shv-success-btn-primary">
                            <i class="fas fa-file-pdf"></i>
                            <span>Download Order PDF</span>
                        </a>
                        <a href="{{ route('account.orders.show', $order) }}" class="shv-success-btn-outline-red">
                            <i class="fas fa-list-alt"></i>
                            <span>View Order Details</span>
                        </a>
                        <a href="{{ route('products.index') }}" class="shv-success-btn-light">
                            <i class="fas fa-sync-alt"></i>
                            <span>Continue Browsing</span>
                        </a>
                    </div>

                    <!-- Customer Summary Card -->
                    <div class="shv-success-meta-card">
                        <div class="shv-success-meta-row">
                            <span class="shv-success-meta-lbl"><i class="fas fa-user text-danger"></i> Customer:</span>
                            <strong class="shv-success-meta-val">{{ $order->customer_name }}{{ $order->shop_name ? ' (' . $order->shop_name . ')' : '' }}</strong>
                        </div>
                        <div class="shv-success-meta-row">
                            <span class="shv-success-meta-lbl"><i class="fas fa-phone-alt text-danger"></i> Mobile:</span>
                            <strong class="shv-success-meta-val tabular-nums">{{ $order->mobile }}</strong>
                        </div>
                        <div class="shv-success-meta-row">
                            <span class="shv-success-meta-lbl"><i class="fas fa-map-marker-alt text-danger"></i> Delivery Address:</span>
                            <strong class="shv-success-meta-val">{{ $fullAddress ?: 'Not specified' }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Sweeping Crimson Curve -->
        <svg class="shv-success-bottom-wave" viewBox="0 0 1200 44" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,26 C310,46 740,0 1200,24 L1200,44 L0,44 Z" fill="#DC2626" opacity="0.9" />
            <path d="M0,34 C420,12 840,42 1200,28 L1200,44 L0,44 Z" fill="#B91C1C" opacity="0.7" />
        </svg>
    </div>
@endsection
