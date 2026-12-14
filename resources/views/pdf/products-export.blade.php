<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 18px 20px;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1F2937;
            font-size: 9px;
            line-height: 1.35;
            margin: 0;
            padding: 0;
            background: #FFFFFF;
        }
        .header-bar {
            width: 100%;
            border-bottom: 2px solid #D91E2A;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-name {
            font-size: 17px;
            font-weight: bold;
            color: #D91E2A;
            letter-spacing: 0.4px;
        }
        .doc-title {
            font-size: 12px;
            font-weight: bold;
            color: #111827;
            margin-top: 2px;
        }
        .meta-right {
            text-align: right;
            font-size: 8.5px;
            color: #4B5563;
            vertical-align: top;
        }
        .scope-pill {
            display: inline-block;
            background: #FDF1F2;
            border: 1px solid #FECDD3;
            color: #991B1B;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 8.5px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table th {
            background: #D91E2A;
            color: #FFFFFF;
            font-weight: bold;
            text-align: left;
            padding: 6px 6px;
            font-size: 8.5px;
            border: 1px solid #B91C1C;
        }
        table.data-table td {
            padding: 5px 6px;
            border: 1px solid #E5E7EB;
            vertical-align: top;
            word-wrap: break-word;
            font-size: 8.5px;
        }
        table.data-table tbody tr:nth-child(even) td {
            background: #F9FAFB;
        }
        .empty-row {
            text-align: center;
            padding: 18px;
            color: #6B7280;
        }
    </style>
</head>
<body>
    <div class="header-bar">
        <table class="header-table">
            <tr>
                <td>
                    <div class="brand-name">{{ $settings['site_name'] ?? "SHIVAM'S" }}</div>
                    <div class="doc-title">{{ $title }}</div>
                </td>
                <td class="meta-right">
                    <div><strong>Total Products:</strong> {{ $totalCount }}</div>
                    <div><strong>Generated:</strong> {{ $generatedAt }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="scope-pill">Scope: {{ $scopeSummary }}</div>

    <table class="data-table">
        <thead>
            <tr>
                @foreach($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell === '' || $cell === null ? '—' : $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ max(1, count($headers)) }}" class="empty-row">No products matched the selected export criteria.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
