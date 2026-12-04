@extends('layouts.storefront')

@section('title', 'My Account — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
@php
    $sectionsNav = [
        'overview' => ['label' => 'Overview', 'icon' => 'fa-th-large', 'url' => route('account.dashboard')],
        'orders' => ['label' => 'My Orders ('.$orderStats['total_orders'].')', 'icon' => 'fa-receipt', 'url' => route('account.section', 'orders')],
        'price-access' => ['label' => 'Price Access & Permissions', 'icon' => 'fa-tags', 'url' => route('account.section', 'price-access')],
        'profile' => ['label' => 'Business & Delivery Profile', 'icon' => 'fa-store', 'url' => route('account.section', 'profile')],
        'security' => ['label' => 'Security & Password', 'icon' => 'fa-key', 'url' => route('account.section', 'security')],
    ];
@endphp

<div class="shv-container my-4">
    <!-- Compact Account Header -->
    <div class="card border-0 shadow-sm mb-3" style="border-radius: 16px;">
        <div class="card-body p-3 p-md-4 d-flex flex-wrap justify-content-between align-items-center" style="gap: 12px;">
            <div>
                <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 8px;">
                    <h1 class="h5 font-weight-bold mb-0">{{ $user->name }}</h1>
                    <span class="badge badge-secondary px-2 py-1">{{ ucfirst($user->business_type) }}</span>
                    @if($user->hasAnyRestriction())
                        <span class="badge badge-danger px-2 py-1"><i class="fas fa-exclamation-triangle mr-1"></i> Restricted</span>
                    @else
                        <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i> Active Account</span>
                    @endif
                </div>
                <div class="small text-muted">
                    @if($user->shop_name)<strong>{{ $user->shop_name }}</strong> &bull; @endif
                    @if($user->mobile){{ $user->mobile }} &bull; @endif
                    @if($user->email){{ $user->email }} &bull; @endif
                    Member since {{ $user->created_at?->format('M Y') }}
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                <a href="{{ route('products.index') }}" class="shv-btn-red py-2 px-3" style="font-size: 13px;">
                    <i class="fas fa-box-open mr-1"></i> Browse Catalog
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                        <i class="fas fa-sign-out-alt mr-1"></i> Logout
                    </button>
                </form>
            </div>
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
                    <a href="{{ $supportWa }}" target="_blank" rel="noopener" class="btn btn-sm btn-light font-weight-bold text-danger">
                        <i class="fab fa-whatsapp mr-1"></i> Contact Support
                    </a>
                @endif
            </div>
        </div>
    @endif

    <!-- Mobile Section Tabs -->
    <div class="d-lg-none mb-3" style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
        <div class="d-flex pb-1" style="gap: 8px; width: max-content;">
            @foreach($sectionsNav as $secKey => $sec)
                <a href="{{ $sec['url'] }}"
                   class="btn btn-sm rounded-pill font-weight-bold px-3 {{ $activeSection === $secKey ? 'btn-danger text-white' : 'btn-white bg-white border text-dark' }}">
                    <i class="fas {{ $sec['icon'] }} mr-1"></i> {{ $sec['label'] }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="row">
        <!-- Desktop Sidebar Navigation -->
        <div class="col-lg-3 d-none d-lg-block">
            <div class="card border-0 shadow-sm" style="border-radius: 16px; position: sticky; top: 88px;">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="font-weight-bold mb-0 text-uppercase small text-muted">My Account</h6>
                </div>
                <div class="list-group list-group-flush small">
                    @foreach($sectionsNav as $secKey => $sec)
                        <a href="{{ $sec['url'] }}"
                           class="list-group-item list-group-item-action font-weight-bold d-flex align-items-center justify-content-between {{ $activeSection === $secKey ? 'bg-light text-danger' : 'text-dark' }}"
                           style="{{ $activeSection === $secKey ? 'border-left: 3px solid var(--shv-red);' : '' }}">
                            <span><i class="fas {{ $sec['icon'] }} mr-2"></i>{{ $sec['label'] }}</span>
                            <i class="fas fa-chevron-right small text-muted"></i>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Active Section Content -->
        <div class="col-lg-9">
            @if($activeSection === 'overview')
                <!-- Section: Overview Summary Only -->
                <div class="row mb-4">
                    <div class="col-6 col-md-3 mb-3 mb-md-0">
                        <a href="{{ route('account.section', 'orders') }}" class="text-decoration-none">
                            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                                <div class="card-body">
                                    <div class="small text-muted text-uppercase font-weight-bold">Total Orders</div>
                                    <div class="h3 font-weight-bold text-dark mt-1 mb-0">{{ $orderStats['total_orders'] }}</div>
                                    <div class="small text-muted">{{ $orderStats['delivered_orders'] }} delivered</div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3 mb-3 mb-md-0">
                        <a href="{{ route('account.section', 'orders') }}" class="text-decoration-none">
                            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                                <div class="card-body">
                                    <div class="small text-muted text-uppercase font-weight-bold">Open Orders</div>
                                    <div class="h3 font-weight-bold text-danger mt-1 mb-0">{{ $orderStats['pending_orders'] }}</div>
                                    <div class="small text-muted">Pending / active</div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="{{ route('account.section', 'price-access') }}" class="text-decoration-none">
                            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                                <div class="card-body">
                                    <div class="small text-muted text-uppercase font-weight-bold">Price Access</div>
                                    <div class="font-weight-bold mt-2 small {{ $user->isPriceBlocked() ? 'text-danger' : ($canViewPrices ? 'text-success' : 'text-secondary') }}">
                                        @if($user->isPriceBlocked())
                                            Price Viewing Blocked
                                        @elseif($canViewPrices)
                                            Price Access Enabled
                                            <div class="text-muted font-weight-normal">{{ $user->price_tier_label }}</div>
                                        @else
                                            Pending Approval
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="{{ route('account.section', 'price-access') }}" class="text-decoration-none">
                            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                                <div class="card-body">
                                    <div class="small text-muted text-uppercase font-weight-bold">Ordering Status</div>
                                    <div class="font-weight-bold mt-2 small {{ $user->isOrderBlocked() ? 'text-danger' : 'text-success' }}">
                                        {{ $user->isOrderBlocked() ? 'New Orders Blocked' : 'Allowed' }}
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Business Snapshot + Latest Orders Preview -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h5 class="font-weight-bold mb-0"><i class="fas fa-store text-danger mr-2"></i>Registered Business Summary</h5>
                        <a href="{{ route('account.section', 'profile') }}" class="btn btn-xs btn-outline-dark">Edit Profile &rarr;</a>
                    </div>
                    <div class="card-body row small">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <div><span class="text-muted">Shop / Firm:</span> <strong>{{ $user->shop_name ?: 'Not set' }}</strong></div>
                            <div><span class="text-muted">Business Type:</span> <strong>{{ ucfirst($user->business_type) }}</strong></div>
                            <div><span class="text-muted">GSTIN:</span> <strong>{{ $user->gst_number ?: 'Not provided' }}</strong></div>
                        </div>
                        <div class="col-md-6">
                            <div><span class="text-muted">Contact:</span> <strong>{{ $user->mobile ?: $user->email }}</strong></div>
                            <div><span class="text-muted">Delivery City:</span> <strong>{{ collect([$user->city, $user->state, $user->pincode])->filter()->implode(', ') ?: 'Address not updated' }}</strong></div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h5 class="font-weight-bold mb-0"><i class="fas fa-receipt text-danger mr-2"></i>Latest Orders</h5>
                        <a href="{{ route('account.section', 'orders') }}" class="small font-weight-bold text-danger">View All Orders &rarr;</a>
                    </div>
                    <div class="card-body p-0">
                        @if($recentOrders->isEmpty())
                            <div class="p-4 text-center text-muted small">No orders placed yet. <a href="{{ route('products.index') }}" class="text-danger font-weight-bold">Browse Products</a></div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 small">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Order #</th>
                                            <th>Date</th>
                                            <th>Qty</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th class="text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($recentOrders as $order)
                                            <tr>
                                                <td class="font-weight-bold"><a href="{{ route('account.orders.show', $order) }}" class="text-danger">{{ $order->order_number }}</a></td>
                                                <td>{{ $order->created_at->format('d M Y') }}</td>
                                                <td>{{ $order->total_quantity }} pcs</td>
                                                <td>{{ $order->price_authorized ? $currencySymbol.number_format((float) $order->total_amount, 2) : 'On Request' }}</td>
                                                <td><span class="badge {{ $order->status_badge_class }}">{{ $order->status }}</span></td>
                                                <td class="text-right">
                                                    <a href="{{ route('account.orders.show', $order) }}" class="btn btn-xs btn-outline-dark">View</a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

            @elseif($activeSection === 'orders')
                <!-- Section: My Orders & Invoices -->
                <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="font-weight-bold mb-0"><i class="fas fa-receipt text-danger mr-2"></i>My Orders &amp; Invoices</h5>
                            <div class="small text-muted">Total {{ $orderStats['total_orders'] }} order(s) placed with your account</div>
                        </div>
                        @if(!$user->isOrderBlocked())
                            <a href="{{ route('products.index') }}" class="shv-btn-red py-1 px-3" style="font-size: 12px;">+ New Order</a>
                        @endif
                    </div>
                    <div class="card-body p-0">
                        @if($recentOrders->isEmpty())
                            <div class="p-5 text-center text-muted small">
                                <i class="fas fa-receipt fa-2x mb-2 d-block text-muted"></i>
                                You haven't placed any orders yet.
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 small">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Order #</th>
                                            <th>Date &amp; Time</th>
                                            <th>Items &amp; Qty</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th class="text-right">Invoice / Details</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($recentOrders as $order)
                                            <tr>
                                                <td class="font-weight-bold">
                                                    <a href="{{ route('account.orders.show', $order) }}" class="text-danger">{{ $order->order_number }}</a>
                                                </td>
                                                <td>{{ $order->created_at->format('d M Y, h:i A') }}</td>
                                                <td>{{ $order->total_quantity }} pcs ({{ $order->items_count }} items)</td>
                                                <td>
                                                    @if($order->price_authorized)
                                                        <strong>{{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}</strong>
                                                    @else
                                                        <span class="text-muted">Quote Pending</span>
                                                    @endif
                                                </td>
                                                <td><span class="badge {{ $order->status_badge_class }}">{{ $order->status }}</span></td>
                                                <td class="text-right text-nowrap">
                                                    <a href="{{ route('account.orders.show', $order) }}" class="btn btn-xs btn-outline-dark">View Details</a>
                                                    <a href="{{ route('account.orders.pdf', $order) }}" class="btn btn-xs btn-outline-danger"><i class="fas fa-file-pdf"></i> PDF</a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if(method_exists($recentOrders, 'hasPages') && $recentOrders->hasPages())
                                <div class="card-footer bg-white d-flex justify-content-end">
                                    {{ $recentOrders->links() }}
                                </div>
                            @endif
                        @endif
                    </div>
                </div>

            @elseif($activeSection === 'price-access')
                <!-- Section: Price Access & Account Permissions -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="font-weight-bold mb-0"><i class="fas fa-tags mr-2" style="color: var(--shv-purple);"></i>Price Access &amp; Rate Tier</h5>
                    </div>
                    <div class="card-body d-flex flex-wrap align-items-center justify-content-between" style="gap: 14px;">
                        @if($user->isPriceBlocked())
                            <div>
                                <span class="badge badge-danger px-3 py-2 mb-2"><i class="fas fa-ban mr-1"></i> Price Viewing Restricted</span>
                                <div class="small text-danger">{{ $user->blockMessage('viewing product prices') }}</div>
                            </div>
                        @elseif($canViewPrices)
                            <div>
                                <span class="badge badge-success px-3 py-2 mb-2">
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
                            <a href="{{ route('products.index') }}" class="shv-btn-red py-2">Browse &amp; Order Products</a>
                        @else
                            <div class="flex-fill">
                                <span class="badge px-3 py-2 mb-2 text-white" style="background: var(--shv-purple);">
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
                                <input type="text" name="price_access_note" class="form-control form-control-sm" style="width: 240px;" value="{{ old('price_access_note', $user->price_access_note) }}" placeholder="Optional note for admin...">
                                <button type="submit" class="shv-btn-purple py-2 px-3" style="font-size: 13px;">
                                    {{ $user->price_access_requested_at ? 'Update Request' : 'Request Price Access' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="font-weight-bold mb-0"><i class="fas fa-shield-alt text-danger mr-2"></i>Account Permissions &amp; Restrictions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row small">
                            <div class="col-md-4 col-6 mb-2">
                                <div class="p-3 bg-light rounded border d-flex justify-content-between align-items-center">
                                    <span>Login Access</span>
                                    <span class="badge {{ $user->isLoginBlocked() ? 'badge-danger' : 'badge-success' }}">
                                        {{ $user->isLoginBlocked() ? 'Blocked' : 'Allowed' }}
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-4 col-6 mb-2">
                                <div class="p-3 bg-light rounded border d-flex justify-content-between align-items-center">
                                    <span>Place New Orders</span>
                                    <span class="badge {{ $user->isOrderBlocked() ? 'badge-danger' : 'badge-success' }}">
                                        {{ $user->isOrderBlocked() ? 'Blocked' : 'Allowed' }}
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-4 col-6 mb-2">
                                <div class="p-3 bg-light rounded border d-flex justify-content-between align-items-center">
                                    <span>View Prices</span>
                                    <span class="badge {{ $user->isPriceBlocked() ? 'badge-danger' : ($canViewPrices ? 'badge-success' : 'badge-secondary') }}">
                                        {{ $user->isPriceBlocked() ? 'Blocked' : ($canViewPrices ? 'Allowed' : 'Pending') }}
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-4 col-6 mb-2 mb-md-0">
                                <div class="p-3 bg-light rounded border d-flex justify-content-between align-items-center">
                                    <span>Profile Edits</span>
                                    <span class="badge {{ $user->isProfileEditBlocked() ? 'badge-danger' : 'badge-success' }}">
                                        {{ $user->isProfileEditBlocked() ? 'Blocked' : 'Allowed' }}
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-4 col-6">
                                <div class="p-3 bg-light rounded border d-flex justify-content-between align-items-center">
                                    <span>Wholesale Inquiries</span>
                                    <span class="badge {{ $user->isInquiryBlocked() ? 'badge-danger' : 'badge-success' }}">
                                        {{ $user->isInquiryBlocked() ? 'Blocked' : 'Allowed' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            @elseif($activeSection === 'profile')
                <!-- Section: Business, GST & Delivery Profile -->
                <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h5 class="font-weight-bold mb-0"><i class="fas fa-store text-danger mr-2"></i>Business, GST &amp; Delivery Details</h5>
                        @if($user->isProfileEditBlocked())
                            <span class="badge badge-danger">Editing Restricted</span>
                        @endif
                    </div>
                    <div class="card-body">
                        @if($user->isProfileEditBlocked())
                            <div class="alert alert-warning small mb-3">
                                <i class="fas fa-lock mr-1"></i> {{ $user->blockMessage('editing your profile details') }}
                            </div>
                        @endif

                        <form action="{{ route('account.profile.update') }}" method="POST">
                            @csrf
                            @method('PUT')
                            <fieldset {{ $user->isProfileEditBlocked() ? 'disabled' : '' }}>
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label class="small font-weight-bold">Full Name *</label>
                                        <input type="text" name="name" class="form-control form-control-sm" required value="{{ old('name', $user->name) }}">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label class="small font-weight-bold">Shop / Firm Name</label>
                                        <input type="text" name="shop_name" class="form-control form-control-sm" value="{{ old('shop_name', $user->shop_name) }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold">Mobile Number</label>
                                        <input type="text" name="mobile" class="form-control form-control-sm" value="{{ old('mobile', $user->mobile) }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold">Email Address</label>
                                        <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email', $user->email) }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold">Business Type</label>
                                        <select name="business_type" class="form-control form-control-sm">
                                            <option value="retailer" {{ $user->business_type === 'retailer' ? 'selected' : '' }}>Retailer</option>
                                            <option value="wholesaler" {{ $user->business_type === 'wholesaler' ? 'selected' : '' }}>Wholesaler</option>
                                            <option value="individual" {{ $user->business_type === 'individual' ? 'selected' : '' }}>Individual</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold">GST Number (GSTIN)</label>
                                        <input type="text" name="gst_number" class="form-control form-control-sm" value="{{ old('gst_number', $user->gst_number) }}">
                                    </div>
                                    <div class="col-md-8 form-group">
                                        <label class="small font-weight-bold">Shop / Delivery Address</label>
                                        <input type="text" name="address" class="form-control form-control-sm" value="{{ old('address', $user->address) }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold">City</label>
                                        <input type="text" name="city" class="form-control form-control-sm" value="{{ old('city', $user->city) }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold">State</label>
                                        <input type="text" name="state" class="form-control form-control-sm" value="{{ old('state', $user->state) }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold">Pincode</label>
                                        <input type="text" name="pincode" class="form-control form-control-sm" value="{{ old('pincode', $user->pincode) }}">
                                    </div>
                                </div>
                                <button type="submit" class="shv-btn-red py-2 px-4" style="font-size: 13px;">
                                    <i class="fas fa-save mr-1"></i> Save Business &amp; Delivery Profile
                                </button>
                            </fieldset>
                        </form>
                    </div>
                </div>

            @elseif($activeSection === 'security')
                <!-- Section: Security & Password -->
                <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h5 class="font-weight-bold mb-0"><i class="fas fa-key text-danger mr-2"></i>Security &amp; Password</h5>
                        @if($user->isProfileEditBlocked())
                            <span class="badge badge-danger">Locked by Admin</span>
                        @endif
                    </div>
                    <div class="card-body">
                        @if($user->isProfileEditBlocked())
                            <div class="alert alert-warning small mb-3">
                                <i class="fas fa-lock mr-1"></i> {{ $user->blockMessage('changing your password') }}
                            </div>
                        @endif
                        <form action="{{ route('account.password.update') }}" method="POST">
                            @csrf
                            @method('PUT')
                            <fieldset {{ $user->isProfileEditBlocked() ? 'disabled' : '' }}>
                                <div class="row">
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold">Current Password</label>
                                        <input type="password" name="current_password" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold">New Password</label>
                                        <input type="password" name="password" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold">Confirm New Password</label>
                                        <input type="password" name="password_confirmation" class="form-control form-control-sm" required>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-dark btn-sm rounded-pill px-4">Update Password</button>
                            </fieldset>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
