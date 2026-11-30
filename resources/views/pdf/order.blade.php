<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order {{ $order->order_number }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #111827;
            margin: 0;
            padding: 20px;
        }
        .header {
            border-bottom: 3px solid #D91E2A;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .brand {
            font-size: 24px;
            font-weight: bold;
            color: #D91E2A;
            font-style: italic;
        }
        .subtitle {
            font-size: 11px;
            color: #4B5563;
        }
        .meta-table, .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .meta-table td {
            vertical-align: top;
            padding: 6px 8px;
            border: 1px solid #E5E7EB;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            color: #5B21B6;
            margin-bottom: 4px;
        }
        .items-table th {
            background-color: #D91E2A;
            color: #FFFFFF;
            padding: 8px;
            text-align: left;
            font-size: 11px;
        }
        .items-table td {
            padding: 7px 8px;
            border-bottom: 1px solid #E5E7EB;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .summary-box {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-box td {
            padding: 6px 8px;
        }
        .total-row {
            background: #FDF1F2;
            font-weight: bold;
            font-size: 14px;
            color: #D91E2A;
        }
        .footer {
            margin-top: 24px;
            padding-top: 10px;
            border-top: 1px solid #E5E7EB;
            font-size: 10px;
            color: #6B7280;
            text-align: center;
        }
    </style>
</head>
<body>
@php $currency = $settings['currency_symbol'] ?? 'Rs. '; $pdfCurrency = $currency === '₹' ? 'Rs. ' : $currency; @endphp

<div class="header">
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td>
                <div class="brand">{{ $settings['site_name'] ?? "Shivam's" }}</div>
                <div class="subtitle">{{ $settings['site_tagline'] ?? 'Mobile Accessories • Retailer & Wholesaler Supply' }}</div>
                <div class="subtitle">{{ $settings['contact_address'] ?? '' }}</div>
                <div class="subtitle">Phone: {{ $settings['contact_phone'] ?? '' }} | Email: {{ $settings['contact_email'] ?? '' }}</div>
            </td>
            <td class="text-right" style="vertical-align: top;">
                <div style="font-size: 16px; font-weight: bold; color: #111827;">ORDER SLIP</div>
                <div><strong>Order #:</strong> {{ $order->order_number }}</div>
                <div><strong>Date:</strong> {{ $order->created_at->format('d M Y, h:i A') }}</div>
                <div><strong>Status:</strong> {{ $order->status }}</div>
            </td>
        </tr>
    </table>
</div>

<table class="meta-table">
    <tr>
        <td style="width: 50%;">
            <div class="section-title">Customer / Retailer Details</div>
            <div><strong>Name:</strong> {{ $order->customer_name }}</div>
            @if($order->shop_name)
                <div><strong>Shop Name:</strong> {{ $order->shop_name }}</div>
            @endif
            <div><strong>Mobile:</strong> {{ $order->mobile }}</div>
            @if($order->email)
                <div><strong>Email:</strong> {{ $order->email }}</div>
            @endif
        </td>
        <td style="width: 50%;">
            <div class="section-title">Delivery Address</div>
            <div>{{ $order->address }}</div>
            <div>{{ collect([$order->city, $order->state, $order->pincode])->filter()->implode(', ') }}</div>
            @if($order->user?->gst_number)
                <div><strong>GSTIN:</strong> {{ $order->user->gst_number }}</div>
            @endif
        </td>
    </tr>
</table>

<table class="items-table">
    <thead>
        <tr>
            <th style="width: 6%;">#</th>
            <th style="width: 18%;">SKU / Code</th>
            <th style="width: 40%;">Product Name</th>
            <th class="text-center" style="width: 12%;">Qty</th>
            @if($order->price_authorized)
                <th class="text-right" style="width: 12%;">Unit Price</th>
                <th class="text-right" style="width: 12%;">Amount</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @foreach($order->items as $idx => $item)
            <tr>
                <td>{{ $idx + 1 }}</td>
                <td>{{ $item->sku }}</td>
                <td>{{ $item->product_name }}</td>
                <td class="text-center">{{ $item->quantity }} {{ $item->unit }}</td>
                @if($order->price_authorized)
                    <td class="text-right">{{ $pdfCurrency }}{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="text-right">{{ $pdfCurrency }}{{ number_format((float) $item->line_total, 2) }}</td>
                @endif
            </tr>
        @endforeach
    </tbody>
</table>

<table class="summary-box">
    <tr>
        <td style="width: 60%; vertical-align: top;">
            @if($order->order_notes)
                <div class="section-title">Order Notes</div>
                <div>{{ $order->order_notes }}</div>
            @endif
        </td>
        <td style="width: 40%; vertical-align: top;">
            <table style="width: 100%; border-collapse: collapse; border: 1px solid #E5E7EB;">
                <tr>
                    <td>Total Items:</td>
                    <td class="text-right"><strong>{{ $order->total_items }}</strong></td>
                </tr>
                <tr>
                    <td>Total Quantity:</td>
                    <td class="text-right"><strong>{{ $order->total_quantity }} pcs</strong></td>
                </tr>
                <tr class="total-row">
                    <td>Total Amount:</td>
                    <td class="text-right">
                        @if($order->price_authorized)
                            {{ $pdfCurrency }}{{ number_format((float) $order->total_amount, 2) }}
                        @else
                            Price on Approval
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<div class="footer">
    Generated automatically by {{ $settings['site_name'] ?? "Shivam's" }} Ordering System &bull; {{ $settings['gst_info'] ?? '' }}
</div>
</body>
</html>
