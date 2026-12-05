<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order {{ $order->order_number }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1F2937;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
            padding: 18px 22px;
            background: #FFFFFF;
        }
        .pdf-logo-wrap {
            text-align: center;
            margin-bottom: 14px;
        }
        .pdf-logo-img {
            max-height: 48px;
            width: auto;
        }
        .pdf-brand-text {
            font-size: 24px;
            font-weight: bold;
            color: #D91E2A;
            letter-spacing: 0.6px;
        }
        .pdf-accent-bar {
            width: 38px;
            height: 3px;
            background: #D91E2A;
            margin: 6px auto 0;
            border-radius: 3px;
        }
        .pdf-meta-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px 0;
            margin: 0 -10px 14px;
        }
        .pdf-meta-col {
            width: 50%;
            vertical-align: top;
        }
        .pdf-card-customer {
            background: #FFF1F2;
            border: 1px solid #FECDD3;
            border-radius: 10px;
            padding: 11px 13px;
        }
        .pdf-card-summary {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            padding: 11px 13px;
        }
        .pdf-card-title {
            font-size: 12.5px;
            font-weight: bold;
            margin-bottom: 7px;
        }
        .pdf-card-customer .pdf-card-title {
            color: #B91C1C;
        }
        .pdf-card-summary .pdf-card-title {
            color: #111827;
        }
        .pdf-kv-table {
            width: 100%;
            border-collapse: collapse;
        }
        .pdf-kv-table td {
            padding: 2.5px 0;
            font-size: 10.5px;
            vertical-align: top;
        }
        .pdf-kv-label {
            width: 78px;
            color: #4B5563;
            font-weight: bold;
        }
        .pdf-kv-sep {
            width: 10px;
            color: #6B7280;
            font-weight: bold;
        }
        .pdf-status-pill {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 9.5px;
            font-weight: bold;
        }
        .pdf-status-pending {
            background: #FEF3C7;
            color: #B45309;
        }
        .pdf-status-done {
            background: #DCFCE7;
            color: #15803D;
        }
        .pdf-status-active {
            background: #DBEAFE;
            color: #1D4ED8;
        }
        .pdf-cat-bar {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }
        .pdf-cat-left {
            background: #D91E2A;
            color: #FFFFFF;
            font-size: 11px;
            font-weight: bold;
            padding: 7px 12px;
            border-radius: 7px 0 0 0;
            letter-spacing: 0.3px;
        }
        .pdf-cat-right {
            background: #1F2937;
            color: #FFFFFF;
            font-size: 10.5px;
            font-weight: bold;
            padding: 7px 12px;
            text-align: right;
            width: 120px;
            border-radius: 0 7px 0 0;
        }
        table.pdf-items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        table.pdf-items th {
            background: #F3F4F6;
            color: #1F2937;
            padding: 6px 8px;
            text-align: left;
            font-size: 9.5px;
            font-weight: bold;
            border: 1px solid #E5E7EB;
        }
        table.pdf-items td {
            padding: 6px 8px;
            border: 1px solid #E5E7EB;
            font-size: 10.5px;
            vertical-align: middle;
        }
        table.pdf-items tr:nth-child(even) td {
            background: #FAFAFA;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .pdf-summary-box {
            width: 300px;
            margin-left: auto;
            margin-top: 14px;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            overflow: hidden;
            background: #FFFFFF;
        }
        .pdf-summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .pdf-summary-table td {
            padding: 6px 12px;
            border-bottom: 1px solid #F1F5F9;
            font-size: 10.5px;
        }
        .pdf-summary-table tr.is-grand td {
            border-bottom: none;
            background: #D91E2A;
            color: #FFFFFF;
            font-size: 12px;
            font-weight: bold;
            padding: 8px 12px;
        }
        .pdf-notes {
            margin-top: 12px;
            padding: 8px 12px;
            background: #FFFBEB;
            border: 1px solid #FDE68A;
            font-size: 10px;
            border-radius: 7px;
        }
        .pdf-footer {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #E5E7EB;
            font-size: 9px;
            color: #6B7280;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $siteName = $settings['site_name'] ?? "SHIVAM'S";
        $rawCurrency = $settings['currency_symbol'] ?? '₹';
        $currency = $rawCurrency === '₹' ? 'Rs. ' : $rawCurrency;

        $logoDataUri = null;
        $rawLogoPath = ltrim((string) ($settings['site_logo'] ?? ''), '/');
        if ($rawLogoPath !== '' && \Illuminate\Support\Facades\File::exists(public_path($rawLogoPath))) {
            $fullLogoPath = public_path($rawLogoPath);
            $ext = strtolower(pathinfo($fullLogoPath, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'png' => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'svg' => 'image/svg+xml',
                default => 'image/png',
            };
            if ($ext !== 'webp') {
                $logoDataUri = 'data:'.$mime.';base64,'.base64_encode((string) \Illuminate\Support\Facades\File::get($fullLogoPath));
            }
        }

        $canonicalOrder = [
            'CHARGERS' => ['charger', 'adapter', 'power'],
            'EARPHONES & NECKBANDS' => ['earphone', 'neckband', 'tws', 'earbud', 'headphone', 'audio', 'handsfree', 'speaker'],
            'CABLES' => ['cable', 'cord', 'otg'],
            'BATTERIES' => ['battery', 'batteries', 'power bank', 'powerbank'],
        ];

        $grouped = [];
        foreach (array_keys($canonicalOrder) as $label) {
            $grouped[$label] = collect();
        }
        $otherBuckets = [];

        foreach ($order->items as $item) {
            $rawCat = trim((string) ($item->category_name ?: $item->product?->category?->name ?: 'Other Accessories'));
            $lowerCat = strtolower($rawCat);
            $matched = null;
            foreach ($canonicalOrder as $label => $keywords) {
                foreach ($keywords as $kw) {
                    if (str_contains($lowerCat, $kw)) {
                        $matched = $label;
                        break 2;
                    }
                }
            }

            if ($matched !== null) {
                $grouped[$matched]->push($item);
            } else {
                $otherLabel = strtoupper($rawCat ?: 'OTHER ACCESSORIES');
                if (! isset($otherBuckets[$otherLabel])) {
                    $otherBuckets[$otherLabel] = collect();
                }
                $otherBuckets[$otherLabel]->push($item);
            }
        }

        $nonEmptyGroups = collect($grouped)
            ->merge($otherBuckets)
            ->filter(fn ($bucket) => $bucket->isNotEmpty());

        $anyVisiblePrice = $order->price_authorized || $order->items->contains(fn ($i) => (bool) $i->price_visible);
        $globalGstEnabled = ($settings['gst_enabled'] ?? '1') === '1';
        $subtotal = (float) ($order->subtotal ?: 0);
        $discount = (float) ($order->discount_amount ?: 0);
        $gstPercent = $globalGstEnabled ? (float) ($order->gst_percent ?: 0) : 0.0;
        $gstAmount = $globalGstEnabled ? (float) ($order->gst_amount ?: 0) : 0.0;
        $otherCharges = (float) ($order->other_charges ?: 0);
        $grandTotal = $globalGstEnabled
            ? (float) ($order->total_amount ?: max(0, $subtotal - $discount + $gstAmount + $otherCharges))
            : max(0, $subtotal - $discount + $otherCharges);

        $isDoneStatus = in_array(strtolower((string) $order->status), ['completed', 'delivered'], true);
    @endphp

    <!-- Clean Centered Brand Header (No Top Waves) -->
    <div class="pdf-logo-wrap">
        @if($logoDataUri)
            <img src="{{ $logoDataUri }}" alt="{{ $siteName }}" class="pdf-logo-img">
        @else
            <div class="pdf-brand-text">{{ strtoupper($siteName) }}</div>
        @endif
        <div class="pdf-accent-bar"></div>
    </div>

    <!-- Side-by-Side Customer Details & Order Summary Cards -->
    <table class="pdf-meta-grid">
        <tr>
            <td class="pdf-meta-col">
                <div class="pdf-card-customer">
                    <div class="pdf-card-title">Customer Details</div>
                    <table class="pdf-kv-table">
                        <tr>
                            <td class="pdf-kv-label">Name</td>
                            <td class="pdf-kv-sep">:</td>
                            <td><strong>{{ $order->customer_name }}</strong></td>
                        </tr>
                        @if($order->shop_name)
                            <tr>
                                <td class="pdf-kv-label">Shop / Firm</td>
                                <td class="pdf-kv-sep">:</td>
                                <td>{{ $order->shop_name }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="pdf-kv-label">Mobile</td>
                            <td class="pdf-kv-sep">:</td>
                            <td>{{ $order->mobile }}</td>
                        </tr>
                        @if($order->email)
                            <tr>
                                <td class="pdf-kv-label">Email</td>
                                <td class="pdf-kv-sep">:</td>
                                <td>{{ $order->email }}</td>
                            </tr>
                        @endif
                        @if($order->address || $order->city)
                            <tr>
                                <td class="pdf-kv-label">Address</td>
                                <td class="pdf-kv-sep">:</td>
                                <td>{{ collect([$order->address, $order->city, $order->state, $order->pincode])->filter()->implode(', ') }}</td>
                            </tr>
                        @endif
                        @if($order->user?->gst_number)
                            <tr>
                                <td class="pdf-kv-label">GSTIN</td>
                                <td class="pdf-kv-sep">:</td>
                                <td>{{ $order->user->gst_number }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            </td>

            <td class="pdf-meta-col">
                <div class="pdf-card-summary">
                    <div class="pdf-card-title">Order Summary</div>
                    <table class="pdf-kv-table">
                        <tr>
                            <td class="pdf-kv-label">Order No.</td>
                            <td class="pdf-kv-sep">:</td>
                            <td><strong>{{ $order->order_number }}</strong></td>
                        </tr>
                        <tr>
                            <td class="pdf-kv-label">Order Date</td>
                            <td class="pdf-kv-sep">:</td>
                            <td>{{ $order->created_at?->format('d M Y, h:i A') }}</td>
                        </tr>
                        <tr>
                            <td class="pdf-kv-label">Status</td>
                            <td class="pdf-kv-sep">:</td>
                            <td>
                                @if(!$order->price_authorized)
                                    <span class="pdf-status-pill pdf-status-pending">Quote Pending</span>
                                @elseif($isDoneStatus)
                                    <span class="pdf-status-pill pdf-status-done">{{ $order->status }}</span>
                                @else
                                    <span class="pdf-status-pill pdf-status-active">{{ $order->status }}</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <!-- Category-wise Tables -->
    @php $catSeq = 0; @endphp
    @foreach($nonEmptyGroups as $categoryTitle => $categoryItems)
        @php $catSeq++; @endphp
        <table class="pdf-cat-bar">
            <tr>
                <td class="pdf-cat-left">{{ sprintf('CATEGORY %02d', $catSeq) }} &ndash; {{ $categoryTitle }}</td>
                <td class="pdf-cat-right">Total: {{ $categoryItems->sum('quantity') }} pcs</td>
            </tr>
        </table>

        <table class="pdf-items">
            <thead>
                <tr>
                    <th style="width: 6%;" class="text-center">#</th>
                    <th style="width: 44%;">Product / Model</th>
                    <th style="width: 14%;" class="text-center">Qty</th>
                    <th style="width: 17%;" class="text-right">Rate</th>
                    <th style="width: 19%;" class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($categoryItems->values() as $itemIdx => $item)
                    @php $itemVisible = $item->price_visible ?? $order->price_authorized; @endphp
                    <tr>
                        <td class="text-center">{{ $itemIdx + 1 }}</td>
                        <td>
                            <strong>{{ $item->product_name }}</strong>
                            @php $modelNo = $item->model_number ?: ($item->product?->display_model_number ?: $item->sku); @endphp
                            @if($modelNo)
                                <br><span style="color: #6B7280; font-size: 9px;">Model No: {{ $modelNo }}</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $item->quantity }} {{ $item->unit }}</td>
                        <td class="text-right">
                            {{ $itemVisible ? $currency.number_format((float) $item->unit_price, 2) : '—' }}
                        </td>
                        <td class="text-right">
                            <strong>{{ $itemVisible ? $currency.number_format((float) $item->line_total, 2) : 'Hidden' }}</strong>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <!-- Bottom Totals Card -->
    <div class="pdf-summary-box">
        <table class="pdf-summary-table">
            <tr>
                <td><strong>Total Items</strong></td>
                <td class="text-right"><strong>{{ $order->total_items }} Products</strong></td>
            </tr>
            <tr>
                <td><strong>Total Quantity</strong></td>
                <td class="text-right"><strong>{{ $order->total_quantity }} pcs</strong></td>
            </tr>
            @if($anyVisiblePrice)
                <tr>
                    <td><strong>Subtotal</strong></td>
                    <td class="text-right">{{ $currency }}{{ number_format($subtotal, 2) }}</td>
                </tr>
                <tr>
                    <td><strong>Discount / Other Charges</strong></td>
                    <td class="text-right">{{ $currency }}{{ number_format($discount, 2) }}</td>
                </tr>
                @if($gstPercent > 0 || $gstAmount > 0)
                    <tr>
                        <td><strong>GST ({{ rtrim(rtrim(number_format($gstPercent, 2), '0'), '.') }}%)</strong></td>
                        <td class="text-right">{{ $currency }}{{ number_format($gstAmount, 2) }}</td>
                    </tr>
                @endif
                @if($otherCharges > 0)
                    <tr>
                        <td><strong>Shipping / Packing Charges</strong></td>
                        <td class="text-right">{{ $currency }}{{ number_format($otherCharges, 2) }}</td>
                    </tr>
                @endif
            @endif
            <tr class="is-grand">
                <td>GRAND TOTAL</td>
                <td class="text-right">{{ $anyVisiblePrice ? $currency.number_format($grandTotal, 2) : 'Quote on Request' }}</td>
            </tr>
        </table>
    </div>

    @if($order->order_notes)
        <div class="pdf-notes">
            <strong>Customer Order Notes:</strong> {{ $order->order_notes }}
        </div>
    @endif

    <div class="pdf-footer">
        {{ $settings['contact_address'] ?? $settings['company_address'] ?? 'A.N Road Dukh Harni Mandir Gaya 823001' }}
        @if(!empty($settings['contact_phone'] ?? $settings['support_phone'] ?? ''))
            &bull; Ph: {{ $settings['contact_phone'] ?? $settings['support_phone'] }}
        @endif
        @if(!empty($settings['gst_info']))
            &bull; {{ $settings['gst_info'] }}
        @endif
    </div>
</body>
</html>
