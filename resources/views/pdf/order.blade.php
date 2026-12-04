<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order {{ $order->order_number }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1F2937;
            font-size: 12px;
            line-height: 1.45;
            margin: 0;
            padding: 18px;
        }
        .header-box {
            border-bottom: 3px solid #D91E2A;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header-table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 22px; font-weight: bold; color: #D91E2A; letter-spacing: 0.4px; }
        .tagline { font-size: 10px; color: #5B21B6; font-weight: bold; margin-top: 2px; }
        .meta-box {
            background: #F9FAFB;
            border: 1px solid #E5E7EB;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 14px;
        }
        .meta-table { width: 100%; border-collapse: collapse; }
        .meta-table td { vertical-align: top; width: 50%; padding: 2px 6px; font-size: 11px; }
        .section-title {
            font-size: 10px;
            text-transform: uppercase;
            color: #5B21B6;
            font-weight: bold;
            margin-bottom: 4px;
            letter-spacing: 0.5px;
        }
        .cat-heading {
            background: #1F1B2E;
            color: #FFFFFF;
            padding: 6px 10px;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 0.4px;
            margin-top: 12px;
            margin-bottom: 0;
            border-left: 4px solid #D91E2A;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.items th {
            background: #F3F4F6;
            color: #1F2937;
            padding: 7px 8px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            border: 1px solid #D1D5DB;
        }
        table.items td {
            padding: 7px 8px;
            border: 1px solid #E5E7EB;
            font-size: 11px;
        }
        table.items tr:nth-child(even) td { background: #FAFAFA; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .summary-box {
            width: 300px;
            margin-left: auto;
            margin-top: 14px;
            border: 1px solid #D1D5DB;
            border-radius: 6px;
            overflow: hidden;
        }
        .summary-table { width: 100%; border-collapse: collapse; }
        .summary-table td {
            padding: 7px 10px;
            border-bottom: 1px solid #E5E7EB;
            font-size: 11px;
        }
        .summary-table tr:last-child td {
            border-bottom: none;
            background: #FEF2F2;
            color: #991B1B;
            font-size: 13px;
            font-weight: bold;
        }
        .notes {
            margin-top: 14px;
            padding: 9px 12px;
            background: #FFFBEB;
            border: 1px solid #FDE68A;
            font-size: 11px;
            border-radius: 6px;
        }
        .footer {
            margin-top: 22px;
            padding-top: 10px;
            border-top: 1px solid #E5E7EB;
            font-size: 10px;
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
    @endphp

    <div class="header-box">
        <table class="header-table">
            <tr>
                <td>
                    <div class="brand">{{ strtoupper($siteName) }}</div>
                    <div class="tagline">MOBILE ACCESSORIES ORDER SUMMARY</div>
                    <div style="font-size: 10px; color: #4B5563; margin-top: 2px;">
                        {{ $settings['contact_address'] ?? $settings['company_address'] ?? 'A.N Road Dukh Harni Mandir Gaya 823001' }}
                        @if(!empty($settings['contact_phone'] ?? $settings['support_phone'] ?? ''))
                            <br>Ph: {{ $settings['contact_phone'] ?? $settings['support_phone'] }}
                        @endif
                        @if(!empty($settings['contact_email']))
                            &bull; Email: {{ $settings['contact_email'] }}
                        @endif
                        @if(!empty($settings['gst_info']))
                            <br>{{ $settings['gst_info'] }}
                        @endif
                    </div>
                </td>
                <td class="text-right">
                    <div style="font-size: 15px; font-weight: bold; color: #111827;">ORDER SUMMARY</div>
                    <div><strong>Order No:</strong> {{ $order->order_number }}</div>
                    <div><strong>Date:</strong> {{ $order->created_at?->format('d M Y, h:i A') }}</div>
                    <div><strong>Status:</strong> {{ $order->status }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="meta-box">
        <table class="meta-table">
            <tr>
                <td>
                    <div class="section-title">Customer / Party Details</div>
                    <div><strong>Name:</strong> {{ $order->customer_name }}</div>
                    @if($order->shop_name)
                        <div><strong>Shop / Firm:</strong> {{ $order->shop_name }}</div>
                    @endif
                    <div><strong>Mobile:</strong> {{ $order->mobile }}</div>
                    @if($order->email)
                        <div><strong>Email:</strong> {{ $order->email }}</div>
                    @endif
                </td>
                <td>
                    <div class="section-title">Delivery Address</div>
                    <div>{{ $order->address }}</div>
                    <div>{{ collect([$order->city, $order->state, $order->pincode])->filter()->implode(', ') }}</div>
                    @if($order->user?->gst_number)
                        <div><strong>GSTIN:</strong> {{ $order->user->gst_number }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    @php $catSeq = 0; @endphp
    @foreach($nonEmptyGroups as $categoryTitle => $categoryItems)
        @php $catSeq++; @endphp
        <div class="cat-heading">{{ sprintf('CATEGORY %02d', $catSeq) }} &ndash; {{ $categoryTitle }} ({{ $categoryItems->sum('quantity') }} pcs)</div>
        <table class="items">
            <thead>
                <tr>
                    <th style="width: 48%;">Product / Model</th>
                    <th style="width: 14%;" class="text-center">Qty</th>
                    <th style="width: 18%;" class="text-right">Rate</th>
                    <th style="width: 20%;" class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($categoryItems as $item)
                    @php $itemVisible = $item->price_visible ?? $order->price_authorized; @endphp
                    <tr>
                        <td>
                            <strong>{{ $item->product_name }}</strong><br>
                            <span style="color: #6B7280; font-size: 9px;">Model No: {{ $item->model_number ?: ($item->product?->display_model_number ?: $item->sku) }}</span>
                        </td>
                        <td class="text-center">{{ $item->quantity }} {{ $item->unit }}</td>
                        <td class="text-right">
                            {{ $itemVisible ? $currency.number_format((float) $item->unit_price, 2) : 'Hidden' }}
                        </td>
                        <td class="text-right">
                            <strong>{{ $itemVisible ? $currency.number_format((float) $item->line_total, 2) : 'Hidden' }}</strong>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <div class="summary-box">
        <table class="summary-table">
            <tr>
                <td><strong>Total Items / Qty</strong></td>
                <td class="text-right">{{ $order->total_items }} items &bull; {{ $order->total_quantity }} pcs</td>
            </tr>
            <tr>
                <td><strong>Subtotal</strong></td>
                <td class="text-right">{{ $anyVisiblePrice ? $currency.number_format($subtotal, 2) : 'Price Hidden' }}</td>
            </tr>
            <tr>
                <td><strong>Discount / Other Charges</strong></td>
                <td class="text-right">{{ $anyVisiblePrice ? $currency.number_format($discount, 2) : 'N/A' }}</td>
            </tr>
            @if($anyVisiblePrice && ($gstPercent > 0 || $gstAmount > 0))
                <tr>
                    <td><strong>GST ({{ rtrim(rtrim(number_format($gstPercent, 2), '0'), '.') }}%)</strong></td>
                    <td class="text-right">{{ $currency.number_format($gstAmount, 2) }}</td>
                </tr>
            @endif
            @if($anyVisiblePrice && $otherCharges > 0)
                <tr>
                    <td><strong>Shipping / Packing Charges</strong></td>
                    <td class="text-right">{{ $currency.number_format($otherCharges, 2) }}</td>
                </tr>
            @endif
            <tr>
                <td><strong>GRAND TOTAL</strong></td>
                <td class="text-right">{{ $anyVisiblePrice ? $currency.number_format($grandTotal, 2) : 'Quote on Request' }}</td>
            </tr>
        </table>
    </div>

    @if($order->order_notes)
        <div class="notes">
            <strong>Customer Order Notes:</strong> {{ $order->order_notes }}
        </div>
    @endif

    <div class="footer">
        Generated automatically by {{ $siteName }} Wholesale Portal. Prices depend on category visibility settings at time of order.
    </div>
</body>
</html>
