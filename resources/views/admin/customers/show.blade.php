@extends('layouts.admin')

@section('title', $customer->name.' — Customer Profile')
@section('page_title', 'Customer Profile & Order History')

@section('page_actions')
    <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-sm btn-primary mr-1"><i class="fas fa-edit mr-1"></i> Edit Customer</a>
    <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-light border">Back to List</a>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-4">
            <div class="card card-shivam shadow-sm">
                <div class="card-body">
                    <h4 class="font-weight-bold mb-1">{{ $customer->name }}</h4>
                    <div class="text-muted small mb-3">{{ $customer->shop_name ?: 'No Shop Name' }} &bull; {{ ucfirst($customer->business_type) }}</div>

                    <div class="mb-3 d-flex flex-wrap align-items-center" style="gap: 8px;">
                        <form action="{{ route('admin.customers.toggle-active', $customer) }}" method="POST">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm {{ $customer->is_active ? 'btn-success' : 'btn-danger' }}">
                                {{ $customer->is_active ? 'Account Active' : 'Account Blocked' }}
                            </button>
                        </form>
                        <form action="{{ route('admin.customers.toggle-price-access', $customer) }}" method="POST">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm {{ $customer->price_access ? 'badge-purple text-white' : 'btn-outline-secondary' }}">
                                {{ $customer->price_access ? 'Price Access: ON' : 'Price Access: OFF' }}
                            </button>
                        </form>
                    </div>

                    <form action="{{ route('admin.customers.price-tier', $customer) }}" method="POST" class="mb-3 p-2 bg-light border rounded">
                        @csrf @method('PATCH')
                        <label class="small font-weight-bold mb-1 d-block">Allowed Price View (WP / RP / Both)</label>
                        @php $showCurrTier = $customer->price_access ? ($customer->price_tier ?: 'default') : 'off'; @endphp
                        <div class="input-group input-group-sm">
                            <select name="price_tier" class="form-control">
                                <option value="off" {{ $showCurrTier === 'off' ? 'selected' : '' }}>OFF (Hidden)</option>
                                <option value="default" {{ $showCurrTier === 'default' ? 'selected' : '' }}>Follow Settings Default</option>
                                <option value="wp" {{ $showCurrTier === 'wp' ? 'selected' : '' }}>Wholesale Price (WP) Only</option>
                                <option value="rp" {{ $showCurrTier === 'rp' ? 'selected' : '' }}>Retail Price (RP) Only</option>
                                <option value="both" {{ $showCurrTier === 'both' ? 'selected' : '' }}>Both WP &amp; RP [WP (RP)]</option>
                            </select>
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-shivam">Apply</button>
                            </div>
                        </div>
                    </form>

                    <table class="table table-sm small mb-0">
                        <tr><th class="text-muted">Mobile</th><td>{{ $customer->mobile ?: '—' }}</td></tr>
                        <tr><th class="text-muted">Email</th><td>{{ $customer->email ?: '—' }}</td></tr>
                        <tr><th class="text-muted">GSTIN</th><td>{{ $customer->gst_number ?: '—' }}</td></tr>
                        <tr><th class="text-muted">Address</th><td>{{ $customer->address ?: '—' }}</td></tr>
                        <tr><th class="text-muted">City / State</th><td>{{ collect([$customer->city, $customer->state, $customer->pincode])->filter()->implode(', ') ?: '—' }}</td></tr>
                        <tr><th class="text-muted">Joined</th><td>{{ $customer->created_at->format('d M Y') }}</td></tr>
                    </table>

                    @if($customer->price_access_note)
                        <div class="alert alert-light border small mt-3 mb-0">
                            <strong>Price Request Note:</strong><br>{{ $customer->price_access_note }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold">Order History ({{ $orders->total() }})</h3>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead class="bg-light">
                            <tr>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $order)
                                <tr>
                                    <td class="font-weight-bold">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-danger">{{ $order->order_number }}</a>
                                    </td>
                                    <td>{{ $order->created_at->format('d M Y, h:i A') }}</td>
                                    <td>{{ $order->total_quantity }} pcs ({{ $order->items_count }} items)</td>
                                    <td>{{ $order->price_authorized ? '₹'.number_format((float)$order->total_amount, 2) : 'Price Hidden' }}</td>
                                    <td><span class="badge {{ $order->status_badge_class }}">{{ $order->status }}</span></td>
                                    <td class="text-right">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-xs btn-outline-dark">View</a>
                                        <a href="{{ route('admin.orders.pdf', $order) }}" class="btn btn-xs btn-outline-danger"><i class="fas fa-file-pdf"></i></a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">This customer has not placed any orders yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($orders->hasPages())
                    <div class="card-footer bg-white">{{ $orders->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
