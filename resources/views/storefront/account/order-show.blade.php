@extends('layouts.storefront')

@section('title', 'Order '.$order->order_number.' — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
@php
    $anyVisiblePrices = $order->price_authorized || $order->items->contains(fn ($i) => (bool) $i->price_visible);
    $isDone = in_array(strtolower((string) $order->status), ['completed', 'delivered'], true);
    $itemIconThemes = ['rose', 'purple', 'blue', 'green', 'amber'];
@endphp

<div class="shv-container my-3 my-md-4 shv-acct-page">
    <div class="mb-3">
        <a href="{{ route('account.section', 'orders') }}" class="shv-acct-pill-btn-sm">
            <i class="fas fa-arrow-left text-danger"></i>
            <span>Back to My Orders</span>
        </a>
    </div>

    <!-- Red Gradient Order Hero Card -->
    <div class="shv-acct-hero-card mb-3">
        <div class="shv-acct-hero-top">
            <div class="shv-acct-avatar">
                <i class="fas fa-receipt"></i>
            </div>
            <div class="shv-acct-hero-info">
                <div class="shv-acct-name-row">
                    <h1 class="shv-acct-name mb-0">{{ $order->order_number }}</h1>
                    @if(!$order->price_authorized)
                        <span class="shv-acct-status-badge" style="background: #FEF3C7; color: #B45309;">
                            <i class="far fa-clock"></i> Quote Pending
                        </span>
                    @elseif($isDone)
                        <span class="shv-acct-status-badge is-active">
                            <i class="fas fa-check-circle"></i> {{ $order->status }}
                        </span>
                    @else
                        <span class="shv-acct-status-badge" style="background: rgba(255,255,255,0.22); color: #fff;">
                            {{ $order->status }}
                        </span>
                    @endif
                </div>

                @if($order->shop_name || $order->customer_name)
                    <div class="shv-acct-meta-line is-strong">
                        <span>{{ $order->customer_name }}</span>
                        @if($order->shop_name)<span>&bull; {{ $order->shop_name }}</span>@endif
                    </div>
                @endif

                <div class="shv-acct-meta-line">
                    <i class="far fa-calendar"></i>
                    <span>Placed on {{ $order->created_at->format('d M Y, h:i A') }}</span>
                </div>

                <div class="shv-acct-meta-line">
                    <i class="fas fa-cube"></i>
                    <span>{{ $order->total_items }} items &bull; {{ number_format((int) $order->total_quantity) }} pcs</span>
                </div>
            </div>
        </div>

        <div class="shv-acct-hero-actions">
            <a href="{{ route('account.orders.pdf', $order) }}" class="shv-acct-hero-btn">
                <i class="fas fa-file-pdf text-danger"></i>
                <span>Download PDF</span>
            </a>
            <a href="{{ route('products.index') }}" class="shv-acct-hero-btn">
                <i class="fas fa-plus-circle text-danger"></i>
                <span>New Order</span>
            </a>
        </div>
    </div>

    <!-- 3 Pastel Order KPI Tiles -->
    <div class="shv-acct-kpi-grid mb-3">
        <div class="shv-acct-kpi-tile is-pink">
            <span class="shv-acct-kpi-icon"><i class="fas fa-shopping-cart"></i></span>
            <div class="shv-acct-kpi-val">{{ number_format((int) $order->total_items) }}</div>
            <div class="shv-acct-kpi-lbl">Total Items</div>
        </div>
        <div class="shv-acct-kpi-tile is-blue">
            <span class="shv-acct-kpi-icon"><i class="fas fa-cube"></i></span>
            <div class="shv-acct-kpi-val">{{ number_format((int) $order->total_quantity) }}</div>
            <div class="shv-acct-kpi-lbl">Total Quantity</div>
        </div>
        <div class="shv-acct-kpi-tile is-green">
            <span class="shv-acct-kpi-icon"><span style="font-weight: 900;">{{ $currencySymbol }}</span></span>
            <div class="shv-acct-kpi-val is-amount">
                {{ $anyVisiblePrices ? $currencySymbol.number_format((float) $order->total_amount, 0) : 'Pending' }}
            </div>
            <div class="shv-acct-kpi-lbl">Grand Total</div>
        </div>
    </div>

    <!-- Customer & Delivery Details Cards -->
    <div class="row mb-3">
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="shv-acct-card h-100">
                <div class="shv-acct-card-head">
                    <span class="shv-acct-head-badge is-red"><i class="fas fa-user"></i></span>
                    <h6 class="font-weight-bold mb-0">Customer &amp; Shop Details</h6>
                </div>
                <div class="p-3 small d-flex flex-column" style="gap: 6px;">
                    <div><span class="text-muted">Name:</span> <strong>{{ $order->customer_name }}</strong></div>
                    @if($order->shop_name)
                        <div><span class="text-muted">Shop:</span> <strong>{{ $order->shop_name }}</strong></div>
                    @endif
                    <div><span class="text-muted">Mobile:</span> <strong>{{ $order->mobile }}</strong></div>
                    @if($order->email)
                        <div><span class="text-muted">Email:</span> <strong>{{ $order->email }}</strong></div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="shv-acct-card h-100">
                <div class="shv-acct-card-head">
                    <span class="shv-acct-head-badge is-purple"><i class="fas fa-map-marker-alt"></i></span>
                    <h6 class="font-weight-bold mb-0">Delivery Address</h6>
                </div>
                <div class="p-3 small d-flex flex-column" style="gap: 6px;">
                    <div><strong>{{ $order->address ?: 'Address not specified' }}</strong></div>
                    @if($order->city || $order->state || $order->pincode)
                        <div class="text-muted">{{ collect([$order->city, $order->state, $order->pincode])->filter()->implode(', ') }}</div>
                    @endif
                    @if($order->user?->gst_number)
                        <div><span class="text-muted">GSTIN:</span> <strong>{{ $order->user->gst_number }}</strong></div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Itemized Order List -->
    <div class="shv-acct-section-head mb-2">
        <div class="d-flex align-items-center" style="gap: 10px;">
            <span class="shv-acct-head-badge is-red"><i class="fas fa-boxes"></i></span>
            <h5 class="font-weight-bold mb-0">Ordered Products ({{ $order->items->count() }})</h5>
        </div>
    </div>

    <div class="shv-acct-orders-stack mb-3">
        @foreach($order->items as $idx => $item)
            @php
                $itemVisible = $item->price_visible ?? $order->price_authorized;
                $theme = $itemIconThemes[$idx % count($itemIconThemes)];
            @endphp
            <div class="shv-cart-card">
                <div class="shv-cart-card-top">
                    @if($item->product?->image_url)
                        <div class="shv-cart-card-thumb">
                            <img src="{{ $item->product->image_url }}" alt="{{ $item->product_name }}">
                        </div>
                    @else
                        <span class="shv-acct-order-icon is-{{ $theme }}">
                            <i class="fas fa-cube"></i>
                        </span>
                    @endif

                    <div class="shv-cart-card-info">
                        @if($item->category_name)
                            <span class="shv-cart-cat-pill">{{ $item->category_name }}</span>
                        @endif
                        <div class="shv-cart-card-title">{{ $item->product_name }}</div>
                        <div class="shv-cart-card-model">
                            Model No: {{ $item->model_number ?: ($item->product?->display_model_number ?: $item->sku) }}
                        </div>
                    </div>
                </div>

                <div class="shv-cart-card-bottom">
                    <span class="shv-acct-pill-btn-sm">
                        <i class="fas fa-cube text-danger"></i>
                        <span>Qty: {{ $item->quantity }} {{ $item->unit }}</span>
                    </span>

                    @if($anyVisiblePrices)
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px; margin-left: auto;">
                            <span class="small text-muted">
                                Rate: <strong class="text-dark">{{ $itemVisible ? $currencySymbol.number_format((float) $item->unit_price, 2) : 'Hidden' }}</strong>
                            </span>
                            <span class="shv-cart-total-badge">
                                {{ $itemVisible ? $currencySymbol.number_format((float) $item->line_total, 2) : 'Hidden' }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <!-- Pricing Summary Card -->
    <div class="shv-cart-summary-card mb-3">
        <div class="shv-cart-summary-header">
            <span class="shv-cart-summary-icon"><i class="fas fa-receipt"></i></span>
            <h5 class="shv-cart-summary-title mb-0">Order Total Summary</h5>
        </div>
        <div class="shv-cart-summary-body">
            @if($anyVisiblePrices)
                @if((float) $order->discount_amount > 0 || (float) $order->gst_amount > 0 || (float) $order->other_charges > 0)
                    <div class="shv-cart-summary-row">
                        <span class="shv-cart-summary-key"><span>Subtotal</span></span>
                        <span class="shv-cart-summary-val">{{ $currencySymbol }}{{ number_format((float) $order->subtotal, 2) }}</span>
                    </div>
                    @if((float) $order->discount_amount > 0)
                        <div class="shv-cart-summary-row">
                            <span class="shv-cart-summary-key text-success"><span>Discount</span></span>
                            <span class="shv-cart-summary-val text-success">-{{ $currencySymbol }}{{ number_format((float) $order->discount_amount, 2) }}</span>
                        </div>
                    @endif
                    @if((float) $order->gst_amount > 0)
                        <div class="shv-cart-summary-row">
                            <span class="shv-cart-summary-key"><span>GST ({{ rtrim(rtrim(number_format((float) $order->gst_percent, 2), '0'), '.') }}%)</span></span>
                            <span class="shv-cart-summary-val">{{ $currencySymbol }}{{ number_format((float) $order->gst_amount, 2) }}</span>
                        </div>
                    @endif
                    @if((float) $order->other_charges > 0)
                        <div class="shv-cart-summary-row">
                            <span class="shv-cart-summary-key"><span>Shipping / Other Charges</span></span>
                            <span class="shv-cart-summary-val">{{ $currencySymbol }}{{ number_format((float) $order->other_charges, 2) }}</span>
                        </div>
                    @endif
                @endif

                <div class="shv-cart-summary-est mb-0">
                    <span class="shv-cart-est-key">
                        <span class="shv-cart-wallet-badge"><i class="fas fa-wallet"></i></span>
                        <span>Grand Total</span>
                    </span>
                    <span class="shv-cart-est-pill">{{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}</span>
                </div>
            @else
                <div class="shv-cart-summary-est mb-0">
                    <span class="shv-cart-est-key">
                        <span class="shv-cart-wallet-badge"><i class="far fa-clock"></i></span>
                        <span>Pricing Status</span>
                    </span>
                    <span class="shv-acct-order-badge is-pending px-3 py-2">Quote on Request</span>
                </div>
            @endif
        </div>
    </div>

    @if($order->order_notes)
        <div class="shv-acct-card p-3 small">
            <strong class="text-danger"><i class="far fa-sticky-note mr-1"></i> Order Notes:</strong>
            <span class="text-dark">{{ $order->order_notes }}</span>
        </div>
    @endif
</div>
@endsection
