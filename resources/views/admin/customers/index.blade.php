@extends('layouts.admin')

@section('title', 'Customers & Price Access')
@section('page_title', 'Customers & Price Access Control')
@section('page_subtitle', 'Approve retailer/wholesaler accounts, toggle wholesale pricing ON/OFF & review order history')

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" action="{{ route('admin.customers.index') }}" class="shv-filter-bar">
                <div class="shv-filter-grow">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, shop name, mobile, email, city...">
                </div>
                <div class="shv-filter-select" style="flex: 0 1 240px;">
                    <select name="filter" class="form-control">
                        <option value="">All Registered Customers</option>
                        <option value="price_pending" {{ request('filter') === 'price_pending' ? 'selected' : '' }}>Pending Price Access Requests</option>
                        <option value="price_approved" {{ request('filter') === 'price_approved' ? 'selected' : '' }}>Price Access ON</option>
                        <option value="price_hidden" {{ request('filter') === 'price_hidden' ? 'selected' : '' }}>Price Access OFF</option>
                        <option value="blocked" {{ request('filter') === 'blocked' ? 'selected' : '' }}>Blocked Accounts</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-sm btn-dark">Apply Filter</button>
                <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-light border">Reset</a>
            </form>
        </div>

        <div class="card-body p-0 table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Customer / Shop</th>
                        <th>Contact</th>
                        <th>Type &amp; City</th>
                        <th>Orders</th>
                        <th>Account Status</th>
                        <th>Price Access</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr>
                            <td>
                                <a href="{{ route('admin.customers.show', $customer) }}" class="font-weight-bold text-dark">{{ $customer->name }}</a>
                                @if($customer->shop_name)
                                    <div class="small text-muted">{{ $customer->shop_name }}</div>
                                @endif
                            </td>
                            <td class="tabular-nums">
                                <div>{{ $customer->mobile ?: '—' }}</div>
                                <div class="small text-muted">{{ $customer->email ?: '—' }}</div>
                            </td>
                            <td>
                                <span class="badge badge-secondary">{{ ucfirst($customer->business_type) }}</span>
                                <div class="small text-muted mt-1">{{ $customer->city ?: '—' }}</div>
                            </td>
                            <td class="tabular-nums font-weight-bold">{{ $customer->orders_count }}</td>
                            <td>
                                <form action="{{ route('admin.customers.toggle-active', $customer) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-xs {{ $customer->is_active ? 'badge-soft-success' : 'badge-soft-danger' }}">
                                        {{ $customer->is_active ? 'Active' : 'Blocked' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                                    <form action="{{ route('admin.customers.toggle-price-access', $customer) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-xs {{ $customer->price_access ? 'badge-soft-purple' : 'btn-light border text-muted' }}">
                                            <i class="fas {{ $customer->price_access ? 'fa-eye' : 'fa-eye-slash' }}"></i>
                                            <span>{{ $customer->price_access ? 'ON' : 'OFF' }}</span>
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.customers.price-tier', $customer) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        @php
                                            $currTier = $customer->price_access ? ($customer->price_tier ?: 'default') : 'off';
                                        @endphp
                                        <select name="price_tier" class="form-control form-control-sm py-0" style="height: 26px; font-size: 11px;" onchange="this.form.submit()" aria-label="Allowed price tier for {{ $customer->name }}">
                                            <option value="off" {{ $currTier === 'off' ? 'selected' : '' }}>OFF (Hidden)</option>
                                            <option value="default" {{ $currTier === 'default' ? 'selected' : '' }}>System Default</option>
                                            <option value="wp" {{ $currTier === 'wp' ? 'selected' : '' }}>WP Only</option>
                                            <option value="rp" {{ $currTier === 'rp' ? 'selected' : '' }}>RP Only</option>
                                            <option value="both" {{ $currTier === 'both' ? 'selected' : '' }}>Both (WP + RP)</option>
                                        </select>
                                    </form>
                                    @if(!$customer->price_access && $customer->price_access_requested_at)
                                        <span class="badge badge-soft-warning">Requested</span>
                                    @endif
                                </div>
                            </td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-xs btn-light border text-dark">Details</a>
                                <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-xs btn-light border text-dark"><i class="fas fa-edit"></i> Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-5 text-muted">No customers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
            <div class="card-footer d-flex justify-content-end">{{ $customers->links() }}</div>
        @endif
    </div>
@endsection
