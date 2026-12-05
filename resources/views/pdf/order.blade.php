<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order {{ $order->order_number }}</title>
    <style>
        @page {
            margin: 18px 22px;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1F2937;
            font-size: 10.5px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
            background: #FFFFFF;
        }
        /* Centered Brand Logo Header (No Top/Bottom Waves) */
        .pdf-logo-wrap {
            text-align: center;
            margin: 2px 0 14px;
        }
        .pdf-logo-img {
            height: 56px;
            width: auto;
        }
        .pdf-brand-text {
            font-size: 25px;
            font-weight: bold;
            color: #D91E2A;
            letter-spacing: 0.6px;
        }
        .pdf-accent-bar {
            width: 40px;
            height: 3px;
            background: #D91E2A;
            margin: 6px auto 0;
            border-radius: 3px;
        }
        /* Top 2-Column Info Cards — Exact Page Width Alignment */
        .pdf-meta-grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 14px;
        }
        .pdf-meta-col {
            width: 48.5%;
            vertical-align: top;
            padding: 11px 13px;
            border-radius: 10px;
        }
        .pdf-meta-spacer {
            width: 3%;
        }
        .pdf-card-customer {
            background: #FFF1F2;
            border: 1px solid #FECDD3;
        }
        .pdf-card-summary {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
        }
        .pdf-card-head-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 7px;
        }
        .pdf-card-head-icon {
            width: 24px;
            vertical-align: middle;
        }
        .pdf-card-head-text {
            vertical-align: middle;
            font-size: 12.5px;
            font-weight: bold;
        }
        .pdf-card-customer .pdf-card-head-text {
            color: #B91C1C;
        }
        .pdf-card-summary .pdf-card-head-text {
            color: #111827;
        }
        .pdf-kv-table {
            width: 100%;
            border-collapse: collapse;
        }
        .pdf-kv-table td {
            padding: 3px 0;
            font-size: 10px;
            vertical-align: middle;
            line-height: 1.35;
        }
        .pdf-kv-ico {
            width: 17px;
            vertical-align: middle;
        }
        .pdf-kv-label {
            width: 74px;
            color: #374151;
            font-weight: bold;
        }
        .pdf-kv-sep {
            width: 10px;
            text-align: center;
            color: #6B7280;
            font-weight: bold;
        }
        .pdf-kv-val {
            color: #111827;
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
        /* Category Header + Rounded Table */
        .pdf-cat-wrap {
            margin-bottom: 12px;
        }
        .pdf-cat-bar {
            width: 100%;
            border-collapse: collapse;
        }
        .pdf-cat-left {
            background: #D91E2A;
            color: #FFFFFF;
            font-size: 11px;
            font-weight: bold;
            padding: 6px 12px;
            border-radius: 7px 0 0 0;
            letter-spacing: 0.3px;
            vertical-align: middle;
        }
        .pdf-cat-left-inner {
            width: 100%;
            border-collapse: collapse;
        }
        .pdf-cat-ico-cell {
            width: 22px;
            vertical-align: middle;
        }
        .pdf-cat-title-cell {
            color: #FFFFFF;
            font-size: 11px;
            font-weight: bold;
            vertical-align: middle;
        }
        .pdf-cat-right {
            background: #1E293B;
            color: #FFFFFF;
            font-size: 10.5px;
            font-weight: bold;
            padding: 6px 12px;
            text-align: right;
            width: 120px;
            border-radius: 0 7px 0 0;
            vertical-align: middle;
        }
        table.pdf-items {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.pdf-items th {
            background: #F3F4F6;
            color: #111827;
            padding: 6px 8px;
            text-align: left;
            font-size: 9.5px;
            font-weight: bold;
            border: 1px solid #E5E7EB;
        }
        table.pdf-items td {
            padding: 6px 8px;
            border: 1px solid #E5E7EB;
            font-size: 10px;
            vertical-align: middle;
        }
        table.pdf-items tr:nth-child(even) td {
            background: #FAFAFA;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .text-left { text-align: left !important; }
        /* Bottom Summary Box — Right Aligned Flush to Right Edge */
        .pdf-summary-outer {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        .pdf-summary-spacer {
            width: 50%;
            vertical-align: top;
            padding-right: 14px;
        }
        .pdf-summary-cell {
            width: 50%;
            vertical-align: top;
        }
        .pdf-summary-box {
            width: 100%;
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
            padding: 6px 10px;
            border-bottom: 1px solid #F1F5F9;
            font-size: 10px;
            vertical-align: middle;
        }
        .pdf-sum-ico {
            width: 18px;
            padding-right: 0 !important;
        }
        .pdf-sum-lbl {
            font-weight: bold;
            color: #1F2937;
        }
        .pdf-sum-sep {
            width: 10px;
            text-align: center;
            color: #6B7280;
            font-weight: bold;
        }
        .pdf-sum-val {
            text-align: right;
            font-weight: bold;
            color: #111827;
        }
        .pdf-summary-table tr.is-grand td {
            border-bottom: none;
            background: #D91E2A;
            color: #FFFFFF;
            font-size: 11.5px;
            font-weight: bold;
            padding: 8px 10px;
        }
        .pdf-summary-table tr.is-grand td.pdf-sum-sep,
        .pdf-summary-table tr.is-grand td.pdf-sum-lbl,
        .pdf-summary-table tr.is-grand td.pdf-sum-val {
            color: #FFFFFF;
        }
        .pdf-notes {
            margin-top: 10px;
            padding: 8px 11px;
            background: #FFFBEB;
            border: 1px solid #FDE68A;
            font-size: 9.5px;
            border-radius: 7px;
        }
        .pdf-footer {
            margin-top: 16px;
            padding-top: 8px;
            border-top: 1px solid #E5E7EB;
            font-size: 8.5px;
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

        $svgUri = function (string $svg): string {
            return 'data:image/svg+xml;base64,'.base64_encode($svg);
        };

        // Crisp inline-SVG data URIs for 100% reliable DomPDF rendering
        $icoCustomerHead = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><circle cx="12" cy="12" r="11" fill="#D91E2A"/><circle cx="12" cy="9" r="3.4" fill="#FFF"/><path d="M6.2 18.2c.6-2.9 2.9-4.5 5.8-4.5s5.2 1.6 5.8 4.5" fill="#FFF"/></svg>');
        $icoOrderHead = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect x="1" y="1" width="22" height="22" rx="5" fill="#7F1D1D"/><rect x="6.5" y="5.5" width="11" height="13" rx="1.5" fill="none" stroke="#FFF" stroke-width="1.7"/><path d="M9 9.5h6M9 12.5h6M9 15.5h4" stroke="#FFF" stroke-width="1.5" stroke-linecap="round"/></svg>');

        $icoUser = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><circle cx="10" cy="6.5" r="3.2" fill="#B91C1C"/><path d="M4 16.5c.6-3.2 2.8-5 6-5s5.4 1.8 6 5z" fill="#B91C1C"/></svg>');
        $icoShop = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M3 7l1.5-4h11L17 7v2a2 2 0 01-2 2 2 2 0 01-1.5-.7A2 2 0 0112 11a2 2 0 01-2-1 2 2 0 01-2 1 2 2 0 01-1.5-.7A2 2 0 015 11a2 2 0 01-2-2V7zm2 5h10v5H5v-5z" fill="#B91C1C"/></svg>');
        $icoPhone = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M4.5 3h3l1.3 3.4-1.8 1.4a9.5 9.5 0 004.2 4.2l1.4-1.8L16 11.5v3a1.5 1.5 0 01-1.6 1.5C8.1 15.6 4.4 11.9 4 5.6A1.5 1.5 0 015.5 3h-1z" fill="#B91C1C"/></svg>');
        $icoMail = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><rect x="2.5" y="4.5" width="15" height="11" rx="2" fill="none" stroke="#B91C1C" stroke-width="1.6"/><path d="M3.2 5.5L10 10.5l6.8-5" fill="none" stroke="#B91C1C" stroke-width="1.6"/></svg>');
        $icoPin = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M10 2a5.5 5.5 0 00-5.5 5.5c0 4 5.5 10.5 5.5 10.5s5.5-6.5 5.5-10.5A5.5 5.5 0 0010 2zm0 7.5a2 2 0 110-4 2 2 0 010 4z" fill="#B91C1C"/></svg>');

        $icoHash = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M7.5 3l-1.5 14M14 3l-1.5 14M3.5 7.5h13.5M3 12.5h13.5" stroke="#1F2937" stroke-width="1.8" stroke-linecap="round"/></svg>');
        $icoCal = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><rect x="3" y="4" width="14" height="13" rx="2" fill="none" stroke="#1F2937" stroke-width="1.6"/><path d="M3 8h14M7 2.5v3M13 2.5v3" stroke="#1F2937" stroke-width="1.6" stroke-linecap="round"/></svg>');
        $icoLayers = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M10 2.5L2.5 6.5 10 10.5l7.5-4L10 2.5z" fill="none" stroke="#1F2937" stroke-width="1.5" stroke-linejoin="round"/><path d="M2.5 10l7.5 4 7.5-4M2.5 13.5l7.5 4 7.5-4" fill="none" stroke="#1F2937" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>');
        $icoBox = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M10 2.2l6.8 3.6v8.4L10 17.8l-6.8-3.6V5.8L10 2.2z" fill="none" stroke="#1F2937" stroke-width="1.5" stroke-linejoin="round"/><path d="M3.2 5.8L10 9.5l6.8-3.7M10 9.5v8.3" fill="none" stroke="#1F2937" stroke-width="1.5"/></svg>');
        $icoCoinsWhite = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><ellipse cx="10" cy="5.5" rx="6" ry="2.5" fill="none" stroke="#FFF" stroke-width="1.6"/><path d="M4 5.5v4c0 1.4 2.7 2.5 6 2.5s6-1.1 6-2.5v-4M4 9.5v4c0 1.4 2.7 2.5 6 2.5s6-1.1 6-2.5v-4" fill="none" stroke="#FFF" stroke-width="1.6"/></svg>');

        $icoCatBolt = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M11.5 2L5 11h5l-1.5 7L15 9h-5l1.5-7z" fill="#FFF"/></svg>');
        $icoCatAudio = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M4 11a6 6 0 0112 0v4.5a1.5 1.5 0 01-1.5 1.5h-1v-5H16M4 11v4.5A1.5 1.5 0 005.5 17h1v-5H4" fill="none" stroke="#FFF" stroke-width="1.7" stroke-linecap="round"/></svg>');
        $icoCatCable = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M7 3v4M13 3v4M5 7h10v3.5a3 3 0 01-3 3h-4a3 3 0 01-3-3V7zM10 13.5V18" fill="none" stroke="#FFF" stroke-width="1.7" stroke-linecap="round"/></svg>');
        $icoCatBattery = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><rect x="6" y="4" width="8" height="13" rx="1.5" fill="none" stroke="#FFF" stroke-width="1.6"/><path d="M8.5 2.5h3" stroke="#FFF" stroke-width="1.8" stroke-linecap="round"/><path d="M10.5 7L8 10.8h2.2l-.7 3.2 2.7-3.8H10z" fill="#FFF"/></svg>');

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

    <!-- Clean Centered Brand Header (No Waves) -->
    <div class="pdf-logo-wrap">
        @if($logoDataUri)
            <img src="{{ $logoDataUri }}" alt="{{ $siteName }}" class="pdf-logo-img">
        @else
            <div class="pdf-brand-text">{{ strtoupper($siteName) }}</div>
        @endif
        <div class="pdf-accent-bar"></div>
    </div>

    <!-- Side-by-Side Customer Details & Order Summary Cards (Flush Page Width) -->
    <table class="pdf-meta-grid">
        <tr>
            <td class="pdf-meta-col pdf-card-customer">
                <table class="pdf-card-head-table">
                    <tr>
                        <td class="pdf-card-head-icon"><img src="{{ $icoCustomerHead }}" width="20" height="20" alt=""></td>
                        <td class="pdf-card-head-text">Customer Details</td>
                    </tr>
                </table>
                <table class="pdf-kv-table">
                    <tr>
                        <td class="pdf-kv-ico"><img src="{{ $icoUser }}" width="12" height="12" alt=""></td>
                        <td class="pdf-kv-label">Name</td>
                        <td class="pdf-kv-sep">:</td>
                        <td class="pdf-kv-val"><strong>{{ $order->customer_name }}</strong></td>
                    </tr>
                    @if($order->shop_name)
                        <tr>
                            <td class="pdf-kv-ico"><img src="{{ $icoShop }}" width="12" height="12" alt=""></td>
                            <td class="pdf-kv-label">Shop / Firm</td>
                            <td class="pdf-kv-sep">:</td>
                            <td class="pdf-kv-val">{{ $order->shop_name }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="pdf-kv-ico"><img src="{{ $icoPhone }}" width="12" height="12" alt=""></td>
                        <td class="pdf-kv-label">Mobile</td>
                        <td class="pdf-kv-sep">:</td>
                        <td class="pdf-kv-val">{{ $order->mobile }}</td>
                    </tr>
                    @if($order->email)
                        <tr>
                            <td class="pdf-kv-ico"><img src="{{ $icoMail }}" width="12" height="12" alt=""></td>
                            <td class="pdf-kv-label">Email</td>
                            <td class="pdf-kv-sep">:</td>
                            <td class="pdf-kv-val">{{ $order->email }}</td>
                        </tr>
                    @endif
                    @if($order->address || $order->city)
                        <tr>
                            <td class="pdf-kv-ico" style="vertical-align: top; padding-top: 4px;"><img src="{{ $icoPin }}" width="12" height="12" alt=""></td>
                            <td class="pdf-kv-label" style="vertical-align: top;">Address</td>
                            <td class="pdf-kv-sep" style="vertical-align: top;">:</td>
                            <td class="pdf-kv-val">{{ collect([$order->address, $order->city, $order->state, $order->pincode])->filter()->implode(', ') }}</td>
                        </tr>
                    @endif
                    @if($order->user?->gst_number)
                        <tr>
                            <td class="pdf-kv-ico"><img src="{{ $icoHash }}" width="12" height="12" alt=""></td>
                            <td class="pdf-kv-label">GSTIN</td>
                            <td class="pdf-kv-sep">:</td>
                            <td class="pdf-kv-val">{{ $order->user->gst_number }}</td>
                        </tr>
                    @endif
                </table>
            </td>

            <td class="pdf-meta-spacer"></td>

            <td class="pdf-meta-col pdf-card-summary">
                <table class="pdf-card-head-table">
                    <tr>
                        <td class="pdf-card-head-icon"><img src="{{ $icoOrderHead }}" width="20" height="20" alt=""></td>
                        <td class="pdf-card-head-text">Order Summary</td>
                    </tr>
                </table>
                <table class="pdf-kv-table">
                    <tr>
                        <td class="pdf-kv-ico"><img src="{{ $icoHash }}" width="12" height="12" alt=""></td>
                        <td class="pdf-kv-label">Order No.</td>
                        <td class="pdf-kv-sep">:</td>
                        <td class="pdf-kv-val"><strong>{{ $order->order_number }}</strong></td>
                    </tr>
                    <tr>
                        <td class="pdf-kv-ico"><img src="{{ $icoCal }}" width="12" height="12" alt=""></td>
                        <td class="pdf-kv-label">Order Date</td>
                        <td class="pdf-kv-sep">:</td>
                        <td class="pdf-kv-val">{{ $order->created_at?->format('d M Y, h:i A') }}</td>
                    </tr>
                    <tr>
                        <td class="pdf-kv-ico"><img src="{{ $icoLayers }}" width="12" height="12" alt=""></td>
                        <td class="pdf-kv-label">Status</td>
                        <td class="pdf-kv-sep">:</td>
                        <td class="pdf-kv-val">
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
            </td>
        </tr>
    </table>

    <!-- Category-wise Tables -->
    @php $catSeq = 0; @endphp
    @foreach($nonEmptyGroups as $categoryTitle => $categoryItems)
        @php
            $catSeq++;
            $catLower = strtolower((string) $categoryTitle);
            $catIconUri = match (true) {
                str_contains($catLower, 'earphone') || str_contains($catLower, 'neckband') || str_contains($catLower, 'earbud') || str_contains($catLower, 'audio') => $icoCatAudio,
                str_contains($catLower, 'cable') || str_contains($catLower, 'cord') => $icoCatCable,
                str_contains($catLower, 'battery') || str_contains($catLower, 'batteries') || str_contains($catLower, 'power') => $icoCatBattery,
                default => $icoCatBolt,
            };
        @endphp
        <div class="pdf-cat-wrap">
            <table class="pdf-cat-bar">
                <tr>
                    <td class="pdf-cat-left">
                        <table class="pdf-cat-left-inner">
                            <tr>
                                <td class="pdf-cat-ico-cell"><img src="{{ $catIconUri }}" width="14" height="14" alt=""></td>
                                <td class="pdf-cat-title-cell">{{ sprintf('CATEGORY %02d', $catSeq) }} &ndash; {{ $categoryTitle }}</td>
                            </tr>
                        </table>
                    </td>
                    <td class="pdf-cat-right">Total: {{ $categoryItems->sum('quantity') }} pcs</td>
                </tr>
            </table>

            <table class="pdf-items">
                <thead>
                    <tr>
                        <th style="width: 6%;" class="text-center">#</th>
                        <th style="width: 46%;">Product / Model</th>
                        <th style="width: 15%;" class="text-center">Qty</th>
                        <th style="width: 15%;" class="text-center">Rate</th>
                        <th style="width: 18%;" class="text-right">Amount</th>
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
                            <td class="text-center">
                                {{ $itemVisible ? $currency.number_format((float) $item->unit_price, 2) : '—' }}
                            </td>
                            <td class="text-right">
                                <strong>{{ $itemVisible ? $currency.number_format((float) $item->line_total, 2) : 'Hidden' }}</strong>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    <!-- Bottom Right Summary Table (Flush to Right Edge of Tables Above) -->
    <table class="pdf-summary-outer">
        <tr>
            <td class="pdf-summary-spacer">
                @if($order->order_notes)
                    <div class="pdf-notes" style="margin-top: 0;">
                        <strong>Customer Order Notes:</strong> {{ $order->order_notes }}
                    </div>
                @endif
            </td>
            <td class="pdf-summary-cell">
                <div class="pdf-summary-box">
                    <table class="pdf-summary-table">
                        <tr>
                            <td class="pdf-sum-ico"><img src="{{ $icoBox }}" width="12" height="12" alt=""></td>
                            <td class="pdf-sum-lbl">Total Items</td>
                            <td class="pdf-sum-sep">:</td>
                            <td class="pdf-sum-val">{{ $order->total_items }} Products</td>
                        </tr>
                        <tr>
                            <td class="pdf-sum-ico"><img src="{{ $icoLayers }}" width="12" height="12" alt=""></td>
                            <td class="pdf-sum-lbl">Total Quantity</td>
                            <td class="pdf-sum-sep">:</td>
                            <td class="pdf-sum-val">{{ $order->total_quantity }} pcs</td>
                        </tr>
                        @if($anyVisiblePrice)
                            <tr>
                                <td class="pdf-sum-ico"></td>
                                <td class="pdf-sum-lbl">Subtotal</td>
                                <td class="pdf-sum-sep">:</td>
                                <td class="pdf-sum-val">{{ $currency }}{{ number_format($subtotal, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="pdf-sum-ico"></td>
                                <td class="pdf-sum-lbl">Discount / Other Charges</td>
                                <td class="pdf-sum-sep">:</td>
                                <td class="pdf-sum-val">{{ $currency }}{{ number_format($discount, 2) }}</td>
                            </tr>
                            @if($gstPercent > 0 || $gstAmount > 0)
                                <tr>
                                    <td class="pdf-sum-ico"></td>
                                    <td class="pdf-sum-lbl">GST ({{ rtrim(rtrim(number_format($gstPercent, 2), '0'), '.') }}%)</td>
                                    <td class="pdf-sum-sep">:</td>
                                    <td class="pdf-sum-val">{{ $currency }}{{ number_format($gstAmount, 2) }}</td>
                                </tr>
                            @endif
                            @if($otherCharges > 0)
                                <tr>
                                    <td class="pdf-sum-ico"></td>
                                    <td class="pdf-sum-lbl">Shipping / Packing Charges</td>
                                    <td class="pdf-sum-sep">:</td>
                                    <td class="pdf-sum-val">{{ $currency }}{{ number_format($otherCharges, 2) }}</td>
                                </tr>
                            @endif
                        @endif
                        <tr class="is-grand">
                            <td class="pdf-sum-ico"><img src="{{ $icoCoinsWhite }}" width="13" height="13" alt=""></td>
                            <td class="pdf-sum-lbl">GRAND TOTAL</td>
                            <td class="pdf-sum-sep">:</td>
                            <td class="pdf-sum-val">{{ $anyVisiblePrice ? $currency.number_format($grandTotal, 2) : 'Quote on Request' }}</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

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
