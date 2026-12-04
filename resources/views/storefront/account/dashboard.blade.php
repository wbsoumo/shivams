@extends('layouts.storefront')

@section('title', 'My Account — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<div class="shv-container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4" style="gap: 12px;">
        <div>
            <h1 class="h4 font-weight-bold mb-1">Welcome, {{ $user->name }}</h1>
            <div class="small text-muted">
                {{ $user->shop_name ? $user->shop_name.' • ' : '' }}{{ ucfirst($user->business_type) }} Account
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="fas fa-sign-out-alt mr-1"></i> Logout
            </button>
        </form>
    </div>

    <!-- Price Access Status Banner -->
    <div id="price-access" class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between" style="gap: 14px;">
            @if($canViewPrices)
                <div>
                    <span class="badge badge-success px-3 py-2 mb-1">
                        <i class="fas fa-check-circle mr-1"></i>
                        Price Access Enabled
                        @if(in_array($user->price_tier, ['wp', 'rp', 'both'], true))
                            ({{ $user->price_tier_label }})
                        @endif
                    </span>
                    <div class="small text-muted">You are authorized to view live wholesale/retail product prices and itemized totals.</div>
                </div>
                <a href="{{ route('products.index') }}" class="shv-btn-red py-2">Browse &amp; Order Products</a>
            @else
                <div class="flex-fill">
                    <span class="badge px-3 py-2 mb-1 text-white" style="background: var(--shv-purple);">
                        <i class="fas fa-lock mr-1"></i> Price Access Pending Approval
                    </span>
                    <div class="small text-muted">
                        @if($user->price_access_requested_at)
                            Request sent on {{ $user->price_access_requested_at->format('d M Y, h:i A') }}. Our admin team will activate your price access shortly.
                        @else
                            Request price access from Shivam's Admin to unlock product rates. You can still browse and place orders anytime.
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

    <div class="row">
        <!-- Orders History -->
        <div class="col-lg-7 mb-4">
            <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="font-weight-bold mb-0">My Orders</h5>
                    <a href="{{ route('products.index') }}" class="small text-danger font-weight-bold">+ New Order</a>
                </div>
                <div class="card-body p-0">
                    @if($recentOrders->isEmpty())
                        <div class="p-4 text-center text-muted small">
                            You haven't placed any orders yet.
                        </div>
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
                                            <td class="font-weight-bold">
                                                <a href="{{ route('account.orders.show', $order) }}" class="text-danger">{{ $order->order_number }}</a>
                                            </td>
                                            <td>{{ $order->created_at->format('d M Y') }}</td>
                                            <td>{{ $order->total_quantity }} pcs ({{ $order->items_count }} items)</td>
                                            <td>
                                                @if($order->price_authorized)
                                                    {{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}
                                                @else
                                                    <span class="text-muted">On Request</span>
                                                @endif
                                            </td>
                                            <td><span class="badge {{ $order->status_badge_class }}">{{ $order->status }}</span></td>
                                            <td class="text-right">
                                                <a href="{{ route('account.orders.show', $order) }}" class="btn btn-xs btn-outline-dark">View</a>
                                                <a href="{{ route('account.orders.pdf', $order) }}" class="btn btn-xs btn-outline-danger"><i class="fas fa-file-pdf"></i> PDF</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Profile & Password -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="font-weight-bold mb-0">Profile &amp; Shop Information</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('account.profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label class="small font-weight-bold">Full Name *</label>
                            <input type="text" name="name" class="form-control form-control-sm" required value="{{ old('name', $user->name) }}">
                        </div>
                        <div class="form-group">
                            <label class="small font-weight-bold">Shop Name</label>
                            <input type="text" name="shop_name" class="form-control form-control-sm" value="{{ old('shop_name', $user->shop_name) }}">
                        </div>
                        <div class="row">
                            <div class="col-6 form-group">
                                <label class="small font-weight-bold">Mobile</label>
                                <input type="text" name="mobile" class="form-control form-control-sm" value="{{ old('mobile', $user->mobile) }}">
                            </div>
                            <div class="col-6 form-group">
                                <label class="small font-weight-bold">Email</label>
                                <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email', $user->email) }}">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6 form-group">
                                <label class="small font-weight-bold">Business Type</label>
                                <select name="business_type" class="form-control form-control-sm">
                                    <option value="retailer" {{ $user->business_type === 'retailer' ? 'selected' : '' }}>Retailer</option>
                                    <option value="wholesaler" {{ $user->business_type === 'wholesaler' ? 'selected' : '' }}>Wholesaler</option>
                                    <option value="individual" {{ $user->business_type === 'individual' ? 'selected' : '' }}>Individual</option>
                                </select>
                            </div>
                            <div class="col-6 form-group">
                                <label class="small font-weight-bold">GST Number</label>
                                <input type="text" name="gst_number" class="form-control form-control-sm" value="{{ old('gst_number', $user->gst_number) }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="small font-weight-bold">Address</label>
                            <input type="text" name="address" class="form-control form-control-sm" value="{{ old('address', $user->address) }}">
                        </div>
                        <div class="row">
                            <div class="col-4 form-group">
                                <label class="small font-weight-bold">City</label>
                                <input type="text" name="city" class="form-control form-control-sm" value="{{ old('city', $user->city) }}">
                            </div>
                            <div class="col-4 form-group">
                                <label class="small font-weight-bold">State</label>
                                <input type="text" name="state" class="form-control form-control-sm" value="{{ old('state', $user->state) }}">
                            </div>
                            <div class="col-4 form-group">
                                <label class="small font-weight-bold">Pincode</label>
                                <input type="text" name="pincode" class="form-control form-control-sm" value="{{ old('pincode', $user->pincode) }}">
                            </div>
                        </div>
                        <button type="submit" class="shv-btn-red py-2 w-100" style="font-size: 13px;">Save Profile</button>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="font-weight-bold mb-0">Change Password</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('account.password.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label class="small font-weight-bold">Current Password</label>
                            <input type="password" name="current_password" class="form-control form-control-sm" required>
                        </div>
                        <div class="form-group">
                            <label class="small font-weight-bold">New Password</label>
                            <input type="password" name="password" class="form-control form-control-sm" required>
                        </div>
                        <div class="form-group">
                            <label class="small font-weight-bold">Confirm New Password</label>
                            <input type="password" name="password_confirmation" class="form-control form-control-sm" required>
                        </div>
                        <button type="submit" class="btn btn-dark btn-sm rounded-pill px-4">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
