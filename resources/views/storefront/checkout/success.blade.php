@extends('layouts.storefront')

@section('title', 'Order Confirmed — '.$order->order_number)

@section('content')
<div class="shv-container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm text-center p-4 p-md-5" style="border-radius: 20px;">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle" style="width: 72px; height: 72px; background: #DCFCE7; color: #16A34A; font-size: 32px;">
                    <i class="fas fa-check"></i>
                </div>
                <h1 class="h3 font-weight-bold mb-1">Order Submitted Successfully!</h1>
                <p class="text-muted mb-3">Order Reference: <strong class="text-danger">{{ $order->order_number }}</strong></p>

                <div class="d-flex flex-wrap justify-content-center mb-4" style="gap: 12px;">
                    <a href="{{ route('orders.pdf', $order->order_number) }}" class="shv-btn-red">
                        <i class="fas fa-file-pdf"></i> Download Order PDF
                    </a>
                    <a href="{{ route('account.orders.show', $order) }}" class="shv-btn-outline">
                        View Order Details
                    </a>
                    <a href="{{ route('products.index') }}" class="btn btn-light rounded-pill px-4 border">
                        Continue Browsing
                    </a>
                </div>

                <div class="text-left border-top pt-3 small">
                    <div class="row">
                        <div class="col-sm-6 mb-2">
                            <strong>Customer:</strong> {{ $order->customer_name }} {{ $order->shop_name ? '('.$order->shop_name.')' : '' }}
                        </div>
                        <div class="col-sm-6 mb-2">
                            <strong>Mobile:</strong> {{ $order->mobile }}
                        </div>
                        <div class="col-sm-6 mb-2">
                            <strong>Total Items:</strong> {{ $order->total_items }} ({{ $order->total_quantity }} pcs)
                        </div>
                        <div class="col-sm-6 mb-2">
                            <strong>Status:</strong> <span class="badge {{ $order->status_badge_class }}">{{ $order->status }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
