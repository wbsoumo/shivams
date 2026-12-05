@extends('layouts.admin')

@section('title', 'Customers & Access Control')
@section('page_title', 'Customers, Price Permissions & Restrictions')
@section('page_subtitle', 'Easily manage who can view WP / RP / Both prices, block specific customer tasks with reasons, or review order history')

@section('content')
    <!-- Summary KPI Strip -->
    <div class="row mb-3">
        <div class="col-md-3 col-6 mb-2">
            <a href="{{ route('admin.customers.index') }}" class="text-decoration-none">
                <div class="shv-kpi-card h-100">
                    <div class="shv-kpi-label">Total Registered</div>
                    <div class="h3 font-weight-bold text-dark mt-1 mb-0">{{ $stats['total'] }}</div>
                    <div class="small text-muted">Retailers, Wholesalers &amp; Buyers</div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-6 mb-2">
            <a href="{{ route('admin.customers.index', ['filter' => 'price_pending']) }}" class="text-decoration-none">
                <div class="shv-kpi-card h-100">
                    <div class="shv-kpi-label text-warning">Pending Price Requests</div>
                    <div class="h3 font-weight-bold text-warning mt-1 mb-0">{{ $stats['price_pending'] }}</div>
                    <div class="small text-muted">Waiting for WP / RP approval</div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-6 mb-2">
            <a href="{{ route('admin.customers.index', ['filter' => 'price_approved']) }}" class="text-decoration-none">
                <div class="shv-kpi-card h-100">
                    <div class="shv-kpi-label" style="color: #5B21B6;">Price Access Approved</div>
                    <div class="h3 font-weight-bold mt-1 mb-0" style="color: #5B21B6;">{{ $stats['price_approved'] }}</div>
                    <div class="small text-muted">Authorized for WP / RP / Both</div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-6 mb-2">
            <a href="{{ route('admin.customers.index', ['filter' => 'restricted']) }}" class="text-decoration-none">
                <div class="shv-kpi-card h-100">
                    <div class="shv-kpi-label text-danger">Blocked / Restricted</div>
                    <div class="h3 font-weight-bold text-danger mt-1 mb-0">{{ $stats['restricted'] }}</div>
                    <div class="small text-muted">Full, Login, Order, or Task Blocks</div>
                </div>
            </a>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <form method="GET" action="{{ route('admin.customers.index') }}" class="shv-filter-bar">
                <div class="shv-filter-grow">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search by customer name, shop name, mobile, email, or city...">
                </div>
                <div class="shv-filter-select" style="flex: 0 1 250px;">
                    <select name="filter" class="form-control">
                        <option value="">All Registered Customers</option>
                        <option value="price_pending" {{ request('filter') === 'price_pending' ? 'selected' : '' }}>Pending Price Requests</option>
                        <option value="price_approved" {{ request('filter') === 'price_approved' ? 'selected' : '' }}>Price Access Allowed</option>
                        <option value="price_hidden" {{ request('filter') === 'price_hidden' ? 'selected' : '' }}>Price Access OFF</option>
                        <option value="restricted" {{ request('filter') === 'restricted' ? 'selected' : '' }}>Blocked / Restricted (Any Task)</option>
                        <option value="blocked" {{ request('filter') === 'blocked' ? 'selected' : '' }}>Fully Suspended Only</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-sm btn-dark">Apply Filter</button>
                <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-light border">Reset</a>
            </form>
        </div>

        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light small text-uppercase text-muted">
                    <tr>
                        <th>Customer &amp; Shop</th>
                        <th>Contact</th>
                        <th>Business &amp; Orders</th>
                        <th>Account &amp; Restrictions</th>
                        <th>Allowed Price Tier (WP / RP / Both)</th>
                        <th class="text-right">Manage</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        @php
                            $restrictions = $customer->activeRestrictionLabels();
                            $currTier = $customer->price_access ? ($customer->price_tier ?: 'default') : 'off';
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.customers.show', $customer) }}" class="font-weight-bold text-dark">{{ $customer->name }}</a>
                                @if($customer->shop_name)
                                    <div class="small text-muted">{{ $customer->shop_name }}</div>
                                @endif
                                @if($customer->gst_number)
                                    <div class="text-muted" style="font-size: 11px;">GSTIN: {{ $customer->gst_number }}</div>
                                @endif
                            </td>
                            <td class="tabular-nums small">
                                <div class="font-weight-bold">{{ $customer->mobile ?: '—' }}</div>
                                <div class="text-muted">{{ $customer->email ?: '—' }}</div>
                                <div class="text-muted">{{ $customer->city ?: '—' }}</div>
                            </td>
                            <td class="small">
                                <span class="badge badge-secondary">{{ ucfirst($customer->business_type) }}</span>
                                <div class="mt-1 tabular-nums">
                                    <strong>{{ $customer->orders_count }}</strong> order(s)
                                </div>
                            </td>
                            <td>
                                @if($customer->isFullyBlocked())
                                    <span class="badge badge-danger px-2 py-1"><i class="fas fa-ban mr-1"></i> Fully Blocked</span>
                                @elseif($customer->hasAnyRestriction())
                                    <div class="d-flex flex-wrap" style="gap: 4px;">
                                        @foreach($restrictions as $rLabel)
                                            <span class="badge badge-warning text-dark">{{ $rLabel }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="badge badge-soft-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i> Active (Full Access)</span>
                                @endif

                                @if($customer->block_reason)
                                    <div class="small text-danger mt-1" style="max-width: 240px;">
                                        <strong>Reason:</strong> {{ \Illuminate\Support\Str::limit($customer->block_reason, 70) }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <form action="{{ route('admin.customers.price-tier', $customer) }}" method="POST" class="d-flex flex-column" style="gap: 4px;">
                                    @csrf
                                    @method('PATCH')
                                    <select name="price_tier" class="form-control form-control-sm" style="min-width: 165px; font-size: 12px;" onchange="this.form.submit()" aria-label="Allowed price tier for {{ $customer->name }}">
                                        <option value="off" {{ $currTier === 'off' ? 'selected' : '' }}>OFF (Prices Hidden)</option>
                                        <option value="default" {{ $currTier === 'default' ? 'selected' : '' }}>ON — System Default</option>
                                        <option value="wp" {{ $currTier === 'wp' ? 'selected' : '' }}>ON — WP Only (Wholesale)</option>
                                        <option value="rp" {{ $currTier === 'rp' ? 'selected' : '' }}>ON — RP Only (Retail)</option>
                                        <option value="both" {{ $currTier === 'both' ? 'selected' : '' }}>ON — Both WP &amp; (RP)</option>
                                    </select>
                                    @if(!$customer->price_access && $customer->price_access_requested_at)
                                        <span class="badge badge-soft-warning align-self-start"><i class="fas fa-clock mr-1"></i> Requested {{ $customer->price_access_requested_at->diffForHumans() }}</span>
                                    @endif
                                </form>
                                <form action="{{ route('admin.customers.toggle-stock-access', $customer) }}" method="POST" class="mt-1">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-xs {{ $customer->stock_access ? 'badge-soft-success border' : 'btn-light border text-muted' }}" style="font-size: 11px;">
                                        <i class="fas {{ $customer->stock_access ? 'fa-boxes text-success' : 'fa-eye-slash' }} mr-1"></i>
                                        Stock Qty: {{ $customer->stock_access ? 'ON' : 'OFF' }}
                                    </button>
                                </form>
                            </td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-xs btn-shivam">
                                    <i class="fas fa-sliders-h mr-1"></i> Access &amp; Block
                                </a>
                                <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-xs btn-light border text-dark">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-5 text-muted">No customers match your filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
            <div class="card-footer bg-white d-flex justify-content-end">{{ $customers->links() }}</div>
        @endif
    </div>
@endsection
