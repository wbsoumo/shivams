@extends('layouts.admin')

@section('title', 'Customers & Price Access')
@section('page_title', 'Registered Customers & Price Access Control')

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-header bg-white">
            <form method="GET" action="{{ route('admin.customers.index') }}" class="row align-items-center">
                <div class="col-md-5 mb-2 mb-md-0">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search name, shop name, mobile, email, city...">
                </div>
                <div class="col-md-4 mb-2 mb-md-0">
                    <select name="filter" class="form-control form-control-sm">
                        <option value="">All Registered Customers</option>
                        <option value="price_pending" {{ request('filter') === 'price_pending' ? 'selected' : '' }}>Pending Price Access Requests</option>
                        <option value="price_approved" {{ request('filter') === 'price_approved' ? 'selected' : '' }}>Price Access ON</option>
                        <option value="price_hidden" {{ request('filter') === 'price_hidden' ? 'selected' : '' }}>Price Access OFF</option>
                        <option value="blocked" {{ request('filter') === 'blocked' ? 'selected' : '' }}>Blocked Accounts</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sm btn-dark">Filter</button>
                    <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-light border">Reset</a>
                </div>
            </form>
        </div>

        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0 small">
                <thead class="bg-light">
                    <tr>
                        <th>Customer / Shop</th>
                        <th>Contact</th>
                        <th>Type / City</th>
                        <th>Orders</th>
                        <th>Account Status</th>
                        <th>Price Access (ON / OFF)</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr>
                            <td>
                                <a href="{{ route('admin.customers.show', $customer) }}" class="font-weight-bold text-dark">{{ $customer->name }}</a>
                                @if($customer->shop_name)
                                    <div class="text-muted">{{ $customer->shop_name }}</div>
                                @endif
                            </td>
                            <td>
                                <div>{{ $customer->mobile ?: '—' }}</div>
                                <div class="text-muted">{{ $customer->email ?: '—' }}</div>
                            </td>
                            <td>
                                <span class="badge badge-light border">{{ ucfirst($customer->business_type) }}</span>
                                <div class="text-muted">{{ $customer->city }}</div>
                            </td>
                            <td>{{ $customer->orders_count }}</td>
                            <td>
                                <form action="{{ route('admin.customers.toggle-active', $customer) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-xs {{ $customer->is_active ? 'btn-success' : 'btn-danger' }}">
                                        {{ $customer->is_active ? 'Active' : 'Blocked' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <form action="{{ route('admin.customers.toggle-price-access', $customer) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-xs {{ $customer->price_access ? 'btn-purple badge-purple' : 'btn-outline-secondary' }}">
                                        <i class="fas {{ $customer->price_access ? 'fa-eye' : 'fa-eye-slash' }} mr-1"></i>
                                        {{ $customer->price_access ? 'Price ON' : 'Price OFF' }}
                                    </button>
                                </form>
                                @if(!$customer->price_access && $customer->price_access_requested_at)
                                    <span class="badge badge-warning mt-1">Requested</span>
                                @endif
                            </td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-xs btn-outline-dark">Details</a>
                                <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-xs btn-outline-primary">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4 text-muted">No customers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
            <div class="card-footer bg-white d-flex justify-content-end">{{ $customers->links() }}</div>
        @endif
    </div>
@endsection
