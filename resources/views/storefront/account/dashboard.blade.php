@extends('layouts.storefront')

@section('title', 'My Account — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
@php
    $sectionsNav = [
        'overview' => ['label' => 'Overview', 'icon' => 'fa-th-large', 'url' => route('account.dashboard')],
        'orders' => ['label' => 'My Orders ('.$orderStats['total_orders'].')', 'icon' => 'fa-receipt', 'url' => route('account.section', 'orders')],
        'profile' => ['label' => 'Profile', 'icon' => 'fa-user', 'url' => route('account.section', 'profile')],
        'price-access' => ['label' => 'Price Access', 'icon' => 'fa-tags', 'url' => route('account.section', 'price-access')],
        'security' => ['label' => 'Security', 'icon' => 'fa-key', 'url' => route('account.section', 'security')],
    ];
    $cardIconThemes = ['rose', 'purple', 'blue', 'green', 'amber'];
    $statusFilter = $statusFilter ?? 'all';
@endphp

<div class="shv-container my-3 my-md-4 shv-acct-page">
    <!-- Red Gradient Account Profile Hero Card -->
    <div class="shv-acct-hero-card mb-3">
        <div class="shv-acct-hero-top">
            <div class="shv-acct-avatar">
                @if($user->profile_photo_url)
                    <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" class="shv-acct-avatar-img">
                @else
                    <i class="fas fa-user"></i>
                @endif
            </div>
            <div class="shv-acct-hero-info">
                <div class="shv-acct-name-row">
                    <h1 class="shv-acct-name mb-0">{{ $user->name }}</h1>
                    <span class="shv-acct-type-badge">{{ ucfirst($user->business_type) }}</span>
                    @if($user->hasAnyRestriction())
                        <span class="shv-acct-status-badge is-restricted">
                            <i class="fas fa-exclamation-triangle"></i> Restricted
                        </span>
                    @else
                        <span class="shv-acct-status-badge is-active">
                            <i class="fas fa-check-circle"></i> Active Account
                        </span>
                    @endif
                </div>

                @if($user->shop_name || $user->mobile)
                    <div class="shv-acct-meta-line is-strong">
                        @if($user->shop_name)<span>{{ $user->shop_name }}</span>@endif
                        @if($user->shop_name && $user->mobile)<span>&bull;</span>@endif
                        @if($user->mobile)<span>{{ $user->mobile }}</span>@endif
                    </div>
                @endif

                @if($user->email)
                    <div class="shv-acct-meta-line">
                        <i class="far fa-envelope"></i>
                        <span>{{ $user->email }}</span>
                    </div>
                @endif

                <div class="shv-acct-meta-line">
                    <i class="far fa-calendar"></i>
                    <span>Member since {{ $user->created_at?->format('M Y') }}</span>
                </div>
            </div>
        </div>

        <div class="shv-acct-hero-actions">
            <a href="{{ route('products.index') }}" class="shv-acct-hero-btn">
                <i class="fas fa-layer-group text-danger"></i>
                <span>Browse Catalog</span>
            </a>
            <form action="{{ route('logout') }}" method="POST" class="d-flex m-0">
                @csrf
                <button type="submit" class="shv-acct-hero-btn w-100">
                    <i class="fas fa-sign-out-alt text-danger"></i>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Active Restriction Notice (Only when restricted) -->
    @if($user->hasAnyRestriction())
        <div class="alert alert-danger border-0 shadow-sm mb-3" style="border-radius: 14px;">
            <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap: 10px;">
                <div>
                    <div class="font-weight-bold mb-1">
                        <i class="fas fa-ban mr-1"></i> Account Restriction Notice:
                        {{ implode(' • ', $user->activeRestrictionLabels()) }}
                    </div>
                    <div class="small">
                        @if(!empty($user->block_reason))
                            <strong>Reason:</strong> {{ $user->block_reason }}
                        @else
                            One or more actions on your account are currently restricted by Admin.
                        @endif
                    </div>
                </div>
                @if(!empty($siteSettings['whatsapp_number']))
                    @php
                        $supportWa = 'https://wa.me/'.preg_replace('/\D+/', '', (string) $siteSettings['whatsapp_number']);
                    @endphp
                    <a href="{{ $supportWa }}" target="_blank" rel="noopener" class="btn btn-sm btn-light font-weight-bold text-danger rounded-pill">
                        <i class="fab fa-whatsapp mr-1"></i> Contact Support
                    </a>
                @endif
            </div>
        </div>
    @endif

    <!-- Mobile Pill Navigation Tabs -->
    <div class="shv-acct-tabs-scroll d-lg-none mb-3">
        <div class="shv-acct-tabs-row">
            @foreach($sectionsNav as $secKey => $sec)
                <a href="{{ $sec['url'] }}"
                   class="shv-acct-tab-pill {{ $activeSection === $secKey ? 'is-active' : '' }}">
                    <i class="fas {{ $sec['icon'] }}"></i>
                    <span>{{ $sec['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="row">
        <!-- Desktop Sidebar Navigation -->
        <div class="col-lg-3 d-none d-lg-block">
            <div class="shv-acct-card" style="position: sticky; top: 88px;">
                <div class="shv-acct-card-head">
                    <span class="shv-acct-head-badge is-red"><i class="fas fa-user-shield"></i></span>
                    <h6 class="font-weight-bold mb-0 text-uppercase small text-muted">My Account</h6>
                </div>
                <div class="p-2 d-flex flex-column" style="gap: 4px;">
                    @foreach($sectionsNav as $secKey => $sec)
                        <a href="{{ $sec['url'] }}"
                           class="shv-acct-side-link {{ $activeSection === $secKey ? 'is-active' : '' }}">
                            <span class="d-flex align-items-center" style="gap: 9px;">
                                <i class="fas {{ $sec['icon'] }}"></i>
                                <span>{{ $sec['label'] }}</span>
                            </span>
                            <i class="fas fa-chevron-right small"></i>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Active Section Content -->
        <div class="col-lg-9">
            @if($activeSection === 'overview')
                <!-- Section: Overview Summary -->
                <div class="shv-acct-section-head mb-3">
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <span class="shv-acct-head-badge is-red"><i class="fas fa-th-large"></i></span>
                        <div>
                            <h2 class="shv-acct-section-title mb-0">Account Overview</h2>
                            <div class="small text-muted">Quick snapshot of orders, pricing &amp; business profile</div>
                        </div>
                    </div>
                </div>

                <div class="shv-acct-kpi-grid is-four mb-3">
                    <a href="{{ route('account.section', 'orders') }}" class="shv-acct-kpi-tile is-pink">
                        <span class="shv-acct-kpi-icon"><i class="fas fa-shopping-cart"></i></span>
                        <div class="shv-acct-kpi-val">{{ $orderStats['total_orders'] }}</div>
                        <div class="shv-acct-kpi-lbl">Total Orders</div>
                    </a>
                    <a href="{{ route('account.section', 'orders') }}" class="shv-acct-kpi-tile is-blue">
                        <span class="shv-acct-kpi-icon"><i class="fas fa-clock"></i></span>
                        <div class="shv-acct-kpi-val">{{ $orderStats['pending_orders'] }}</div>
                        <div class="shv-acct-kpi-lbl">Open Orders</div>
                    </a>
                    <a href="{{ route('account.section', 'price-access') }}" class="shv-acct-kpi-tile is-green">
                        <span class="shv-acct-kpi-icon"><i class="fas fa-tags"></i></span>
                        <div class="shv-acct-kpi-val is-text {{ $user->isPriceBlocked() ? 'text-danger' : ($canViewPrices ? 'text-success' : 'text-secondary') }}">
                            @if($user->isPriceBlocked())
                                Price Viewing Blocked
                            @elseif($canViewPrices)
                                Price Access Enabled
                            @else
                                Pending Approval
                            @endif
                        </div>
                        <div class="shv-acct-kpi-lbl">Price Access</div>
                    </a>
                    <a href="{{ route('account.section', 'price-access') }}" class="shv-acct-kpi-tile is-purple">
                        <span class="shv-acct-kpi-icon"><i class="fas fa-shield-alt"></i></span>
                        <div class="shv-acct-kpi-val is-text {{ $user->isOrderBlocked() ? 'text-danger' : 'text-success' }}">
                            {{ $user->isOrderBlocked() ? 'Blocked' : 'Allowed' }}
                        </div>
                        <div class="shv-acct-kpi-lbl">Ordering Status</div>
                    </a>
                </div>

                <!-- Business Snapshot Card -->
                <div class="shv-acct-card mb-3">
                    <div class="shv-acct-card-head justify-content-between">
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            <span class="shv-acct-head-badge is-red"><i class="fas fa-store"></i></span>
                            <h5 class="font-weight-bold mb-0">Registered Business Summary</h5>
                        </div>
                        <a href="{{ route('account.section', 'profile') }}" class="shv-acct-pill-btn-sm">
                            Edit Profile <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    <div class="p-3">
                        <div class="shv-acct-info-grid">
                            <div class="shv-acct-info-tile">
                                <span class="text-muted small">Shop / Firm</span>
                                <strong>{{ $user->shop_name ?: 'Not set' }}</strong>
                            </div>
                            <div class="shv-acct-info-tile">
                                <span class="text-muted small">Business Type</span>
                                <strong>{{ ucfirst($user->business_type) }}</strong>
                            </div>
                            <div class="shv-acct-info-tile">
                                <span class="text-muted small">GSTIN</span>
                                <strong>{{ $user->gst_number ?: 'Not provided' }}</strong>
                            </div>
                            <div class="shv-acct-info-tile">
                                <span class="text-muted small">Contact</span>
                                <strong>{{ $user->mobile ?: $user->email }}</strong>
                            </div>
                            <div class="shv-acct-info-tile is-wide">
                                <span class="text-muted small">Delivery City</span>
                                <strong>{{ collect([$user->city, $user->state, $user->pincode])->filter()->implode(', ') ?: 'Address not updated' }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Latest Orders Preview -->
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <i class="fas fa-list text-danger"></i>
                        <h5 class="font-weight-bold mb-0">Latest Orders</h5>
                    </div>
                    <a href="{{ route('account.section', 'orders') }}" class="small font-weight-bold text-danger">
                        View All Orders &rarr;
                    </a>
                </div>

                @if($recentOrders->isEmpty())
                    <div class="shv-acct-card p-4 text-center text-muted small">
                        No orders placed yet. <a href="{{ route('products.index') }}" class="text-danger font-weight-bold">Browse Products</a>
                    </div>
                @else
                    <div class="shv-acct-orders-stack">
                        @foreach($recentOrders as $idx => $order)
                            @php
                                $theme = $cardIconThemes[$idx % count($cardIconThemes)];
                                $isDone = in_array(strtolower((string) $order->status), ['completed', 'delivered'], true);
                            @endphp
                            <a href="{{ route('account.orders.show', $order) }}" class="shv-acct-order-card">
                                <span class="shv-acct-order-icon is-{{ $theme }}">
                                    <i class="fas fa-cube"></i>
                                </span>
                                <div class="shv-acct-order-mid">
                                    <div class="shv-acct-order-num">{{ $order->order_number }}</div>
                                    <div class="shv-acct-order-meta">
                                        <i class="far fa-calendar"></i>
                                        <span>{{ $order->created_at->format('d M Y, h:i A') }}</span>
                                    </div>
                                    <div class="shv-acct-order-meta">
                                        <i class="fas fa-cube"></i>
                                        <span>{{ number_format((int) $order->total_quantity) }} pcs ({{ $order->items_count }} items)</span>
                                    </div>
                                </div>
                                <div class="shv-acct-order-right">
                                    @if(!$order->price_authorized)
                                        <span class="shv-acct-order-badge is-pending">
                                            <i class="far fa-clock"></i> Quote Pending
                                        </span>
                                    @elseif($isDone)
                                        <span class="shv-acct-order-badge is-completed">
                                            <i class="fas fa-check"></i> {{ $order->status }}
                                        </span>
                                    @else
                                        <span class="shv-acct-order-badge is-status">{{ $order->status }}</span>
                                    @endif
                                    @if($order->price_authorized)
                                        <div class="shv-acct-order-amt">{{ $currencySymbol }}{{ number_format((float) $order->total_amount, 0) }}</div>
                                    @endif
                                </div>
                                <i class="fas fa-chevron-right shv-acct-order-chevron"></i>
                            </a>
                        @endforeach
                    </div>
                @endif

            @elseif($activeSection === 'orders')
                <!-- Section: My Orders & Invoices -->
                <div class="shv-acct-section-head mb-3">
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <span class="shv-acct-head-badge is-red"><i class="fas fa-shopping-bag"></i></span>
                        <div>
                            <h2 class="shv-acct-section-title mb-0">My Orders &amp; Invoices</h2>
                            <div class="small text-muted">Total {{ $orderStats['total_orders'] }} order(s) placed with your account</div>
                        </div>
                    </div>
                    @if(!$user->isOrderBlocked())
                        <a href="{{ route('products.index') }}" class="shv-acct-new-order-btn">
                            <i class="fas fa-plus"></i> New Order
                        </a>
                    @endif
                </div>

                <!-- 3 Pastel KPI Cards -->
                <div class="shv-acct-kpi-grid mb-3">
                    <div class="shv-acct-kpi-tile is-pink">
                        <span class="shv-acct-kpi-icon"><i class="fas fa-shopping-cart"></i></span>
                        <div class="shv-acct-kpi-val">{{ number_format((int) $orderStats['total_orders']) }}</div>
                        <div class="shv-acct-kpi-lbl">Total Orders</div>
                    </div>
                    <div class="shv-acct-kpi-tile is-blue">
                        <span class="shv-acct-kpi-icon"><i class="fas fa-cube"></i></span>
                        <div class="shv-acct-kpi-val">{{ number_format((int) ($orderStats['total_quantity'] ?? 0)) }}</div>
                        <div class="shv-acct-kpi-lbl">Total Quantity</div>
                    </div>
                    <div class="shv-acct-kpi-tile is-green">
                        <span class="shv-acct-kpi-icon"><span style="font-weight: 900;">{{ $currencySymbol }}</span></span>
                        <div class="shv-acct-kpi-val is-amount">{{ $currencySymbol }}{{ number_format((float) $orderStats['authorized_total'], 0) }}</div>
                        <div class="shv-acct-kpi-lbl">Total Amount</div>
                    </div>
                </div>

                <!-- Orders List Header + Status Filter -->
                <div class="d-flex justify-content-between align-items-center mb-2" style="gap: 10px;">
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <i class="fas fa-list text-danger"></i>
                        <h5 class="font-weight-bold mb-0">Orders List</h5>
                    </div>
                    <form id="shvAcctOrderFilterForm" method="GET" action="{{ route('account.section', 'orders') }}" class="m-0">
                        <div class="shv-acct-filter-wrap">
                            <i class="fas fa-filter text-muted"></i>
                            <select id="shvAcctOrderStatusSelect" name="status" class="shv-acct-filter-select" aria-label="Filter orders by status">
                                <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Filter</option>
                                <option value="quote_pending" {{ $statusFilter === 'quote_pending' ? 'selected' : '' }}>Quote Pending</option>
                                <option value="Pending" {{ $statusFilter === 'Pending' ? 'selected' : '' }}>Pending</option>
                                <option value="Confirmed" {{ $statusFilter === 'Confirmed' ? 'selected' : '' }}>Confirmed</option>
                                <option value="Processing" {{ $statusFilter === 'Processing' ? 'selected' : '' }}>Processing</option>
                                <option value="Shipped" {{ $statusFilter === 'Shipped' ? 'selected' : '' }}>Shipped</option>
                                <option value="Delivered" {{ $statusFilter === 'Delivered' ? 'selected' : '' }}>Delivered</option>
                                <option value="Completed" {{ $statusFilter === 'Completed' ? 'selected' : '' }}>Completed</option>
                            </select>
                        </div>
                    </form>
                </div>

                <div id="shvAcctOrdersListWrap">
                    @include('storefront.account.partials.orders-list', [
                        'recentOrders' => $recentOrders,
                        'statusFilter' => $statusFilter,
                        'currencySymbol' => $currencySymbol,
                    ])
                </div>

            @elseif($activeSection === 'price-access')
                <!-- Section: Price Access & Account Permissions -->
                <div class="shv-acct-card mb-3">
                    <div class="shv-acct-card-head">
                        <span class="shv-acct-head-badge is-purple"><i class="fas fa-tags"></i></span>
                        <h5 class="font-weight-bold mb-0">Price Access &amp; Rate Tier</h5>
                    </div>
                    <div class="p-3 p-md-4 d-flex flex-wrap align-items-center justify-content-between" style="gap: 14px;">
                        @if($user->isPriceBlocked())
                            <div>
                                <span class="badge badge-danger px-3 py-2 mb-2 rounded-pill"><i class="fas fa-ban mr-1"></i> Price Viewing Restricted</span>
                                <div class="small text-danger">{{ $user->blockMessage('viewing product prices') }}</div>
                            </div>
                        @elseif($canViewPrices)
                            <div>
                                <span class="badge badge-success px-3 py-2 mb-2 rounded-pill">
                                    <i class="fas fa-check-circle mr-1"></i>
                                    Price Access Enabled
                                    @if(in_array($user->price_tier, ['wp', 'rp', 'both'], true))
                                        ({{ $user->price_tier_label }})
                                    @endif
                                </span>
                                <div class="small text-muted">
                                    You are authorized to view live product rates and itemized totals.
                                    @if($user->price_tier === 'wp')
                                        Showing <strong>Wholesale Price (WP)</strong> only.
                                    @elseif($user->price_tier === 'rp')
                                        Showing <strong>Retail Price (RP)</strong> only.
                                    @elseif($user->price_tier === 'both')
                                        Showing <strong>Wholesale Price</strong> with <strong>Retail Price (RP)</strong> in brackets.
                                    @endif
                                </div>
                            </div>
                            <a href="{{ route('products.index') }}" class="shv-acct-new-order-btn px-4 py-2">Browse &amp; Order Products</a>
                        @else
                            <div class="flex-fill">
                                <span class="badge px-3 py-2 mb-2 text-white rounded-pill" style="background: var(--shv-purple);">
                                    <i class="fas fa-lock mr-1"></i> Price Access Pending Approval
                                </span>
                                <div class="small text-muted">
                                    @if($user->price_access_requested_at)
                                        Request sent on {{ $user->price_access_requested_at->format('d M Y, h:i A') }}. Our admin team will activate your price access shortly.
                                    @else
                                        Request price access from Shivam's Admin to unlock WP / RP rates. You can still browse products and submit quote orders.
                                    @endif
                                </div>
                            </div>
                            <form action="{{ route('account.price-access.request') }}" method="POST" class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                @csrf
                                <input type="text" name="price_access_note" class="form-control form-control-sm shv-acct-input" style="width: 240px;" value="{{ old('price_access_note', $user->price_access_note) }}" placeholder="Optional note for admin...">
                                <button type="submit" class="shv-btn-purple py-2 px-3" style="font-size: 13px;">
                                    {{ $user->price_access_requested_at ? 'Update Request' : 'Request Price Access' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="shv-acct-card">
                    <div class="shv-acct-card-head">
                        <span class="shv-acct-head-badge is-red"><i class="fas fa-shield-alt"></i></span>
                        <h5 class="font-weight-bold mb-0">Account Permissions &amp; Restrictions</h5>
                    </div>
                    <div class="p-3">
                        <div class="shv-acct-info-grid">
                            <div class="shv-acct-info-tile is-row">
                                <span>Login Access</span>
                                <span class="badge rounded-pill px-3 py-1 {{ $user->isLoginBlocked() ? 'badge-danger' : 'badge-success' }}">
                                    {{ $user->isLoginBlocked() ? 'Blocked' : 'Allowed' }}
                                </span>
                            </div>
                            <div class="shv-acct-info-tile is-row">
                                <span>Place New Orders</span>
                                <span class="badge rounded-pill px-3 py-1 {{ $user->isOrderBlocked() ? 'badge-danger' : 'badge-success' }}">
                                    {{ $user->isOrderBlocked() ? 'Blocked' : 'Allowed' }}
                                </span>
                            </div>
                            <div class="shv-acct-info-tile is-row">
                                <span>View Prices</span>
                                <span class="badge rounded-pill px-3 py-1 {{ $user->isPriceBlocked() ? 'badge-danger' : ($canViewPrices ? 'badge-success' : 'badge-secondary') }}">
                                    {{ $user->isPriceBlocked() ? 'Blocked' : ($canViewPrices ? 'Allowed' : 'Pending') }}
                                </span>
                            </div>
                            <div class="shv-acct-info-tile is-row">
                                <span>Profile Edits</span>
                                <span class="badge rounded-pill px-3 py-1 {{ $user->isProfileEditBlocked() ? 'badge-danger' : 'badge-success' }}">
                                    {{ $user->isProfileEditBlocked() ? 'Blocked' : 'Allowed' }}
                                </span>
                            </div>
                            <div class="shv-acct-info-tile is-row">
                                <span>Wholesale Inquiries</span>
                                <span class="badge rounded-pill px-3 py-1 {{ $user->isInquiryBlocked() ? 'badge-danger' : 'badge-success' }}">
                                    {{ $user->isInquiryBlocked() ? 'Blocked' : 'Allowed' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

            @elseif($activeSection === 'profile')
                <!-- Section: Business, GST & Delivery Profile -->
                <div class="shv-acct-card">
                    <div class="shv-acct-card-head justify-content-between">
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            <span class="shv-acct-head-badge is-red"><i class="fas fa-store"></i></span>
                            <h5 class="font-weight-bold mb-0">Business, GST &amp; Delivery Details</h5>
                        </div>
                        @if($user->isProfileEditBlocked())
                            <span class="badge badge-danger rounded-pill px-3">Editing Restricted</span>
                        @endif
                    </div>
                    <div class="p-3 p-md-4">
                        @if($user->isProfileEditBlocked())
                            <div class="alert alert-warning small mb-3" style="border-radius: 12px;">
                                <i class="fas fa-lock mr-1"></i> {{ $user->blockMessage('editing your profile details') }}
                            </div>
                        @endif

                        <form action="{{ route('account.profile.update') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')
                            <fieldset {{ $user->isProfileEditBlocked() ? 'disabled' : '' }}>
                                <!-- Profile Photo Upload Block -->
                                <div class="shv-acct-photo-box mb-3">
                                    <div class="shv-acct-photo-preview-wrap" id="shvProfilePhotoPreviewWrap">
                                        @if($user->profile_photo_url)
                                            <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" id="shvProfilePhotoPreviewImg" class="shv-acct-photo-preview-img">
                                        @else
                                            <i class="fas fa-user" id="shvProfilePhotoFallbackIcon"></i>
                                        @endif
                                    </div>
                                    <div class="flex-fill min-w-0">
                                        <div class="font-weight-bold text-dark" style="font-size: 13.5px;">Profile Photo</div>
                                        <div class="small text-muted mb-2">JPG, PNG, or WEBP up to 2 MB. Shown on your account card &amp; menu.</div>
                                        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                            <label for="shvProfilePhotoInput" class="shv-acct-pill-btn-sm mb-0" style="cursor: pointer;">
                                                <i class="fas fa-camera text-danger"></i>
                                                <span>{{ $user->profile_photo_url ? 'Change Photo' : 'Upload Photo' }}</span>
                                            </label>
                                            <input type="file" name="profile_photo" id="shvProfilePhotoInput" class="d-none" accept="image/jpeg,image/png,image/webp">
                                            @if($user->profile_photo_url)
                                                <label class="small text-danger font-weight-semibold mb-0 d-inline-flex align-items-center" style="gap: 5px; cursor: pointer;">
                                                    <input type="checkbox" name="remove_profile_photo" value="1">
                                                    <span>Remove Photo</span>
                                                </label>
                                            @endif
                                        </div>
                                        @error('profile_photo')
                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label class="small font-weight-bold text-muted">Full Name *</label>
                                        <input type="text" name="name" class="form-control form-control-sm shv-acct-input" required value="{{ old('name', $user->name) }}">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label class="small font-weight-bold text-muted">Shop / Firm Name</label>
                                        <input type="text" name="shop_name" class="form-control form-control-sm shv-acct-input" value="{{ old('shop_name', $user->shop_name) }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold text-muted">Mobile Number</label>
                                        <input type="text" name="mobile" class="form-control form-control-sm shv-acct-input" value="{{ old('mobile', $user->mobile) }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold text-muted">Email Address</label>
                                        <input type="email" name="email" class="form-control form-control-sm shv-acct-input" value="{{ old('email', $user->email) }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold text-muted">Business Type</label>
                                        <select name="business_type" class="form-control form-control-sm shv-acct-input">
                                            <option value="retailer" {{ $user->business_type === 'retailer' ? 'selected' : '' }}>Retailer</option>
                                            <option value="wholesaler" {{ $user->business_type === 'wholesaler' ? 'selected' : '' }}>Wholesaler</option>
                                            <option value="individual" {{ $user->business_type === 'individual' ? 'selected' : '' }}>Individual</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold text-muted">GST Number (GSTIN)</label>
                                        <input type="text" name="gst_number" class="form-control form-control-sm shv-acct-input" value="{{ old('gst_number', $user->gst_number) }}">
                                    </div>
                                    <div class="col-md-8 form-group">
                                        <label class="small font-weight-bold text-muted">Shop / Delivery Address</label>
                                        <input type="text" name="address" class="form-control form-control-sm shv-acct-input" value="{{ old('address', $user->address) }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold text-muted">City</label>
                                        <input type="text" name="city" class="form-control form-control-sm shv-acct-input" value="{{ old('city', $user->city) }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold text-muted">State</label>
                                        <input type="text" name="state" class="form-control form-control-sm shv-acct-input" value="{{ old('state', $user->state) }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold text-muted">Pincode</label>
                                        <input type="text" name="pincode" class="form-control form-control-sm shv-acct-input" value="{{ old('pincode', $user->pincode) }}">
                                    </div>
                                </div>
                                <button type="submit" class="shv-acct-new-order-btn px-4 py-2 mt-1">
                                    <i class="fas fa-save"></i> Save Business &amp; Delivery Profile
                                </button>
                            </fieldset>
                        </form>
                    </div>
                </div>

            @elseif($activeSection === 'security')
                <!-- Section: Security & Password -->
                <div class="shv-acct-card">
                    <div class="shv-acct-card-head justify-content-between">
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            <span class="shv-acct-head-badge is-red"><i class="fas fa-key"></i></span>
                            <h5 class="font-weight-bold mb-0">Security &amp; Password</h5>
                        </div>
                        @if($user->isProfileEditBlocked())
                            <span class="badge badge-danger rounded-pill px-3">Locked by Admin</span>
                        @endif
                    </div>
                    <div class="p-3 p-md-4">
                        @if($user->isProfileEditBlocked())
                            <div class="alert alert-warning small mb-3" style="border-radius: 12px;">
                                <i class="fas fa-lock mr-1"></i> {{ $user->blockMessage('changing your password') }}
                            </div>
                        @endif
                        <form action="{{ route('account.password.update') }}" method="POST">
                            @csrf
                            @method('PUT')
                            <fieldset {{ $user->isProfileEditBlocked() ? 'disabled' : '' }}>
                                <div class="row">
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold text-muted">Current Password</label>
                                        <input type="password" name="current_password" class="form-control form-control-sm shv-acct-input" required>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold text-muted">New Password</label>
                                        <input type="password" name="password" class="form-control form-control-sm shv-acct-input" required>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold text-muted">Confirm New Password</label>
                                        <input type="password" name="password_confirmation" class="form-control form-control-sm shv-acct-input" required>
                                    </div>
                                </div>
                                <button type="submit" class="shv-acct-new-order-btn px-4 py-2">
                                    <i class="fas fa-lock"></i> Update Password
                                </button>
                            </fieldset>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Live AJAX Orders Status Filter + Pagination (never reloads full page)
    const filterForm = document.getElementById('shvAcctOrderFilterForm');
    const filterSelect = document.getElementById('shvAcctOrderStatusSelect');
    const ordersWrap = document.getElementById('shvAcctOrdersListWrap');

    async function loadFilteredOrders(urlString) {
        if (!ordersWrap || !urlString) return;
        ordersWrap.style.opacity = '0.55';
        try {
            const url = new URL(urlString, window.location.origin);
            url.searchParams.set('ajax', '1');
            const res = await fetch(url.pathname + url.search, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });
            if (!res.ok) {
                window.location.href = urlString;
                return;
            }
            const data = await res.json();
            if (typeof data.html === 'string') {
                ordersWrap.innerHTML = data.html;
                const cleanUrl = new URL(urlString, window.location.origin);
                cleanUrl.searchParams.delete('ajax');
                window.history.replaceState({}, '', cleanUrl.pathname + cleanUrl.search);
            }
        } catch (err) {
            window.location.href = urlString;
        } finally {
            ordersWrap.style.opacity = '1';
        }
    }

    if (filterSelect && filterForm) {
        filterSelect.addEventListener('change', function () {
            const targetUrl = new URL(filterForm.action, window.location.origin);
            if (filterSelect.value && filterSelect.value !== 'all') {
                targetUrl.searchParams.set('status', filterSelect.value);
            } else {
                targetUrl.searchParams.delete('status');
            }
            loadFilteredOrders(targetUrl.toString());
        });

        filterForm.addEventListener('submit', function (e) {
            e.preventDefault();
            filterSelect.dispatchEvent(new Event('change'));
        });
    }

    if (ordersWrap) {
        ordersWrap.addEventListener('click', function (e) {
            const resetLink = e.target.closest('.js-shv-reset-order-filter');
            if (resetLink) {
                e.preventDefault();
                if (filterSelect) filterSelect.value = 'all';
                loadFilteredOrders(resetLink.getAttribute('href'));
                return;
            }
            const pageLink = e.target.closest('.js-shv-orders-pagination a.shv-page-link');
            if (pageLink) {
                e.preventDefault();
                loadFilteredOrders(pageLink.getAttribute('href'));
            }
        });
    }

    // 2. Instant Profile Photo Preview before Submit
    const photoInput = document.getElementById('shvProfilePhotoInput');
    const previewWrap = document.getElementById('shvProfilePhotoPreviewWrap');
    if (photoInput && previewWrap) {
        photoInput.addEventListener('change', function () {
            const file = photoInput.files && photoInput.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (ev) {
                previewWrap.innerHTML = '';
                const img = document.createElement('img');
                img.src = ev.target.result;
                img.alt = 'Profile Photo Preview';
                img.className = 'shv-acct-photo-preview-img';
                previewWrap.appendChild(img);
            };
            reader.readAsDataURL(file);
        });
    }
});
</script>
@endpush
