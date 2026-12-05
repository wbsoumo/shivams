@php
    $cardIconThemes = ['rose', 'purple', 'blue', 'green', 'amber'];
    $statusFilter = $statusFilter ?? 'all';
@endphp

@if($recentOrders->isEmpty())
    <div class="shv-acct-card p-5 text-center text-muted small">
        <i class="fas fa-receipt fa-2x mb-2 d-block text-muted"></i>
        @if($statusFilter !== 'all')
            No matching orders found for this filter.
            <div class="mt-2">
                <a href="{{ route('account.section', 'orders') }}" class="text-danger font-weight-bold js-shv-reset-order-filter">Show All Orders</a>
            </div>
        @else
            You haven't placed any orders yet.
        @endif
    </div>
@else
    <div class="shv-acct-orders-stack">
        @foreach($recentOrders as $idx => $order)
            @php
                $theme = $cardIconThemes[$idx % count($cardIconThemes)];
                $isDone = in_array(strtolower((string) $order->status), ['completed', 'delivered'], true);
            @endphp
            <a href="{{ route('account.orders.show', $order) }}" class="shv-acct-order-card">
                <span class="shv-acct-order-icon is-{{ $theme }}">
                    <i class="fas fa-cube"></i>
                </span>

                <div class="shv-acct-order-mid">
                    <div class="shv-acct-order-num">{{ $order->order_number }}</div>
                    <div class="shv-acct-order-meta">
                        <i class="far fa-calendar"></i>
                        <span>{{ $order->created_at->format('d M Y, h:i A') }}</span>
                    </div>
                    <div class="shv-acct-order-meta">
                        <i class="fas fa-cube"></i>
                        <span>{{ number_format((int) $order->total_quantity) }} pcs ({{ $order->items_count }} items)</span>
                    </div>
                </div>

                <div class="shv-acct-order-right">
                    @if(!$order->price_authorized)
                        <span class="shv-acct-order-badge is-pending">
                            <i class="far fa-clock"></i> Quote Pending
                        </span>
                    @elseif($isDone)
                        <span class="shv-acct-order-badge is-completed">
                            <i class="fas fa-check"></i> {{ $order->status }}
                        </span>
                    @else
                        <span class="shv-acct-order-badge is-status">
                            {{ $order->status }}
                        </span>
                    @endif

                    @if($order->price_authorized)
                        <div class="shv-acct-order-amt">
                            {{ $currencySymbol }}{{ number_format((float) $order->total_amount, 0) }}
                        </div>
                    @endif
                </div>

                <i class="fas fa-chevron-right shv-acct-order-chevron"></i>
            </a>
        @endforeach
    </div>

    @if(method_exists($recentOrders, 'hasPages') && $recentOrders->hasPages())
        <div class="mt-3 d-flex justify-content-center js-shv-orders-pagination">
            {{ $recentOrders->links('vendor.pagination.shivams') }}
        </div>
    @endif
@endif
