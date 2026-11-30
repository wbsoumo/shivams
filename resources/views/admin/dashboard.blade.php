@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Overview')

@section('page_actions')
    <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-shivam mr-1">
        <i class="fas fa-file-excel mr-1"></i> Bulk Upload / Price Update
    </a>
    <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-outline-dark">
        <i class="fas fa-plus mr-1"></i> Add Product
    </a>
@endsection

@section('content')
    <!-- KPI Boxes -->
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-white border shadow-sm">
                <div class="inner">
                    <h3 class="text-danger">{{ $stats['total_orders'] }}</h3>
                    <p>Total Orders ({{ $stats['pending_orders'] }} Pending)</p>
                </div>
                <div class="icon"><i class="fas fa-shopping-bag text-danger" style="opacity: 0.2;"></i></div>
                <a href="{{ route('admin.orders.index') }}" class="small-box-footer bg-danger text-white">Manage Orders <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-white border shadow-sm">
                <div class="inner">
                    <h3 style="color: #5B21B6;">{{ $stats['total_customers'] }}</h3>
                    <p>Registered Users ({{ $stats['approved_customers'] }} Price Approved)</p>
                </div>
                <div class="icon"><i class="fas fa-users" style="color: #5B21B6; opacity: 0.2;"></i></div>
                <a href="{{ route('admin.customers.index') }}" class="small-box-footer text-white" style="background: #5B21B6;">Manage Customers <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-white border shadow-sm">
                <div class="inner">
                    <h3 class="text-dark">{{ $stats['active_products'] }} <small class="text-muted" style="font-size: 14px;">/ {{ $stats['total_products'] }}</small></h3>
                    <p>Active Products ({{ $stats['inactive_products'] }} Inactive)</p>
                </div>
                <div class="icon"><i class="fas fa-box text-dark" style="opacity: 0.15;"></i></div>
                <a href="{{ route('admin.products.index') }}" class="small-box-footer bg-dark text-white">Manage Products <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-white border shadow-sm">
                <div class="inner">
                    <h3 class="text-warning">{{ $stats['pending_reviews'] }}</h3>
                    <p>Pending Import Reviews</p>
                </div>
                <div class="icon"><i class="fas fa-tasks text-warning" style="opacity: 0.25;"></i></div>
                <a href="{{ route('admin.imports.pending') }}" class="small-box-footer bg-warning text-dark font-weight-bold">Review Changes <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Orders -->
        <div class="col-lg-7">
            <div class="card card-shivam shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-receipt text-danger mr-1"></i> Recent Orders</h3>
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-xs btn-outline-danger ml-auto">View All</a>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead class="bg-light">
                            <tr>
                                <th>Order #</th>
                                <th>Customer / Shop</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>PDF</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentOrders as $order)
                                <tr>
                                    <td class="font-weight-bold">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-danger">{{ $order->order_number }}</a>
                                    </td>
                                    <td>
                                        <div>{{ $order->customer_name }}</div>
                                        <span class="text-muted">{{ $order->shop_name ?: $order->mobile }}</span>
                                    </td>
                                    <td>{{ $order->total_quantity }} pcs</td>
                                    <td>
                                        @if($order->price_authorized)
                                            ₹{{ number_format((float) $order->total_amount, 2) }}
                                        @else
                                            <span class="text-muted">Hidden</span>
                                        @endif
                                    </td>
                                    <td><span class="badge {{ $order->status_badge_class }}">{{ $order->status }}</span></td>
                                    <td>
                                        <a href="{{ route('admin.orders.pdf', $order) }}" class="btn btn-xs btn-outline-danger"><i class="fas fa-file-pdf"></i></a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-3 text-muted">No orders placed yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Price Access Requests + Pending Imports -->
        <div class="col-lg-5">
            <div class="card shadow-sm" style="border-top: 3px solid #5B21B6;">
                <div class="card-header bg-white d-flex align-items-center">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-key mr-1" style="color: #5B21B6;"></i> Price Access Requests ({{ $stats['price_requests'] }})</h3>
                    <a href="{{ route('admin.customers.index', ['filter' => 'price_pending']) }}" class="btn btn-xs btn-outline-secondary ml-auto">All Requests</a>
                </div>
                <div class="card-body p-0">
                    @if($pendingPriceRequests->isEmpty())
                        <div class="p-3 text-muted small text-center">No pending price access requests.</div>
                    @else
                        <ul class="list-group list-group-flush small">
                            @foreach($pendingPriceRequests as $reqUser)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="font-weight-bold">{{ $reqUser->name }} <span class="text-muted">({{ $reqUser->shop_name ?: $reqUser->business_type }})</span></div>
                                        <div class="text-muted">{{ $reqUser->mobile ?: $reqUser->email }}</div>
                                    </div>
                                    <form action="{{ route('admin.customers.toggle-price-access', $reqUser) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-xs btn-success"><i class="fas fa-check mr-1"></i> Approve Price</button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex align-items-center">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-clock text-warning mr-1"></i> Pending Import Reviews</h3>
                    <a href="{{ route('admin.imports.pending') }}" class="btn btn-xs btn-outline-warning ml-auto text-dark">Review All</a>
                </div>
                <div class="card-body p-0">
                    @if($pendingImportItems->isEmpty())
                        <div class="p-3 text-muted small text-center">No pending bulk import reviews.</div>
                    @else
                        <ul class="list-group list-group-flush small">
                            @foreach($pendingImportItems as $item)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <code>{{ $item->sku }}</code>
                                        <span class="badge badge-{{ $item->action_type === 'create' ? 'info' : 'warning' }}">{{ strtoupper($item->action_type) }}</span>
                                        <div class="text-muted">{{ $item->new_data['name'] ?? '' }}</div>
                                    </div>
                                    <div class="text-right">
                                        @if($item->old_price !== null)
                                            <span class="text-muted text-decoration-line-through">₹{{ $item->old_price }}</span> &rarr;
                                        @endif
                                        <strong class="text-danger">₹{{ $item->new_price }}</strong>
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
