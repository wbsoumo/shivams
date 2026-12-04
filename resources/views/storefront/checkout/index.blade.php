@extends('layouts.storefront')

@section('title', 'Submit Order — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<div class="shv-container my-4">
    <h1 class="h4 font-weight-bold mb-4">Submit Your Order (No Online Payment)</h1>

    <form action="{{ route('checkout.store') }}" method="POST" class="row">
        @csrf
        <div class="col-lg-7 mb-4">
            <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                <div class="card-body p-4">
                    <h5 class="font-weight-bold mb-3">Delivery &amp; Business Details</h5>

                    @if($errors->any())
                        <div class="alert alert-danger small">
                            <ul class="mb-0 pl-3">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Customer Name *</label>
                            <input type="text" name="customer_name" class="form-control" required value="{{ old('customer_name', $user->name) }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Shop / Firm Name</label>
                            <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name', $user->shop_name) }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Contact Number *</label>
                            <input type="text" name="mobile" class="form-control" required value="{{ old('mobile', $user->mobile) }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Email Address</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}">
                        </div>
                        <div class="col-12 form-group">
                            <label class="small font-weight-bold">Delivery Address *</label>
                            <textarea name="address" rows="2" class="form-control" required>{{ old('address', $user->address) }}</textarea>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">City</label>
                            <input type="text" name="city" class="form-control" value="{{ old('city', $user->city) }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">State</label>
                            <input type="text" name="state" class="form-control" value="{{ old('state', $user->state) }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Pincode</label>
                            <input type="text" name="pincode" class="form-control" value="{{ old('pincode', $user->pincode) }}">
                        </div>
                        <div class="col-12 form-group mb-0">
                            <label class="small font-weight-bold">Order Notes / Transport Preference</label>
                            <textarea name="order_notes" rows="2" class="form-control" placeholder="Preferred transport, GST billing note, packing instructions...">{{ old('order_notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                <div class="card-body p-4">
                    <h5 class="font-weight-bold mb-3">Order Items ({{ $items->count() }})</h5>
                    @php
                        $subtotal = 0;
                        $totalQty = 0;
                        $anyVisiblePrices = false;
                        $authUser = auth()->user();
                    @endphp
                    <div class="list-group list-group-flush mb-3">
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
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-center small">
                                <div>
                                    <div class="font-weight-bold">{{ $item->product->name }}</div>
                                    <div class="text-muted">Model No: {{ $item->product->display_model_number }} &bull; Qty: {{ $item->quantity }}</div>
                                </div>
                                @if($itemPriceVisible)
                                    <div class="font-weight-bold">{{ $currencySymbol }}{{ number_format($lineTotal, 2) }}</div>
                                @else
                                    <div class="text-muted small">Price Hidden</div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Total Quantity</span>
                        <span class="font-weight-bold">{{ $totalQty }} pcs</span>
                    </div>
                    @if($anyVisiblePrices)
                        <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-3">
                            <span class="font-weight-bold">Order Total</span>
                            <span class="h4 font-weight-bold text-danger mb-0">{{ $currencySymbol }}{{ number_format($subtotal, 2) }}</span>
                        </div>
                    @endif

                    <div class="alert alert-light border small mb-3">
                        <i class="fas fa-file-pdf text-danger mr-1"></i>
                        An official Order PDF will be generated automatically and shared with Shivam's Admin team upon submission.
                    </div>

                    <button type="submit" class="shv-btn-red w-100 py-3">
                        <i class="fas fa-check-circle"></i> Confirm &amp; Submit Order
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
