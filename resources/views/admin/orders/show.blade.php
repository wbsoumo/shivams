@extends('layouts.admin')

@section('title', 'Order '.$order->order_number)
@section('page_title', 'Order Details: '.$order->order_number)

@section('page_actions')
    <a href="{{ route('admin.orders.pdf', $order) }}" class="btn btn-sm btn-shivam mr-1">
        <i class="fas fa-file-pdf mr-1"></i> Download Order PDF
    </a>
    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-light border">Back to Orders</a>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card card-shivam shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold">Order Items ({{ $order->items->count() }})</h3>
                    <span class="badge {{ $order->status_badge_class }} px-3 py-1">{{ $order->status }}</span>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-bordered mb-0 small">
                        <thead class="bg-light">
                            <tr>
                                <th>#</th>
                                <th>SKU</th>
                                <th>Product</th>
                                <th class="text-center">Quantity</th>
                                <th class="text-right">Unit Price</th>
                                <th class="text-right">Line Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $anyVisible = $order->price_authorized || $order->items->contains(fn ($i) => (bool) $i->price_visible);
                            @endphp
                            @foreach($order->items as $idx => $item)
                                @php $itemVisible = $item->price_visible ?? $order->price_authorized; @endphp
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td><code>{{ $item->sku }}</code></td>
                                    <td class="font-weight-bold">
                                        {{ $item->product_name }}
                                        @if($item->category_name)
                                            <div class="text-muted font-weight-normal" style="font-size: 11px;">{{ $item->category_name }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $item->quantity }} {{ $item->unit }}</td>
                                    <td class="text-right">
                                        @if($itemVisible)
                                            ₹{{ number_format((float) $item->unit_price, 2) }}
                                        @else
                                            <span class="text-muted">Hidden</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-weight-bold">
                                        @if($itemVisible)
                                            ₹{{ number_format((float) $item->line_total, 2) }}
                                        @else
                                            <span class="text-muted">Hidden</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="5" class="text-right">Total Quantity: {{ $order->total_quantity }} pcs &bull; Grand Total:</th>
                                <th class="text-right text-danger h6 mb-0">
                                    {{ $anyVisible ? '₹'.number_format((float) $order->total_amount, 2) : 'Price Hidden' }}
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white"><h3 class="card-title font-weight-bold">Customer &amp; Delivery Info</h3></div>
                <div class="card-body row small">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Name:</strong> {{ $order->customer_name }}</p>
                        <p class="mb-1"><strong>Shop Name:</strong> {{ $order->shop_name ?: '—' }}</p>
                        <p class="mb-1"><strong>Mobile:</strong> {{ $order->mobile }}</p>
                        <p class="mb-1"><strong>Email:</strong> {{ $order->email ?: '—' }}</p>
                        @if($order->user)
                            <a href="{{ route('admin.customers.show', $order->user) }}" class="btn btn-xs btn-outline-primary mt-1">View Customer Profile</a>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Address:</strong> {{ $order->address }}</p>
                        <p class="mb-1"><strong>Location:</strong> {{ collect([$order->city, $order->state, $order->pincode])->filter()->implode(', ') }}</p>
                        <p class="mb-1"><strong>Date/Time:</strong> {{ $order->created_at->format('d M Y, h:i A') }}</p>
                        @if($order->order_notes)
                            <div class="p-2 bg-light border rounded mt-2"><strong>Customer Notes:</strong> {{ $order->order_notes }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm" style="border-top: 3px solid #5B21B6;">
                <div class="card-header bg-white"><h3 class="card-title font-weight-bold">Update Order Status</h3></div>
                <div class="card-body">
                    <form action="{{ route('admin.orders.status', $order) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="form-group">
                            <label class="small font-weight-bold">Order Status</label>
                            <select name="status" class="form-control">
                                @foreach($statuses as $st)
                                    <option value="{{ $st }}" {{ $order->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="small font-weight-bold">Internal Admin Notes</label>
                            <textarea name="admin_notes" rows="3" class="form-control" placeholder="Transport LR number, dispatch remarks...">{{ old('admin_notes', $order->admin_notes) }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-shivam btn-block font-weight-bold">
                            <i class="fas fa-save mr-1"></i> Save Status &amp; Refresh PDF
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
