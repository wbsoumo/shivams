@extends('layouts.storefront')

@section('title', 'Order '.$order->order_number.' — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<div class="shv-container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 10px;">
        <div>
            <a href="{{ route('account.section', 'orders') }}" class="small text-muted"><i class="fas fa-arrow-left mr-1"></i> Back to My Orders</a>
            <h1 class="h4 font-weight-bold mt-1 mb-0">Order {{ $order->order_number }}</h1>
        </div>
        <div class="d-flex align-items-center" style="gap: 10px;">
            <span class="badge {{ $order->status_badge_class }} px-3 py-2">{{ $order->status }}</span>
            <a href="{{ route('account.orders.pdf', $order) }}" class="shv-btn-red py-2">
                <i class="fas fa-file-pdf"></i> Download Order PDF
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius: 16px;">
        <div class="card-body p-4">
            <div class="row mb-4 small">
                <div class="col-md-6 mb-3 mb-md-0">
                    <div class="font-weight-bold text-uppercase text-muted mb-1">Customer &amp; Shop Details</div>
                    <div class="font-weight-bold">{{ $order->customer_name }}</div>
                    @if($order->shop_name)
                        <div>Shop: {{ $order->shop_name }}</div>
                    @endif
                    <div>Mobile: {{ $order->mobile }}</div>
                    @if($order->email)
                        <div>Email: {{ $order->email }}</div>
                    @endif
                </div>
                <div class="col-md-6">
                    <div class="font-weight-bold text-uppercase text-muted mb-1">Delivery Address &amp; Order Date</div>
                    <div>{{ $order->address }}</div>
                    <div>{{ collect([$order->city, $order->state, $order->pincode])->filter()->implode(', ') }}</div>
                    <div class="mt-1 text-muted">Placed on: {{ $order->created_at->format('d M Y, h:i A') }}</div>
                </div>
            </div>

            @php
                $anyVisiblePrices = $order->price_authorized || $order->items->contains(fn ($i) => (bool) $i->price_visible);
            @endphp
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="bg-light small">
                        <tr>
                            <th>#</th>
                            <th>Model No.</th>
                            <th>Product</th>
                            <th class="text-center">Qty</th>
                            @if($anyVisiblePrices)
                                <th class="text-right">Unit Price</th>
                                <th class="text-right">Line Total</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $idx => $item)
                            @php $itemVisible = $item->price_visible ?? $order->price_authorized; @endphp
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td><code>{{ $item->model_number ?: ($item->product?->display_model_number ?: $item->sku) }}</code></td>
                                <td class="font-weight-bold">
                                    {{ $item->product_name }}
                                    @if($item->category_name)
                                        <div class="text-muted font-weight-normal" style="font-size: 11px;">{{ $item->category_name }}</div>
                                    @endif
                                </td>
                                <td class="text-center">{{ $item->quantity }} {{ $item->unit }}</td>
                                @if($anyVisiblePrices)
                                    <td class="text-right">
                                        {{ $itemVisible ? $currencySymbol.number_format((float) $item->unit_price, 2) : 'Hidden' }}
                                    </td>
                                    <td class="text-right font-weight-bold">
                                        {{ $itemVisible ? $currencySymbol.number_format((float) $item->line_total, 2) : 'Hidden' }}
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                    @if($anyVisiblePrices)
                        <tfoot>
                            @if((float) $order->discount_amount > 0 || (float) $order->gst_amount > 0 || (float) $order->other_charges > 0)
                                <tr>
                                    <th colspan="5" class="text-right">Subtotal</th>
                                    <th class="text-right">{{ $currencySymbol }}{{ number_format((float) $order->subtotal, 2) }}</th>
                                </tr>
                                @if((float) $order->discount_amount > 0)
                                    <tr>
                                        <th colspan="5" class="text-right text-success">Discount</th>
                                        <th class="text-right text-success">-{{ $currencySymbol }}{{ number_format((float) $order->discount_amount, 2) }}</th>
                                    </tr>
                                @endif
                                @if((float) $order->gst_amount > 0)
                                    <tr>
                                        <th colspan="5" class="text-right">GST ({{ rtrim(rtrim(number_format((float) $order->gst_percent, 2), '0'), '.') }}%)</th>
                                        <th class="text-right">{{ $currencySymbol }}{{ number_format((float) $order->gst_amount, 2) }}</th>
                                    </tr>
                                @endif
                                @if((float) $order->other_charges > 0)
                                    <tr>
                                        <th colspan="5" class="text-right">Shipping / Other Charges</th>
                                        <th class="text-right">{{ $currencySymbol }}{{ number_format((float) $order->other_charges, 2) }}</th>
                                    </tr>
                                @endif
                            @endif
                            <tr>
                                <th colspan="5" class="text-right">Grand Total</th>
                                <th class="text-right text-danger h5 mb-0">{{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}</th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            @if($order->order_notes)
                <div class="mt-3 p-3 bg-light rounded small">
                    <strong>Order Notes:</strong> {{ $order->order_notes }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
