@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Overview')
@section('page_subtitle', 'Real-time store summary, pending reviews, customer approvals & recent orders')

@section('page_actions')
    <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-light border">
        <i class="fas fa-file-excel text-danger"></i>
        <span>Bulk Price Upload</span>
    </a>
    <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-shivam">
        <i class="fas fa-plus"></i>
        <span>Add Product</span>
    </a>
@endsection

@section('content')
    <!-- Modern Metric KPI Cards -->
    <div class="row mb-3">
        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="shv-kpi-card">
                <div class="shv-kpi-top">
                    <div>
                        <div class="shv-kpi-label">Total Orders</div>
                        <div class="shv-kpi-value mt-1">{{ $stats['total_orders'] }}</div>
                        <div class="shv-kpi-sub">{{ $stats['pending_orders'] }} awaiting confirmation</div>
                    </div>
                    <div class="shv-kpi-icon" style="background: #FEF2F2; color: #D91E2A;">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                </div>
                <div class="shv-kpi-footer">
                    <a href="{{ route('admin.orders.index') }}" class="text-danger">Manage Orders</a>
                    <i class="fas fa-arrow-right text-danger" style="font-size: 11px;"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="shv-kpi-card">
                <div class="shv-kpi-top">
                    <div>
                        <div class="shv-kpi-label">Registered Customers</div>
                        <div class="shv-kpi-value mt-1">{{ $stats['total_customers'] }}</div>
                        <div class="shv-kpi-sub">{{ $stats['approved_customers'] }} price access enabled</div>
                    </div>
                    <div class="shv-kpi-icon" style="background: #F5F3FF; color: #5B21B6;">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="shv-kpi-footer">
                    <a href="{{ route('admin.customers.index') }}" style="color: #5B21B6;">Manage Customers</a>
                    <i class="fas fa-arrow-right" style="color: #5B21B6; font-size: 11px;"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="shv-kpi-card">
                <div class="shv-kpi-top">
                    <div>
                        <div class="shv-kpi-label">Active Products</div>
                        <div class="shv-kpi-value mt-1">{{ $stats['active_products'] }} <span class="text-muted" style="font-size: 15px; font-weight: 500;">/ {{ $stats['total_products'] }}</span></div>
                        <div class="shv-kpi-sub">{{ $stats['inactive_products'] }} hidden from catalog</div>
                    </div>
                    <div class="shv-kpi-icon" style="background: #EFF8FF; color: #175CD3;">
                        <i class="fas fa-box"></i>
                    </div>
                </div>
                <div class="shv-kpi-footer">
                    <a href="{{ route('admin.products.index') }}" class="text-dark">View Catalog</a>
                    <i class="fas fa-arrow-right text-muted" style="font-size: 11px;"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="shv-kpi-card">
                <div class="shv-kpi-top">
                    <div>
                        <div class="shv-kpi-label">Pending Import Reviews</div>
                        <div class="shv-kpi-value mt-1">{{ $stats['pending_reviews'] }}</div>
                        <div class="shv-kpi-sub">{{ $stats['new_inquiries'] }} new wholesale inquiries</div>
                    </div>
                    <div class="shv-kpi-icon" style="background: #FFFAEB; color: #B54708;">
                        <i class="fas fa-tasks"></i>
                    </div>
                </div>
                <div class="shv-kpi-footer">
                    <a href="{{ route('admin.imports.pending') }}" style="color: #B54708;">Review Queue</a>
                    <i class="fas fa-arrow-right" style="color: #B54708; font-size: 11px;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Orders -->
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-receipt text-danger"></i> Recent Orders</h3>
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-xs btn-light border">View All Orders</a>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer / Shop</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th class="text-right">PDF</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentOrders as $order)
                                <tr>
                                    <td class="font-weight-bold tabular-nums">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-danger">{{ $order->order_number }}</a>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold">{{ $order->customer_name }}</div>
                                        <div class="small text-muted">{{ $order->shop_name ?: $order->mobile }}</div>
                                    </td>
                                    <td class="tabular-nums">{{ $order->total_quantity }} pcs</td>
                                    <td class="tabular-nums font-weight-bold">
                                        @if($order->price_authorized)
                                            ₹{{ number_format((float) $order->total_amount, 2) }}
                                        @else
                                            <span class="badge badge-soft-purple">Hidden</span>
                                        @endif
                                    </td>
                                    <td><span class="badge {{ $order->status_badge_class }}">{{ $order->status }}</span></td>
                                    <td class="text-right">
                                        <a href="{{ route('admin.orders.pdf', $order) }}" class="btn btn-xs btn-light border text-danger" title="Download PDF">
                                            <i class="fas fa-file-pdf"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No orders placed yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Queue Column -->
        <div class="col-lg-5">
            <!-- Price Access Requests -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-key" style="color: #5B21B6;"></i>
                        <span>Price Access Requests</span>
                        <span class="badge badge-soft-purple">{{ $stats['price_requests'] }}</span>
                    </h3>
                    <a href="{{ route('admin.customers.index', ['filter' => 'price_pending']) }}" class="btn btn-xs btn-light border">View All</a>
                </div>
                <div class="card-body p-0">
                    @if($pendingPriceRequests->isEmpty())
                        <div class="p-4 text-muted small text-center">No pending price access requests.</div>
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach($pendingPriceRequests as $reqUser)
                                <li class="list-group-item d-flex justify-content-between align-items-center px-3 py-3">
                                    <div>
                                        <div class="font-weight-bold">{{ $reqUser->name }}</div>
                                        <div class="small text-muted">{{ $reqUser->shop_name ?: ucfirst($reqUser->business_type) }} &bull; {{ $reqUser->mobile ?: $reqUser->email }}</div>
                                    </div>
                                    <form action="{{ route('admin.customers.toggle-price-access', $reqUser) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-xs btn-purple-soft">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <!-- Pending Import Reviews -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-tasks text-warning"></i> Pending Import Reviews</h3>
                    <a href="{{ route('admin.imports.pending') }}" class="btn btn-xs btn-light border">Open Queue</a>
                </div>
                <div class="card-body p-0">
                    @if($pendingImportItems->isEmpty())
                        <div class="p-4 text-muted small text-center">No pending bulk import reviews.</div>
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach($pendingImportItems as $item)
                                <li class="list-group-item d-flex justify-content-between align-items-center px-3 py-3">
                                    <div>
                                        <div class="d-flex align-items-center" style="gap: 6px;">
                                            <code>{{ $item->sku }}</code>
                                            <span class="badge badge-{{ $item->action_type === 'create' ? 'info' : 'warning' }}">{{ strtoupper($item->action_type) }}</span>
                                        </div>
                                        <div class="small text-muted mt-1">{{ $item->new_data['name'] ?? '' }}</div>
                                    </div>
                                    <div class="text-right tabular-nums">
                                        @if($item->old_price !== null)
                                            <span class="small text-muted" style="text-decoration: line-through;">₹{{ number_format((float)$item->old_price, 2) }}</span>
                                        @endif
                                        <div class="font-weight-bold text-danger">₹{{ number_format((float)$item->new_price, 2) }}</div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
