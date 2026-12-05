@extends('layouts.admin')

@section('title', $customer->name.' — Customer Access & Control')
@section('page_title', $customer->name.' — Customer Control Center')
@section('page_subtitle', ($customer->shop_name ? $customer->shop_name.' • ' : '').ucfirst($customer->business_type).' Account • Manage Pricing, Blocks & Order History')

@section('page_actions')
    <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-sm btn-light border mr-1"><i class="fas fa-edit mr-1"></i> Edit Details</a>
    <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-light border">Back to Customers</a>
@endsection

@section('content')
    <!-- Plain-English Current Status Overview Banner -->
    <div class="alert {{ $customer->hasAnyRestriction() ? 'alert-warning' : 'alert-light border' }} shadow-sm mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 12px;">
            <div>
                <div class="font-weight-bold mb-1">
                    @if($customer->isFullyBlocked())
                        <i class="fas fa-ban text-danger mr-1"></i> This account is FULLY BLOCKED (Suspended) — Customer cannot log in or perform any actions.
                    @elseif($customer->hasAnyRestriction())
                        <i class="fas fa-exclamation-triangle text-danger mr-1"></i> Active Restrictions:
                        {{ implode(' • ', $customer->activeRestrictionLabels()) }}
                    @else
                        <i class="fas fa-check-circle text-success mr-1"></i> This account is ACTIVE with normal access.
                    @endif
                </div>
                <div class="small text-muted">
                    <strong>Current Price Permission:</strong> {{ $customer->price_tier_label }}
                    @if($customer->block_reason)
                        &nbsp;&bull;&nbsp; <span class="text-danger"><strong>Block Reason Shown to User:</strong> {{ $customer->block_reason }}</span>
                    @endif
                </div>
            </div>
            <div class="d-flex flex-wrap" style="gap: 6px;">
                <span class="badge {{ $customer->isLoginBlocked() ? 'badge-danger' : 'badge-success' }} px-2 py-1">
                    Login: {{ $customer->isLoginBlocked() ? 'BLOCKED' : 'Allowed' }}
                </span>
                <span class="badge {{ $customer->isOrderBlocked() ? 'badge-danger' : 'badge-success' }} px-2 py-1">
                    New Orders: {{ $customer->isOrderBlocked() ? 'BLOCKED' : 'Allowed' }}
                </span>
                <span class="badge {{ $customer->isPriceBlocked() ? 'badge-danger' : ($customer->price_access ? 'badge-primary' : 'badge-secondary') }} px-2 py-1">
                    Prices: {{ $customer->isPriceBlocked() ? 'BLOCKED' : $customer->price_tier_label }}
                </span>
                <span class="badge {{ $customer->stock_access ? 'badge-success' : 'badge-secondary' }} px-2 py-1">
                    Stock Qty: {{ $customer->stock_access ? 'Visible' : 'Hidden' }}
                </span>
                <span class="badge {{ $customer->isProfileEditBlocked() ? 'badge-danger' : 'badge-success' }} px-2 py-1">
                    Profile Edit: {{ $customer->isProfileEditBlocked() ? 'BLOCKED' : 'Allowed' }}
                </span>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Left Column: Profile Summary & Price Tier Controls -->
        <div class="col-lg-5">
            <!-- Card 1: Price Permission & Tier (WP / RP / Both) -->
            <div class="card card-shivam shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-tags mr-1" style="color: #5B21B6;"></i> Step 1: Price Access (WP / RP / Both)</h3>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">
                        Choose which product prices this customer sees across the storefront, cart, and order billing.
                    </p>

                    @php $currTier = $customer->price_access ? ($customer->price_tier ?: 'default') : 'off'; @endphp
                    <form action="{{ route('admin.customers.price-tier', $customer) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="list-group mb-3 small">
                            <label class="list-group-item list-group-item-action d-flex align-items-start mb-0" style="cursor: pointer; gap: 10px;">
                                <input type="radio" name="price_tier" value="off" class="mt-1" {{ $currTier === 'off' ? 'checked' : '' }}>
                                <div>
                                    <div class="font-weight-bold text-dark">OFF — Hide Prices</div>
                                    <div class="text-muted">Customer can submit orders on request; prices stay hidden (unless Category Toggle is ON publicly).</div>
                                </div>
                            </label>
                            <label class="list-group-item list-group-item-action d-flex align-items-start mb-0" style="cursor: pointer; gap: 10px;">
                                <input type="radio" name="price_tier" value="wp" class="mt-1" {{ $currTier === 'wp' ? 'checked' : '' }}>
                                <div>
                                    <div class="font-weight-bold text-danger">Wholesale Price (WP) Only</div>
                                    <div class="text-muted">Shows wholesale rate only and bills orders at WP. Retail price is hidden.</div>
                                </div>
                            </label>
                            <label class="list-group-item list-group-item-action d-flex align-items-start mb-0" style="cursor: pointer; gap: 10px;">
                                <input type="radio" name="price_tier" value="rp" class="mt-1" {{ $currTier === 'rp' ? 'checked' : '' }}>
                                <div>
                                    <div class="font-weight-bold text-primary">Retail Price (RP) Only</div>
                                    <div class="text-muted">Shows retail rate only and bills orders at RP. Wholesale price is hidden.</div>
                                </div>
                            </label>
                            <label class="list-group-item list-group-item-action d-flex align-items-start mb-0" style="cursor: pointer; gap: 10px;">
                                <input type="radio" name="price_tier" value="both" class="mt-1" {{ $currTier === 'both' ? 'checked' : '' }}>
                                <div>
                                    <div class="font-weight-bold" style="color: #5B21B6;">Both WP &amp; RP — Show All Prices</div>
                                    <div class="text-muted">Displays Wholesale Price with Retail Price in brackets: <code>₹WP (RP: ₹RP)</code> and bills at WP.</div>
                                </div>
                            </label>
                            <label class="list-group-item list-group-item-action d-flex align-items-start mb-0" style="cursor: pointer; gap: 10px;">
                                <input type="radio" name="price_tier" value="default" class="mt-1" {{ $currTier === 'default' ? 'checked' : '' }}>
                                <div>
                                    <div class="font-weight-bold text-dark">System Default (Website Settings)</div>
                                    <div class="text-muted">Automatically follows whatever default tier is selected in Admin Website Settings.</div>
                                </div>
                            </label>
                        </div>
                        <button type="submit" class="btn btn-shivam btn-block font-weight-bold">
                            <i class="fas fa-check mr-1"></i> Save Price Permission
                        </button>
                    </form>

                    @if($customer->price_access_note)
                        <div class="alert alert-light border small mt-3 mb-0">
                            <strong>Customer's Request Note:</strong><br>{{ $customer->price_access_note }}
                        </div>
                    @endif

                    <hr class="my-3">
                    <div class="d-flex align-items-center justify-content-between" style="gap: 10px;">
                        <div class="small">
                            <div class="font-weight-bold text-dark"><i class="fas fa-boxes text-success mr-1"></i> Stock Quantity Access</div>
                            <div class="text-muted">Shows <code>In Stock (Qty)</code> on product cards &amp; product page.</div>
                        </div>
                        <form action="{{ route('admin.customers.toggle-stock-access', $customer) }}" method="POST" class="flex-shrink-0">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm {{ $customer->stock_access ? 'btn-success' : 'btn-outline-secondary' }} font-weight-bold">
                                {{ $customer->stock_access ? 'ON (Click to Hide)' : 'OFF (Click to Enable)' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Card 2: Customer Profile Info -->
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-user text-danger mr-1"></i> Business &amp; Contact Details</h3>
                    <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-xs btn-outline-primary ml-auto">Edit</a>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm small mb-0">
                        <tr><th class="text-muted pl-3" style="width: 34%;">Name</th><td>{{ $customer->name }}</td></tr>
                        <tr><th class="text-muted pl-3">Shop / Firm</th><td>{{ $customer->shop_name ?: '—' }}</td></tr>
                        <tr><th class="text-muted pl-3">Business Type</th><td>{{ ucfirst($customer->business_type) }}</td></tr>
                        <tr><th class="text-muted pl-3">Mobile</th><td class="tabular-nums">{{ $customer->mobile ?: '—' }}</td></tr>
                        <tr><th class="text-muted pl-3">Email</th><td>{{ $customer->email ?: '—' }}</td></tr>
                        <tr><th class="text-muted pl-3">GSTIN</th><td>{{ $customer->gst_number ?: '—' }}</td></tr>
                        <tr><th class="text-muted pl-3">Address</th><td>{{ $customer->address ?: '—' }}</td></tr>
                        <tr><th class="text-muted pl-3">City / State</th><td>{{ collect([$customer->city, $customer->state, $customer->pincode])->filter()->implode(', ') ?: '—' }}</td></tr>
                        <tr><th class="text-muted pl-3">Joined On</th><td>{{ $customer->created_at->format('d M Y, h:i A') }}</td></tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Column: Specific Task Blocking & Order History -->
        <div class="col-lg-7">
            <!-- Card 3: Task Restrictions & Block Controls -->
            <div class="card shadow-sm mb-4" style="border-top: 3px solid #D91E2A;">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-shield-alt text-danger mr-1"></i> Step 2: Task Restrictions &amp; Block Controls</h3>
                    @if($customer->hasAnyRestriction())
                        <form action="{{ route('admin.customers.restrictions', $customer) }}" method="POST" class="ml-auto">
                            @csrf @method('PATCH')
                            <input type="hidden" name="preset" value="unblock_all">
                            <button type="submit" class="btn btn-xs btn-success font-weight-bold">
                                <i class="fas fa-unlock mr-1"></i> Unblock Everything
                            </button>
                        </form>
                    @endif
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">
                        Pick a quick block mode below or customize exactly which tasks are blocked. The reason you enter will be shown directly to the customer whenever they attempt that blocked task.
                    </p>

                    <div class="mb-3">
                        <div class="small font-weight-bold text-uppercase text-muted mb-2">Quick Select Mode:</div>
                        <div class="d-flex flex-wrap" style="gap: 6px;">
                            <button type="button" class="btn btn-xs btn-outline-success shv-block-preset" data-preset="unblock_all">Active (No Block)</button>
                            <button type="button" class="btn btn-xs btn-outline-danger shv-block-preset" data-preset="full_block">Fully Block Account</button>
                            <button type="button" class="btn btn-xs btn-outline-warning text-dark shv-block-preset" data-preset="login_only">Only Login Block</button>
                            <button type="button" class="btn btn-xs btn-outline-warning text-dark shv-block-preset" data-preset="orders_only">New Order Place Block</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary shv-block-preset" data-preset="price_only">Price Viewing Block</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary shv-block-preset" data-preset="profile_only">Profile Edit Block</button>
                        </div>
                    </div>

                    <form action="{{ route('admin.customers.restrictions', $customer) }}" method="POST" id="shvRestrictionsForm">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="preset" value="custom" id="shvBlockPresetInput">

                        <div class="row small mb-3">
                            <div class="col-md-6 mb-2">
                                <div class="p-2 border rounded h-100 {{ $customer->isFullyBlocked() ? 'bg-light border-danger' : '' }}">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input shv-block-cb" id="blk_full" name="full_block" value="1" {{ $customer->isFullyBlocked() ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-bold text-danger" for="blk_full">Fully Block (Suspend Account)</label>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 11px;">Logs user out immediately and blocks login, orders, profile &amp; everything.</div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <div class="p-2 border rounded h-100">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input shv-block-cb" id="blk_login" name="block_login" value="1" {{ $customer->block_login ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-bold" for="blk_login">Block Login Only</label>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 11px;">Prevents customer from logging in and signs out active session.</div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <div class="p-2 border rounded h-100">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input shv-block-cb" id="blk_orders" name="block_orders" value="1" {{ $customer->block_orders ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-bold" for="blk_orders">Block New Order Placement</label>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 11px;">User can still log in &amp; view old orders/PDFs, but cannot add to cart or place new orders.</div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <div class="p-2 border rounded h-100">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input shv-block-cb" id="blk_price" name="block_price_access" value="1" {{ $customer->block_price_access ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-bold" for="blk_price">Block Viewing / Requesting Prices</label>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 11px;">Forces prices hidden for this customer even when public/category prices are ON.</div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2 mb-md-0">
                                <div class="p-2 border rounded h-100">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input shv-block-cb" id="blk_profile" name="block_profile_edit" value="1" {{ $customer->block_profile_edit ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-bold" for="blk_profile">Block Profile &amp; Password Edits</label>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 11px;">Makes shop details, GSTIN, address &amp; password read-only in My Account.</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-2 border rounded h-100">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input shv-block-cb" id="blk_inquiry" name="block_inquiry" value="1" {{ $customer->block_inquiry ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-bold" for="blk_inquiry">Block Wholesale Inquiries</label>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 11px;">Prevents submitting wholesale inquiry forms while signed in.</div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="small font-weight-bold">Specific Block Reason (Shown to Customer)</label>
                            <textarea name="block_reason" id="shvBlockReasonInput" rows="2" class="form-control" placeholder="e.g. Previous invoice payment is pending. Please clear dues to resume placing new orders.">{{ old('block_reason', $customer->block_reason) }}</textarea>
                            <div class="d-flex flex-wrap mt-2" style="gap: 6px;">
                                @foreach([
                                    'Pending invoice payment / ledger clearance required.',
                                    'Account under KYC / shop verification.',
                                    'Account suspended due to policy violation.',
                                    'Temporary hold on new bulk orders.',
                                ] as $reasonSuggestion)
                                    <button type="button" class="btn btn-xs btn-light border shv-reason-chip" data-reason="{{ $reasonSuggestion }}">{{ $reasonSuggestion }}</button>
                                @endforeach
                            </div>
                        </div>

                        <button type="submit" class="btn btn-dark font-weight-bold">
                            <i class="fas fa-save mr-1"></i> Save Restrictions &amp; Reason
                        </button>
                    </form>
                </div>
            </div>

            <!-- Card 4: Order History -->
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-receipt text-danger mr-1"></i> Order History ({{ $orders->total() }})</h3>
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
                                    <td class="text-right text-nowrap">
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const presetInput = document.getElementById('shvBlockPresetInput');
    const cbs = {
        full: document.getElementById('blk_full'),
        login: document.getElementById('blk_login'),
        orders: document.getElementById('blk_orders'),
        price: document.getElementById('blk_price'),
        profile: document.getElementById('blk_profile'),
        inquiry: document.getElementById('blk_inquiry'),
    };
    const reasonInput = document.getElementById('shvBlockReasonInput');

    document.querySelectorAll('.shv-block-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const mode = btn.dataset.preset;
            Object.values(cbs).forEach(cb => { if (cb) cb.checked = false; });
            if (mode === 'full_block' && cbs.full) cbs.full.checked = true;
            if (mode === 'login_only' && cbs.login) cbs.login.checked = true;
            if (mode === 'orders_only' && cbs.orders) cbs.orders.checked = true;
            if (mode === 'price_only' && cbs.price) cbs.price.checked = true;
            if (mode === 'profile_only' && cbs.profile) cbs.profile.checked = true;
            if (presetInput) presetInput.value = mode === 'unblock_all' ? 'unblock_all' : 'custom';
            if (mode === 'unblock_all' && reasonInput) reasonInput.value = '';
        });
    });

    document.querySelectorAll('.shv-block-cb').forEach(function (cb) {
        cb.addEventListener('change', function () {
            if (presetInput) presetInput.value = 'custom';
        });
    });

    document.querySelectorAll('.shv-reason-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            if (reasonInput) {
                reasonInput.value = chip.dataset.reason || '';
                reasonInput.focus();
            }
        });
    });
});
</script>
@endpush
