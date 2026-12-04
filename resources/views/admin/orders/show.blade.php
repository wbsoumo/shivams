@extends('layouts.admin')

@section('title', 'Order '.$order->order_number)
@section('page_title', 'Order Details: '.$order->order_number)

@section('page_actions')
    <form action="{{ route('admin.orders.regenerate-pdf', $order) }}" method="POST" class="d-inline mr-1">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-dark">
            <i class="fas fa-sync-alt mr-1"></i> Regenerate PDF
        </button>
    </form>
    <a href="{{ route('admin.orders.pdf', $order) }}" class="btn btn-sm btn-shivam mr-1">
        <i class="fas fa-file-pdf mr-1"></i> Download Order PDF
    </a>
    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-light border">Back to Orders</a>
@endsection

@section('content')
    @if($errors->any())
        <div class="alert alert-danger small">
            <ul class="mb-0 pl-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $anyVisible = $order->price_authorized || $order->items->contains(fn ($i) => (bool) $i->price_visible);
        $allVisible = $order->items->isNotEmpty() && $order->items->every(fn ($i) => (bool) ($i->price_visible ?? $order->price_authorized));
    @endphp

    <form action="{{ route('admin.orders.update', $order) }}" method="POST" id="shvAdminOrderForm">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-lg-8">
                <div class="card card-shivam shadow-sm">
                    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            <h3 class="card-title font-weight-bold mb-0">Order Items ({{ $order->items->count() }})</h3>
                            <span class="badge {{ $order->status_badge_class }} px-3 py-1">{{ $order->status }}</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
                            <div class="custom-control custom-switch">
                                <input
                                    type="checkbox"
                                    class="custom-control-input"
                                    id="shvRevealAllPrices"
                                    name="reveal_all_prices"
                                    value="1"
                                    {{ old('reveal_all_prices', $allVisible) ? 'checked' : '' }}
                                >
                                <label class="custom-control-label small font-weight-bold text-primary" for="shvRevealAllPrices">
                                    Reveal All Prices
                                </label>
                            </div>
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="shvLoadCatalogPrices">
                                <i class="fas fa-tags mr-1"></i> Load Catalog Prices
                            </button>
                        </div>
                    </div>

                    <div class="card-body p-0 table-responsive">
                        <table class="table table-bordered mb-0 small" id="shvAdminOrderItemsTable">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width: 38px;">#</th>
                                    <th>Model No.</th>
                                    <th>Product</th>
                                    <th class="text-center" style="width: 96px;">Qty</th>
                                    <th class="text-center" style="width: 78px;">Reveal</th>
                                    <th class="text-right" style="width: 122px;">Unit Price (₹)</th>
                                    <th class="text-right" style="width: 118px;">Line Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($order->items as $idx => $item)
                                    @php
                                        $itemVisible = (bool) old("items.{$item->id}.price_visible", $item->price_visible ?? $order->price_authorized);
                                        $catalogPrice = (float) ($item->product?->price ?? 0);
                                        $currentPrice = (float) old("items.{$item->id}.unit_price", $item->unit_price);
                                        $currentQty = (int) old("items.{$item->id}.quantity", $item->quantity);
                                        $displayModel = $item->model_number ?: ($item->product?->display_model_number ?: $item->sku);
                                    @endphp
                                    <tr class="shv-order-item-row">
                                        <td>{{ $idx + 1 }}</td>
                                        <td>
                                            <code>{{ $displayModel }}</code>
                                        </td>
                                        <td class="font-weight-bold">
                                            {{ $item->product_name }}
                                            @if($item->category_name)
                                                <div class="text-muted font-weight-normal" style="font-size: 11px;">{{ $item->category_name }}</div>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <input
                                                type="number"
                                                name="items[{{ $item->id }}][quantity]"
                                                value="{{ $currentQty }}"
                                                min="1"
                                                max="100000"
                                                class="form-control form-control-sm text-center font-weight-bold shv-item-qty"
                                            >
                                            <div class="text-muted" style="font-size: 10px;">{{ $item->unit }}</div>
                                        </td>
                                        <td class="text-center align-middle">
                                            <input
                                                type="checkbox"
                                                class="shv-item-reveal"
                                                name="items[{{ $item->id }}][price_visible]"
                                                value="1"
                                                {{ $itemVisible ? 'checked' : '' }}
                                                title="Show price for this item"
                                            >
                                        </td>
                                        <td class="text-right">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                name="items[{{ $item->id }}][unit_price]"
                                                value="{{ number_format($currentPrice, 2, '.', '') }}"
                                                data-catalog-price="{{ number_format($catalogPrice, 2, '.', '') }}"
                                                class="form-control form-control-sm text-right font-weight-bold shv-item-price"
                                            >
                                        </td>
                                        <td class="text-right font-weight-bold align-middle shv-item-line-total">
                                            @if($itemVisible)
                                                ₹{{ number_format($currentPrice * $currentQty, 2) }}
                                            @else
                                                <span class="text-muted">Hidden</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-light">
                                <tr>
                                    <th colspan="6" class="text-right">
                                        Total Quantity: <span id="shvOrderTotalQty">{{ $order->total_quantity }}</span> pcs &bull; Subtotal:
                                    </th>
                                    <th class="text-right" id="shvOrderSubtotal">
                                        {{ $anyVisible ? '₹'.number_format((float) $order->subtotal, 2) : 'Price Hidden' }}
                                    </th>
                                </tr>
                                <tr>
                                    <th colspan="6" class="text-right">Discount:</th>
                                    <th class="text-right text-success" id="shvOrderDiscountDisplay">
                                        -₹{{ number_format((float) $order->discount_amount, 2) }}
                                    </th>
                                </tr>
                                @php
                                    $showGstRow = $globalGstEnabled && (old('gst_toggle_submitted')
                                        ? old('gst_enabled') === '1'
                                        : ((float) $order->gst_percent > 0 || (float) $order->gst_amount > 0));
                                @endphp
                                <tr id="shvOrderGstRow" @if(!$showGstRow) style="display: none;" @endif>
                                    <th colspan="6" class="text-right">
                                        GST (<span id="shvOrderGstPctDisplay">{{ rtrim(rtrim(number_format((float) $order->gst_percent, 2), '0'), '.') ?: '0' }}</span>%):
                                    </th>
                                    <th class="text-right" id="shvOrderGstAmtDisplay">
                                        ₹{{ number_format((float) $order->gst_amount, 2) }}
                                    </th>
                                </tr>
                                <tr>
                                    <th colspan="6" class="text-right">Shipping / Other Charges:</th>
                                    <th class="text-right" id="shvOrderOtherChargesDisplay">
                                        ₹{{ number_format((float) $order->other_charges, 2) }}
                                    </th>
                                </tr>
                                <tr>
                                    <th colspan="6" class="text-right">Grand Total:</th>
                                    <th class="text-right text-danger h6 mb-0" id="shvOrderGrandTotal">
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
                    <div class="card-header bg-white"><h3 class="card-title font-weight-bold">Pricing, GST &amp; Order Status</h3></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label class="small font-weight-bold">Discount (₹)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="discount_amount"
                                id="shvDiscountInput"
                                class="form-control"
                                value="{{ old('discount_amount', number_format((float) $order->discount_amount, 2, '.', '')) }}"
                            >
                        </div>

                        <input type="hidden" name="gst_toggle_submitted" value="1">
                        @if($globalGstEnabled)
                            @php
                                $orderGstChecked = old('gst_toggle_submitted')
                                    ? old('gst_enabled') === '1'
                                    : ((float) $order->gst_percent > 0 || (float) $order->gst_amount > 0);
                            @endphp
                            <div class="form-group">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="custom-control custom-switch">
                                        <input
                                            type="checkbox"
                                            class="custom-control-input"
                                            id="shvGstEnabledSwitch"
                                            name="gst_enabled"
                                            value="1"
                                            @checked($orderGstChecked)
                                        >
                                        <label class="custom-control-label small font-weight-bold" for="shvGstEnabledSwitch">Apply GST</label>
                                    </div>
                                    <span class="text-muted small" id="shvGstPreviewInline">
                                        {{ $orderGstChecked ? '₹' . number_format((float) $order->gst_amount, 2) : 'OFF' }}
                                    </span>
                                </div>
                                <div id="shvGstFieldsWrap" @if(!$orderGstChecked) style="display: none;" @endif>
                                    <label class="small font-weight-bold d-block">GST (%)</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        name="gst_percent"
                                        id="shvGstPercentInput"
                                        class="form-control"
                                        value="{{ old('gst_percent', number_format((float) $order->gst_percent, 2, '.', '')) }}"
                                    >
                                    <div class="d-flex flex-wrap mt-2" style="gap: 6px;">
                                        @foreach([0, 5, 12, 18, 28] as $preset)
                                            <button type="button" class="btn btn-xs btn-outline-secondary shv-gst-preset" data-gst="{{ $preset }}">
                                                {{ $preset }}%
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-light border small text-muted mb-3">
                                <strong>GST is turned OFF globally.</strong>
                                <a href="{{ route('admin.cms.settings') }}" class="font-weight-bold ml-1">Website Settings</a>
                            </div>
                        @endif

                        <div class="form-group">
                            <label class="small font-weight-bold">Shipping / Other Charges (₹)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="other_charges"
                                id="shvOtherChargesInput"
                                class="form-control"
                                value="{{ old('other_charges', number_format((float) $order->other_charges, 2, '.', '')) }}"
                            >
                        </div>

                        <hr>

                        <div class="form-group">
                            <label class="small font-weight-bold">Order Status</label>
                            <select name="status" class="form-control">
                                @foreach($statuses as $st)
                                    <option value="{{ $st }}" {{ old('status', $order->status) === $st ? 'selected' : '' }}>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="small font-weight-bold">Internal Admin Notes</label>
                            <textarea name="admin_notes" rows="3" class="form-control" placeholder="Transport LR number, dispatch remarks...">{{ old('admin_notes', $order->admin_notes) }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-shivam btn-block font-weight-bold">
                            <i class="fas fa-save mr-1"></i> Save Order &amp; Regenerate PDF
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const revealAllToggle = document.getElementById('shvRevealAllPrices');
    const loadCatalogBtn = document.getElementById('shvLoadCatalogPrices');
    const discountInput = document.getElementById('shvDiscountInput');
    const gstEnabledSwitch = document.getElementById('shvGstEnabledSwitch');
    const gstFieldsWrap = document.getElementById('shvGstFieldsWrap');
    const gstSummaryRow = document.getElementById('shvOrderGstRow');
    const gstPreviewInline = document.getElementById('shvGstPreviewInline');
    const gstInput = document.getElementById('shvGstPercentInput');
    const otherChargesInput = document.getElementById('shvOtherChargesInput');

    function fmt(num) {
        return '₹' + Number(num || 0).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function recalcTotals() {
        let totalQty = 0;
        let subtotal = 0;
        let anyVisible = false;

        document.querySelectorAll('.shv-order-item-row').forEach(function (row) {
            const qtyEl = row.querySelector('.shv-item-qty');
            const revealEl = row.querySelector('.shv-item-reveal');
            const priceEl = row.querySelector('.shv-item-price');
            const lineEl = row.querySelector('.shv-item-line-total');

            const qty = Math.max(1, parseInt(qtyEl?.value || '1', 10));
            const price = Math.max(0, parseFloat(priceEl?.value || '0'));
            const visible = Boolean(revealEl?.checked);

            totalQty += qty;
            if (visible) {
                anyVisible = true;
                const line = qty * price;
                subtotal += line;
                if (lineEl) lineEl.innerHTML = fmt(line);
            } else {
                if (lineEl) lineEl.innerHTML = '<span class="text-muted">Hidden</span>';
            }
        });

        const discount = Math.max(0, parseFloat(discountInput?.value || '0'));
        const gstEnabled = Boolean(gstEnabledSwitch && gstEnabledSwitch.checked);
        const gstPct = gstEnabled ? Math.max(0, Math.min(100, parseFloat(gstInput?.value || '0'))) : 0;
        const otherCharges = Math.max(0, parseFloat(otherChargesInput?.value || '0'));

        const taxable = Math.max(0, subtotal - discount);
        const gstAmt = anyVisible && gstEnabled ? (taxable * (gstPct / 100)) : 0;
        const grandTotal = anyVisible ? (taxable + gstAmt + otherCharges) : 0;

        if (gstFieldsWrap) gstFieldsWrap.style.display = gstEnabled ? '' : 'none';
        if (gstSummaryRow) gstSummaryRow.style.display = gstEnabled ? '' : 'none';

        document.getElementById('shvOrderTotalQty').textContent = totalQty;
        document.getElementById('shvOrderSubtotal').textContent = anyVisible ? fmt(subtotal) : 'Price Hidden';
        document.getElementById('shvOrderDiscountDisplay').textContent = '-' + fmt(discount);
        const gstPctEl = document.getElementById('shvOrderGstPctDisplay');
        if (gstPctEl) gstPctEl.textContent = gstPct % 1 === 0 ? String(gstPct) : gstPct.toFixed(2);
        const gstAmtEl = document.getElementById('shvOrderGstAmtDisplay');
        if (gstAmtEl) gstAmtEl.textContent = fmt(gstAmt);
        if (gstPreviewInline) gstPreviewInline.textContent = gstEnabled ? fmt(gstAmt) : 'OFF';
        document.getElementById('shvOrderOtherChargesDisplay').textContent = fmt(otherCharges);
        document.getElementById('shvOrderGrandTotal').textContent = anyVisible ? fmt(grandTotal) : 'Price Hidden';
    }

    revealAllToggle?.addEventListener('change', function () {
        const checked = revealAllToggle.checked;
        document.querySelectorAll('.shv-order-item-row').forEach(function (row) {
            const revealEl = row.querySelector('.shv-item-reveal');
            const priceEl = row.querySelector('.shv-item-price');
            if (revealEl) revealEl.checked = checked;
            if (checked && priceEl && parseFloat(priceEl.value || '0') <= 0) {
                const catPrice = parseFloat(priceEl.dataset.catalogPrice || '0');
                if (catPrice > 0) priceEl.value = catPrice.toFixed(2);
            }
        });
        recalcTotals();
    });

    loadCatalogBtn?.addEventListener('click', function () {
        if (revealAllToggle) revealAllToggle.checked = true;
        document.querySelectorAll('.shv-order-item-row').forEach(function (row) {
            const revealEl = row.querySelector('.shv-item-reveal');
            const priceEl = row.querySelector('.shv-item-price');
            if (revealEl) revealEl.checked = true;
            if (priceEl) {
                const catPrice = parseFloat(priceEl.dataset.catalogPrice || '0');
                if (catPrice > 0) priceEl.value = catPrice.toFixed(2);
            }
        });
        recalcTotals();
    });

    document.querySelectorAll('.shv-item-reveal').forEach(function (cb) {
        cb.addEventListener('change', function () {
            const row = cb.closest('.shv-order-item-row');
            const priceEl = row?.querySelector('.shv-item-price');
            if (cb.checked && priceEl && parseFloat(priceEl.value || '0') <= 0) {
                const catPrice = parseFloat(priceEl.dataset.catalogPrice || '0');
                if (catPrice > 0) priceEl.value = catPrice.toFixed(2);
            }
            if (revealAllToggle) {
                const all = Array.from(document.querySelectorAll('.shv-item-reveal')).every(c => c.checked);
                revealAllToggle.checked = all;
            }
            recalcTotals();
        });
    });

    document.querySelectorAll('.shv-item-qty, .shv-item-price').forEach(function (el) {
        el.addEventListener('input', recalcTotals);
    });

    gstEnabledSwitch?.addEventListener('change', recalcTotals);

    [discountInput, gstInput, otherChargesInput].forEach(function (el) {
        el?.addEventListener('input', recalcTotals);
    });

    document.querySelectorAll('.shv-gst-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (gstInput) {
                gstInput.value = parseFloat(btn.dataset.gst || '0').toFixed(2);
                recalcTotals();
            }
        });
    });

    recalcTotals();
});
</script>
@endpush
