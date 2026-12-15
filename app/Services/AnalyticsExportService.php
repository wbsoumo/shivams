<?php

namespace App\Services;

use App\Services\Concerns\SanitizesSpreadsheetCells;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AnalyticsExportService
{
    use SanitizesSpreadsheetCells;

    /**
     * @var array<string, array{label: string, extension: string, mime: string}>
     */
    public const SUPPORTED_FORMATS = [
        'xlsx' => ['label' => 'Excel Workbook (.xlsx)', 'extension' => 'xlsx', 'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'csv' => ['label' => 'CSV (.csv)', 'extension' => 'csv', 'mime' => 'text/csv; charset=UTF-8'],
        'pdf' => ['label' => 'PDF Report (.pdf)', 'extension' => 'pdf', 'mime' => 'application/pdf'],
        'xls' => ['label' => 'Excel 97-2003 (.xls)', 'extension' => 'xls', 'mime' => 'application/vnd.ms-excel'],
        'json' => ['label' => 'JSON (.json)', 'extension' => 'json', 'mime' => 'application/json'],
    ];

    /**
     * Build a multi-sheet Excel (.xlsx/.xls) or sectioned CSV file and return its temporary file path.
     *
     * @param  array<string, mixed>  $data
     */
    public function writeSpreadsheetFile(array $data, string $format = 'xlsx'): string
    {
        $spreadsheet = new Spreadsheet;
        $filters = $data['filters'];
        $kpis = $data['kpis'];

        if ($format === 'csv') {
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Analytics');
            $row = 1;
            $row = $this->appendCsvSection($sheet, $row, 'KPI Summary', ['Metric', 'Value'], $this->kpiRows($kpis, $filters));
            $row = $this->appendCsvSection($sheet, $row + 1, 'Traffic Trend', ['Period', 'Unique Visitors', 'Page Views', 'Avg Time (s)'], $this->trendRows($data['trend']));
            $row = $this->appendCsvSection($sheet, $row + 1, 'India States', ['State', 'Visitors', 'Page Views', 'Avg Time (s)', 'Total Time (s)'], $this->stateRows($data['india_states']));
            $row = $this->appendCsvSection($sheet, $row + 1, 'Devices', ['Device', 'Visitors', 'Views', 'Share (%)', 'Avg Time (s)'], $this->deviceRows($data['devices']['breakdown'] ?? []));
            $row = $this->appendCsvSection($sheet, $row + 1, 'Most Visited Pages', ['Path', 'Title', 'Type', 'Visitors', 'Views', 'Avg Time (s)'], $this->pageRows($data['top_pages']));
            $row = $this->appendCsvSection($sheet, $row + 1, 'Most Visited Products', ['Product', 'SKU', 'Category', 'Viewers', 'Views', 'Cart Adds', 'Avg Time (s)'], $this->productRows($data['top_products']));

            foreach ($this->addonSections($data['addons'] ?? []) as $section) {
                $row = $this->appendCsvSection($sheet, $row + 1, $section['title'], $section['headers'], $section['rows']);
            }
        } else {
            $summarySheet = $spreadsheet->getActiveSheet();
            $this->populateStyledSheet($summarySheet, 'Summary KPIs', ['Metric', 'Value'], $this->kpiRows($kpis, $filters));
            $this->populateStyledSheet($spreadsheet->createSheet(), 'Traffic Trend', ['Period', 'Unique Visitors', 'Page Views', 'Avg Time (s)'], $this->trendRows($data['trend']));
            $this->populateStyledSheet($spreadsheet->createSheet(), 'India States', ['State', 'Visitors', 'Page Views', 'Avg Time (s)', 'Total Time (s)'], $this->stateRows($data['india_states']));
            $this->populateStyledSheet($spreadsheet->createSheet(), 'Devices', ['Device', 'Visitors', 'Views', 'Share (%)', 'Avg Time (s)'], $this->deviceRows($data['devices']['breakdown'] ?? []));
            $this->populateStyledSheet($spreadsheet->createSheet(), 'Most Visited Pages', ['Path', 'Title', 'Type', 'Visitors', 'Views', 'Avg Time (s)'], $this->pageRows($data['top_pages']));
            $this->populateStyledSheet($spreadsheet->createSheet(), 'Most Visited Products', ['Product', 'SKU', 'Category', 'Viewers', 'Views', 'Cart Adds', 'Avg Time (s)'], $this->productRows($data['top_products']));

            foreach ($this->addonSections($data['addons'] ?? []) as $section) {
                $this->populateStyledSheet($spreadsheet->createSheet(), $section['sheet'], $section['headers'], $section['rows']);
            }
        }

        $extension = in_array($format, ['xlsx', 'xls', 'csv'], true) ? $format : 'xlsx';
        $tempPath = storage_path('app/analytics-export-'.Str::random(8).'.'.$extension);

        $writer = match ($extension) {
            'csv' => new Csv($spreadsheet),
            'xls' => new Xls($spreadsheet),
            default => new Xlsx($spreadsheet),
        };
        $writer->save($tempPath);

        return $tempPath;
    }

    /**
     * Render executive Analytics PDF report and return raw PDF bytes.
     *
     * @param  array<string, mixed>  $data
     */
    public function renderPdfBytes(array $data): string
    {
        $pdf = Pdf::loadView('pdf.analytics-report', [
            'data' => $data,
            'addonSections' => $this->addonSections($data['addons'] ?? []),
            'generatedAt' => now()->format('d M Y, h:i A'),
        ])->setPaper('a4', 'landscape');

        return $pdf->output();
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function populateStyledSheet(Worksheet $sheet, string $title, array $headers, array $rows): void
    {
        $sheet->setTitle(mb_substr($title, 0, 31));

        foreach ($headers as $colIndex => $header) {
            $cellRef = Coordinate::stringFromColumnIndex($colIndex + 1).'1';
            $sheet->setCellValueExplicit($cellRef, (string) $header, DataType::TYPE_STRING);
        }

        $rowNum = 2;
        foreach ($rows as $row) {
            foreach ($row as $colIndex => $val) {
                $cellRef = Coordinate::stringFromColumnIndex($colIndex + 1).$rowNum;
                if (is_int($val) || is_float($val)) {
                    $sheet->setCellValue($cellRef, $val);
                } else {
                    $sheet->setCellValueExplicit($cellRef, $this->sanitizeSpreadsheetCell((string) ($val ?? '')), DataType::TYPE_STRING);
                }
            }
            $rowNum++;
        }

        $lastCol = Coordinate::stringFromColumnIndex(max(1, count($headers)));
        $sheet->getStyle('A1:'.$lastCol.'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '111827']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->freezePane('A2');

        for ($col = 1; $col <= count($headers); $col++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setAutoSize(true);
        }
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function appendCsvSection(Worksheet $sheet, int $startRow, string $sectionTitle, array $headers, array $rows): int
    {
        $sheet->setCellValueExplicit('A'.$startRow, $sectionTitle, DataType::TYPE_STRING);
        $startRow++;

        foreach ($headers as $colIndex => $header) {
            $cellRef = Coordinate::stringFromColumnIndex($colIndex + 1).$startRow;
            $sheet->setCellValueExplicit($cellRef, (string) $header, DataType::TYPE_STRING);
        }
        $startRow++;

        foreach ($rows as $row) {
            foreach ($row as $colIndex => $val) {
                $cellRef = Coordinate::stringFromColumnIndex($colIndex + 1).$startRow;
                $sheet->setCellValueExplicit($cellRef, $this->sanitizeSpreadsheetCell((string) ($val ?? '')), DataType::TYPE_STRING);
            }
            $startRow++;
        }

        return $startRow;
    }

    /**
     * @param  array<string, mixed>  $kpis
     * @param  array<string, mixed>  $filters
     * @return list<list<mixed>>
     */
    private function kpiRows(array $kpis, array $filters): array
    {
        return [
            ['Date Range', ($filters['start_date'] ?? '').' to '.($filters['end_date'] ?? '')],
            ['State Filter', ($filters['state'] ?? '') !== '' ? $filters['state'] : 'All States'],
            ['Device Filter', ($filters['device'] ?? '') !== '' ? ucfirst((string) $filters['device']) : 'All Devices'],
            ['Live Visitors Now', (int) ($kpis['live_visitors'] ?? 0)],
            ['Unique Visitors', (int) ($kpis['unique_visitors'] ?? 0)],
            ['Total Page Views', (int) ($kpis['total_views'] ?? 0)],
            ['Logged-In Users Active', (int) ($kpis['logged_in_users'] ?? 0)],
            ['Average Time Spent (s)', (int) ($kpis['avg_duration_seconds'] ?? 0)],
            ['Total Time Spent (s)', (int) ($kpis['total_duration_seconds'] ?? 0)],
            ['Mobile Share (%)', (float) ($kpis['mobile_pct'] ?? 0)],
            ['Desktop Share (%)', (float) ($kpis['desktop_pct'] ?? 0)],
            ['Bounce Rate (%)', (float) ($kpis['bounce_rate_pct'] ?? 0)],
            ['Orders Placed', (int) ($kpis['orders_count'] ?? 0)],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $trend
     * @return list<list<mixed>>
     */
    private function trendRows(array $trend): array
    {
        return array_map(fn (array $t): array => [
            $t['label'],
            (int) $t['visitors'],
            (int) $t['views'],
            (int) $t['avg_duration'],
        ], $trend);
    }

    /**
     * @param  list<array<string, mixed>>  $states
     * @return list<list<mixed>>
     */
    private function stateRows(array $states): array
    {
        return array_map(fn (array $s): array => [
            $s['state'],
            (int) $s['visitors'],
            (int) $s['views'],
            (int) $s['avg_duration'],
            (int) $s['total_duration'],
        ], $states);
    }

    /**
     * @param  list<array<string, mixed>>  $devices
     * @return list<list<mixed>>
     */
    private function deviceRows(array $devices): array
    {
        return array_map(fn (array $d): array => [
            $d['device'],
            (int) $d['visitors'],
            (int) $d['views'],
            (float) $d['pct'],
            (int) $d['avg_duration'],
        ], $devices);
    }

    /**
     * @param  list<array<string, mixed>>  $pages
     * @return list<list<mixed>>
     */
    private function pageRows(array $pages): array
    {
        return array_map(fn (array $p): array => [
            $p['path'],
            $p['title'],
            $p['page_type'],
            (int) $p['visitors'],
            (int) $p['views'],
            (int) $p['avg_duration'],
        ], $pages);
    }

    /**
     * @param  list<array<string, mixed>>  $products
     * @return list<list<mixed>>
     */
    private function productRows(array $products): array
    {
        return array_map(fn (array $p): array => [
            $p['name'],
            $p['sku'],
            $p['category'],
            (int) $p['viewers'],
            (int) $p['views'],
            (int) $p['cart_adds'],
            (int) $p['avg_duration'],
        ], $products);
    }

    /**
     * @param  array<string, mixed>  $addons
     * @return list<array{sheet: string, title: string, headers: list<string>, rows: list<list<mixed>>}>
     */
    private function addonSections(array $addons): array
    {
        $sections = [];

        if (isset($addons['top_time_users'])) {
            $sections[] = [
                'sheet' => 'Top Time Users',
                'title' => 'Who Viewed Most Time',
                'headers' => ['Type', 'Name / Visitor', 'Contact', 'Views', 'Unique Pages', 'Total Time (s)', 'Avg Time (s)', 'Device', 'Location', 'Last Active'],
                'rows' => array_map(fn (array $u): array => [
                    $u['actor_type'],
                    $u['display_name'],
                    $u['contact'],
                    (int) $u['views'],
                    (int) $u['unique_pages'],
                    (int) $u['total_duration'],
                    (int) $u['avg_duration'],
                    $u['device'],
                    $u['location'],
                    $u['last_seen'],
                ], $addons['top_time_users']),
            ];
        }

        if (isset($addons['user_activity'])) {
            $sections[] = [
                'sheet' => 'User Activity',
                'title' => 'User Activity Explorer (Which User / Which Data)',
                'headers' => ['Time', 'User / Visitor', 'Contact', 'Action', 'Item / Page Viewed', 'Category', 'Path', 'Device', 'State'],
                'rows' => array_map(fn (array $a): array => [
                    $a['occurred_at'],
                    $a['actor'],
                    $a['actor_contact'],
                    $a['event_type'],
                    $a['event_label'],
                    $a['category'],
                    $a['path'],
                    $a['device'],
                    $a['state'],
                ], $addons['user_activity']),
            ];
        }

        if (isset($addons['most_ordered_products'])) {
            $sections[] = [
                'sheet' => 'Most Ordered Products',
                'title' => 'Most Ordered Products',
                'headers' => ['Product', 'SKU', 'Category', 'Orders', 'Total Qty', 'Unit', 'Customers', 'Product Views', 'Order Value'],
                'rows' => array_map(fn (array $p): array => [
                    $p['name'],
                    $p['sku'],
                    $p['category'],
                    (int) $p['orders_count'],
                    (int) $p['total_quantity'],
                    $p['unit'],
                    (int) $p['customers_count'],
                    (int) $p['views_count'],
                    (float) $p['total_value'],
                ], $addons['most_ordered_products']),
            ];
        }

        if (isset($addons['category_interest'])) {
            $sections[] = [
                'sheet' => 'Category Interest',
                'title' => 'Category Interest & Demand',
                'headers' => ['Category', 'Visitors', 'Views', 'Avg Time (s)', 'Total Time (s)'],
                'rows' => array_map(fn (array $c): array => [
                    $c['category'],
                    (int) $c['visitors'],
                    (int) $c['views'],
                    (int) $c['avg_duration'],
                    (int) $c['total_duration'],
                ], $addons['category_interest']),
            ];
        }

        if (isset($addons['hourly_traffic'])) {
            $sections[] = [
                'sheet' => 'Hourly Traffic',
                'title' => 'Hourly Traffic Distribution (24h)',
                'headers' => ['Hour', 'Visitors', 'Views'],
                'rows' => array_map(fn (array $h): array => [
                    $h['label'],
                    (int) $h['visitors'],
                    (int) $h['views'],
                ], $addons['hourly_traffic']),
            ];
        }

        if (isset($addons['traffic_sources'])) {
            $sections[] = [
                'sheet' => 'Traffic Sources',
                'title' => 'Traffic Sources & Referrers',
                'headers' => ['Source', 'Visitors', 'Views', 'Share (%)', 'Avg Time (s)'],
                'rows' => array_map(fn (array $s): array => [
                    $s['source'],
                    (int) $s['visitors'],
                    (int) $s['views'],
                    (float) $s['pct'],
                    (int) $s['avg_duration'],
                ], $addons['traffic_sources']),
            ];
        }

        if (isset($addons['conversion_funnel'])) {
            $sections[] = [
                'sheet' => 'Conversion Funnel',
                'title' => 'Visitor-to-Order Conversion Funnel',
                'headers' => ['Stage', 'Count', 'Conversion (%)'],
                'rows' => array_map(fn (array $f): array => [
                    $f['stage'],
                    (int) $f['count'],
                    (float) $f['pct'],
                ], $addons['conversion_funnel']),
            ];
        }

        if (isset($addons['top_buyers'])) {
            $sections[] = [
                'sheet' => 'Top Wholesale Buyers',
                'title' => 'Top Wholesale Buyers & Repeat Customers',
                'headers' => ['Customer', 'Shop Name', 'Mobile', 'Location', 'Orders', 'Total Qty', 'Avg Order Value', 'Total Value', 'Last Order'],
                'rows' => array_map(fn (array $b): array => [
                    $b['customer_name'],
                    $b['shop_name'],
                    $b['mobile'],
                    $b['location'],
                    (int) $b['orders_count'],
                    (int) $b['total_quantity'],
                    (float) $b['avg_order_value'],
                    (float) $b['total_value'],
                    $b['last_order_at'],
                ], $addons['top_buyers']),
            ];
        }

        if (isset($addons['low_conversion_products'])) {
            $sections[] = [
                'sheet' => 'Low Conversion Products',
                'title' => 'High-Interest / Low-Conversion Products',
                'headers' => ['Product', 'SKU', 'Category', 'Stock', 'Viewers', 'Views', 'Avg Time (s)', 'Cart Adds', 'Orders', 'Conversion (%)'],
                'rows' => array_map(fn (array $l): array => [
                    $l['name'],
                    $l['sku'],
                    $l['category'],
                    (int) $l['stock'],
                    (int) $l['viewers'],
                    (int) $l['views'],
                    (int) $l['avg_duration'],
                    (int) $l['cart_adds'],
                    (int) $l['orders_count'],
                    (float) $l['conversion_pct'],
                ], $addons['low_conversion_products']),
            ];
        }

        if (isset($addons['search_queries'])) {
            $sections[] = [
                'sheet' => 'Search Queries',
                'title' => 'Top Search Queries & Zero-Result Searches',
                'headers' => ['Search Query', 'Total Searches', 'Unique Searchers', 'Zero-Result Hits', 'Last Result Count', 'Last Searched'],
                'rows' => array_map(fn (array $q): array => [
                    $q['query'],
                    (int) $q['searches_count'],
                    (int) $q['unique_searchers'],
                    (int) $q['zero_result_count'],
                    $q['last_results_count'] !== null ? (int) $q['last_results_count'] : '—',
                    $q['last_searched_at'],
                ], $addons['search_queries']),
            ];
        }

        if (isset($addons['cart_abandonment'])) {
            $sections[] = [
                'sheet' => 'Open Carts',
                'title' => 'Cart Abandonment & Active Open Carts',
                'headers' => ['Customer', 'Shop Name', 'Mobile', 'Location', 'Items', 'Total Qty', 'Est. Value', 'Top Items', 'Last Updated'],
                'rows' => array_map(fn (array $c): array => [
                    $c['customer_name'],
                    $c['shop_name'],
                    $c['mobile'],
                    $c['location'],
                    (int) $c['items_count'],
                    (int) $c['total_quantity'],
                    (float) $c['estimated_value'],
                    $c['top_items'],
                    $c['updated_at'],
                ], $addons['cart_abandonment']),
            ];
        }

        if (isset($addons['city_breakdown'])) {
            $sections[] = [
                'sheet' => 'City Breakdown',
                'title' => 'City-Level Demand Drilldown',
                'headers' => ['City', 'State', 'Visitors', 'Views', 'Avg Time (s)', 'Total Time (s)'],
                'rows' => array_map(fn (array $c): array => [
                    $c['city'],
                    $c['state'],
                    (int) $c['visitors'],
                    (int) $c['views'],
                    (int) $c['avg_duration'],
                    (int) $c['total_duration'],
                ], $addons['city_breakdown']),
            ];
        }

        if (isset($addons['new_vs_returning'])) {
            $nvr = $addons['new_vs_returning'];
            $sections[] = [
                'sheet' => 'New vs Returning',
                'title' => 'New vs Returning Visitors Cohort',
                'headers' => ['Cohort', 'Unique Visitors', 'Share (%)', 'Page Views', 'Avg Time (s)'],
                'rows' => [
                    ['New Visitors', (int) ($nvr['new_visitors'] ?? 0), (float) ($nvr['new_pct'] ?? 0), (int) ($nvr['new_views'] ?? 0), (int) ($nvr['new_avg_duration'] ?? 0)],
                    ['Returning Visitors', (int) ($nvr['returning_visitors'] ?? 0), (float) ($nvr['returning_pct'] ?? 0), (int) ($nvr['returning_views'] ?? 0), (int) ($nvr['returning_avg_duration'] ?? 0)],
                ],
            ];
        }

        if (isset($addons['price_access_conversions'])) {
            $pac = $addons['price_access_conversions'];
            $sections[] = [
                'sheet' => 'Price Access Funnel',
                'title' => 'Price Access Requests vs Orders',
                'headers' => ['Customer', 'Shop Name', 'Mobile', 'State', 'Status', 'Tier', 'Requested At', 'Orders', 'Order Value'],
                'rows' => array_map(fn (array $p): array => [
                    $p['name'],
                    $p['shop_name'],
                    $p['mobile'],
                    $p['state'],
                    $p['status'],
                    $p['price_tier'],
                    $p['requested_at'],
                    (int) $p['orders_count'],
                    (float) $p['total_value'],
                ], $pac['rows'] ?? []),
            ];
        }

        return $sections;
    }
}
