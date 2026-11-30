@extends('layouts.admin')

@section('title', 'Orders & PDFs')
@section('page_title', 'Orders & PDFs')
@section('page_subtitle', 'Track customer orders, update fulfillment statuses & download generated order PDFs')

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" action="{{ route('admin.orders.index') }}" class="shv-filter-bar">
                <div class="shv-filter-grow">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search Order #, customer name, shop, mobile...">
                </div>
                <div class="shv-filter-select" style="flex: 0 1 160px;">
                    <select name="status" class="form-control">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="flex: 0 1 150px;">
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control" title="From Date">
                </div>
                <div style="flex: 0 1 150px;">
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control" title="To Date">
                </div>
                <button type="submit" class="btn btn-sm btn-dark">Filter</button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-light border">Reset</a>
            </form>
        </div>

        <div class="card-body p-0 table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date &amp; Time</th>
                        <th>Customer &amp; Shop</th>
                        <th>Mobile</th>
                        <th>Qty</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td class="font-weight-bold tabular-nums">
                                <a href="{{ route('admin.orders.show', $order) }}" class="text-danger">{{ $order->order_number }}</a>
                            </td>
                            <td class="tabular-nums small text-muted">{{ $order->created_at->format('d M Y, h:i A') }}</td>
                            <td>
                                <div class="font-weight-bold">{{ $order->customer_name }}</div>
                                <div class="small text-muted">{{ $order->shop_name ?: '—' }}</div>
                            </td>
                            <td class="tabular-nums">{{ $order->mobile }}</td>
                            <td class="tabular-nums">{{ $order->total_quantity }} pcs <span class="text-muted small">({{ $order->items_count }})</span></td>
                            <td class="tabular-nums font-weight-bold">
                                @if($order->price_authorized)
                                    <span class="text-danger">₹{{ number_format((float) $order->total_amount, 2) }}</span>
                                @else
                                    <span class="badge badge-soft-purple">Price Hidden</span>
                                @endif
                            </td>
                            <td><span class="badge {{ $order->status_badge_class }}">{{ $order->status }}</span></td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-xs btn-light border text-dark">View</a>
                                <a href="{{ route('admin.orders.pdf', $order) }}" class="btn btn-xs btn-light border text-danger"><i class="fas fa-file-pdf"></i> PDF</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-5 text-muted">No orders match your filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="card-footer d-flex justify-content-end">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
