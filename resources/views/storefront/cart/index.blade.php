@extends('layouts.storefront')

@section('title', 'Order Cart — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<div class="shv-container my-4">
    <h1 class="h4 font-weight-bold mb-4">Your Order Cart</h1>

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
        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table mb-0 align-middle">
                                <thead class="bg-light small">
                                    <tr>
                                        <th>Product</th>
                                        @if($canViewPrices)
                                            <th>Price</th>
                                        @endif
                                        <th style="width: 170px;">Quantity</th>
                                        @if($canViewPrices)
                                            <th class="text-right">Total</th>
                                        @endif
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $subtotal = 0; $totalQty = 0; @endphp
                                    @foreach($items as $item)
                                        @php
                                            $p = $item->product;
                                            $lineTotal = (float) $p->price * $item->quantity;
                                            $subtotal += $lineTotal;
                                            $totalQty += $item->quantity;
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center" style="gap: 12px;">
                                                    <img src="{{ $p->image_url }}" alt="{{ $p->name }}" style="width: 56px; height: 56px; object-fit: contain; background: #F9FAFB; border-radius: 10px; padding: 4px;">
                                                    <div>
                                                        <a href="{{ route('products.show', $p->slug) }}" class="font-weight-bold text-dark d-block">{{ $p->name }}</a>
                                                        <span class="small text-muted">SKU: {{ $p->sku }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                            @if($canViewPrices)
                                                <td>{{ $currencySymbol }}{{ number_format((float) $p->price, 2) }}</td>
                                            @endif
                                            <td>
                                                <form action="{{ route('cart.update', $item) }}" method="POST" class="d-flex align-items-center" style="gap: 6px;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="10000" class="form-control form-control-sm" style="width: 78px;">
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Update"><i class="fas fa-sync-alt"></i></button>
                                                </form>
                                            </td>
                                            @if($canViewPrices)
                                                <td class="text-right font-weight-bold text-danger">
                                                    {{ $currencySymbol }}{{ number_format($lineTotal, 2) }}
                                                </td>
                                            @endif
                                            <td class="text-right">
                                                <form action="{{ route('cart.remove', $item) }}" method="POST">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm text-danger" title="Remove"><i class="fas fa-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <h5 class="font-weight-bold mb-3">Order Summary</h5>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Products</span>
                            <span class="font-weight-bold">{{ $items->count() }}</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-3">
                            <span class="text-muted">Total Quantity</span>
                            <span class="font-weight-bold">{{ $totalQty }} pcs</span>
                        </div>
                        @if($canViewPrices)
                            <div class="border-top pt-3 d-flex justify-content-between align-items-center mb-3">
                                <span class="font-weight-bold">Estimated Total</span>
                                <span class="h4 font-weight-bold text-danger mb-0">{{ $currencySymbol }}{{ number_format($subtotal, 2) }}</span>
                            </div>
                        @else
                            <div class="p-3 rounded small mb-3" style="background: var(--shv-purple-soft); color: var(--shv-purple);">
                                <i class="fas fa-info-circle mr-1"></i>
                                Prices are visible only to approved accounts. You can still submit your order without online payment and our team will share your quote.
                            </div>
                        @endif

                        <div class="small text-muted mb-3">
                            <i class="fas fa-shield-alt text-success mr-1"></i> No online payment required at checkout.
                        </div>

                        @auth
                            <a href="{{ route('checkout.index') }}" class="shv-btn-red w-100 py-2">
                                Proceed to Submit Order <i class="fas fa-arrow-right"></i>
                            </a>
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
