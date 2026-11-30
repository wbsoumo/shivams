@extends('layouts.admin')

@section('title', 'Orders & PDFs')
@section('page_title', 'Orders Management')

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-header bg-white">
            <form method="GET" action="{{ route('admin.orders.index') }}" class="row align-items-center">
                <div class="col-md-4 mb-2 mb-md-0">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Order #, customer name, shop, mobile...">
                </div>
                <div class="col-md-2 mb-2 mb-md-0">
                    <select name="status" class="form-control form-control-sm">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 mb-2 mb-md-0">
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm" title="From Date">
                </div>
                <div class="col-md-2 mb-2 mb-md-0">
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm" title="To Date">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-dark">Filter</button>
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-light border">Reset</a>
                </div>
            </form>
        </div>

        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0 small">
                <thead class="bg-light">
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
                            <td class="font-weight-bold">
                                <a href="{{ route('admin.orders.show', $order) }}" class="text-danger">{{ $order->order_number }}</a>
                            </td>
                            <td>{{ $order->created_at->format('d M Y, h:i A') }}</td>
                            <td>
                                <div class="font-weight-bold">{{ $order->customer_name }}</div>
                                <span class="text-muted">{{ $order->shop_name }}</span>
                            </td>
                            <td>{{ $order->mobile }}</td>
                            <td>{{ $order->total_quantity }} pcs ({{ $order->items_count }})</td>
                            <td>
                                @if($order->price_authorized)
                                    <strong class="text-danger">₹{{ number_format((float) $order->total_amount, 2) }}</strong>
                                @else
                                    <span class="badge badge-light border">Price Hidden</span>
                                @endif
                            </td>
                            <td><span class="badge {{ $order->status_badge_class }}">{{ $order->status }}</span></td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-xs btn-outline-dark">View</a>
                                <a href="{{ route('admin.orders.pdf', $order) }}" class="btn btn-xs btn-outline-danger"><i class="fas fa-file-pdf"></i> PDF</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-4 text-muted">No orders match your filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="card-footer bg-white d-flex justify-content-end">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
