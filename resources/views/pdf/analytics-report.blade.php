<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shivam's Analytics Report</title>
    <style>
        @page { margin: 16px 20px; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; color: #1F2937; font-size: 9px; line-height: 1.35; margin: 0; }
        .head { border-bottom: 2px solid #D91E2A; padding-bottom: 8px; margin-bottom: 10px; }
        .head table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 16px; font-weight: bold; color: #D91E2A; }
        .title { font-size: 12px; font-weight: bold; color: #111827; margin-top: 2px; }
        .meta { text-align: right; font-size: 8.5px; color: #4B5563; }
        .kpi-grid { width: 100%; border-collapse: separate; border-spacing: 6px; margin-bottom: 10px; }
        .kpi-box { background: #F9FAFB; border: 1px solid #E5E7EB; border-radius: 6px; padding: 7px 9px; text-align: center; }
        .kpi-label { font-size: 7.5px; text-transform: uppercase; color: #6B7280; font-weight: bold; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #111827; margin-top: 2px; }
        h3 { font-size: 10.5px; color: #111827; margin: 12px 0 4px; border-left: 3px solid #D91E2A; padding-left: 6px; }
        table.tbl { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.tbl thead { display: table-header-group; }
        table.tbl th { background: #111827; color: #FFFFFF; padding: 5px 6px; font-size: 8px; text-align: left; border: 1px solid #1F2937; }
        table.tbl td { padding: 4px 6px; font-size: 8px; border: 1px solid #E5E7EB; }
        table.tbl tbody tr:nth-child(even) td { background: #F9FAFB; }
    </style>
</head>
<body>
    @php
        $filters = $data['filters'];
        $kpis = $data['kpis'];
    @endphp
    <div class="head">
        <table>
            <tr>
                <td>
                    <div class="brand">SHIVAM'S ANALYTICS &amp; BI REPORT</div>
                    <div class="title">Period: {{ $filters['start_date'] }} to {{ $filters['end_date'] }}</div>
                </td>
                <td class="meta">
                    <div><strong>State:</strong> {{ $filters['state'] !== '' ? $filters['state'] : 'All India' }}</div>
                    <div><strong>Device:</strong> {{ $filters['device'] !== '' ? ucfirst($filters['device']) : 'All Devices' }}</div>
                    <div><strong>Generated:</strong> {{ $generatedAt }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="kpi-grid">
        <tr>
            <td class="kpi-box"><div class="kpi-label">Live Now</div><div class="kpi-val">{{ $kpis['live_visitors'] }}</div></td>
            <td class="kpi-box"><div class="kpi-label">Unique Visitors</div><div class="kpi-val">{{ $kpis['unique_visitors'] }}</div></td>
            <td class="kpi-box"><div class="kpi-label">Page Views</div><div class="kpi-val">{{ $kpis['total_views'] }}</div></td>
            <td class="kpi-box"><div class="kpi-label">Avg Time</div><div class="kpi-val">{{ \App\Services\AnalyticsDashboardService::formatDuration($kpis['avg_duration_seconds']) }}</div></td>
            <td class="kpi-box"><div class="kpi-label">Mobile / Desktop</div><div class="kpi-val">{{ $kpis['mobile_pct'] }}% / {{ $kpis['desktop_pct'] }}%</div></td>
            <td class="kpi-box"><div class="kpi-label">Orders</div><div class="kpi-val">{{ $kpis['orders_count'] }}</div></td>
        </tr>
    </table>

    <h3>India State-Wise Breakdown</h3>
    <table class="tbl">
        <thead><tr><th>State</th><th>Visitors</th><th>Page Views</th><th>Avg Time</th></tr></thead>
        <tbody>
            @forelse($data['india_states'] as $s)
                <tr>
                    <td>{{ $s['state'] }}</td>
                    <td>{{ $s['visitors'] }}</td>
                    <td>{{ $s['views'] }}</td>
                    <td>{{ \App\Services\AnalyticsDashboardService::formatDuration($s['avg_duration']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No state geolocation records in this date range.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>Most Visited Pages</h3>
    <table class="tbl">
        <thead><tr><th>Page / Path</th><th>Type</th><th>Visitors</th><th>Views</th><th>Avg Time</th></tr></thead>
        <tbody>
            @forelse($data['top_pages'] as $p)
                <tr>
                    <td>{{ $p['title'] }} ({{ $p['path'] }})</td>
                    <td>{{ $p['page_type'] }}</td>
                    <td>{{ $p['visitors'] }}</td>
                    <td>{{ $p['views'] }}</td>
                    <td>{{ \App\Services\AnalyticsDashboardService::formatDuration($p['avg_duration']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No page views recorded in this period.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>Most Visited Products</h3>
    <table class="tbl">
        <thead><tr><th>Product</th><th>SKU</th><th>Category</th><th>Viewers</th><th>Views</th><th>Cart Adds</th><th>Avg Time</th></tr></thead>
        <tbody>
            @forelse($data['top_products'] as $prod)
                <tr>
                    <td>{{ $prod['name'] }}</td>
                    <td>{{ $prod['sku'] }}</td>
                    <td>{{ $prod['category'] }}</td>
                    <td>{{ $prod['viewers'] }}</td>
                    <td>{{ $prod['views'] }}</td>
                    <td>{{ $prod['cart_adds'] }}</td>
                    <td>{{ \App\Services\AnalyticsDashboardService::formatDuration($prod['avg_duration']) }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No product views recorded in this period.</td></tr>
            @endforelse
        </tbody>
    </table>

    @foreach($addonSections as $sec)
        <h3>{{ $sec['title'] }}</h3>
        <table class="tbl">
            <thead><tr>@foreach($sec['headers'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse($sec['rows'] as $r)
                    <tr>@foreach($r as $c)<td>{{ $c === '' || $c === null ? '—' : $c }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($sec['headers']) }}">No records for this dataset.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach
</body>
</html>
