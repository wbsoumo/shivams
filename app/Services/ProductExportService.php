<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SiteSetting;
use App\Services\Concerns\SanitizesSpreadsheetCells;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ProductExportService
{
    use SanitizesSpreadsheetCells;

    /**
     * All customizable product fields available for export.
     *
     * @var array<string, array{label: string, import_header: string, default: bool, type: string}>
     */
    public const AVAILABLE_FIELDS = [
        'sku' => ['label' => 'SKU', 'import_header' => 'sku', 'default' => true, 'type' => 'string'],
        'model_number' => ['label' => 'Model No.', 'import_header' => 'model No.', 'default' => true, 'type' => 'string'],
        'name' => ['label' => 'Product Name', 'import_header' => 'name', 'default' => true, 'type' => 'string'],
        'category' => ['label' => 'Category', 'import_header' => 'category', 'default' => true, 'type' => 'string'],
        'price' => ['label' => 'Wholesale Price (WP)', 'import_header' => 'wp', 'default' => true, 'type' => 'number'],
        'mrp' => ['label' => 'Retail Price (RP)', 'import_header' => 'rp', 'default' => true, 'type' => 'number'],
        'warranty' => ['label' => 'Warranty', 'import_header' => 'warranty', 'default' => true, 'type' => 'string'],
        'stock' => ['label' => 'Stock', 'import_header' => 'stock', 'default' => true, 'type' => 'integer'],
        'min_order_qty' => ['label' => 'Min Order Qty (MOQ)', 'import_header' => 'min_order_qty', 'default' => true, 'type' => 'integer'],
        'unit' => ['label' => 'Unit', 'import_header' => 'unit', 'default' => true, 'type' => 'string'],
        'short_description' => ['label' => 'Short Description', 'import_header' => 'short_description', 'default' => true, 'type' => 'string'],
        'description' => ['label' => 'Full Description', 'import_header' => 'description', 'default' => false, 'type' => 'string'],
        'is_new_launch' => ['label' => 'New Launch', 'import_header' => 'is_new_launch', 'default' => true, 'type' => 'boolean'],
        'is_featured' => ['label' => 'Featured', 'import_header' => 'is_featured', 'default' => true, 'type' => 'boolean'],
        'is_hot' => ['label' => 'HOT Tag', 'import_header' => 'is_hot', 'default' => false, 'type' => 'boolean'],
        'is_active' => ['label' => 'Active Status', 'import_header' => 'is_active', 'default' => true, 'type' => 'boolean'],
        'image' => ['label' => 'Image Path / URL', 'import_header' => 'image', 'default' => false, 'type' => 'string'],
        'sort_order' => ['label' => 'Sort Order', 'import_header' => 'sort_order', 'default' => false, 'type' => 'integer'],
        'created_at' => ['label' => 'Created Date', 'import_header' => 'created_at', 'default' => false, 'type' => 'string'],
    ];

    /**
     * Supported download formats.
     *
     * @var array<string, array{label: string, extension: string, mime: string}>
     */
    public const SUPPORTED_FORMATS = [
        'xlsx' => ['label' => 'Excel (.xlsx)', 'extension' => 'xlsx', 'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'csv' => ['label' => 'CSV (.csv)', 'extension' => 'csv', 'mime' => 'text/csv; charset=UTF-8'],
        'pdf' => ['label' => 'PDF (.pdf)', 'extension' => 'pdf', 'mime' => 'application/pdf'],
        'xls' => ['label' => 'Excel 97-2003 (.xls)', 'extension' => 'xls', 'mime' => 'application/vnd.ms-excel'],
        'json' => ['label' => 'JSON (.json)', 'extension' => 'json', 'mime' => 'application/json'],
    ];

    /**
     * Normalize requested export field keys in their chosen order.
     *
     * @param  list<string>  $fields
     * @return list<string>
     */
    public function normalizeFields(array $fields): array
    {
        $valid = [];
        foreach ($fields as $field) {
            if (is_string($field) && isset(self::AVAILABLE_FIELDS[$field]) && ! in_array($field, $valid, true)) {
                $valid[] = $field;
            }
        }

        if ($valid === []) {
            foreach (self::AVAILABLE_FIELDS as $key => $meta) {
                if ($meta['default']) {
                    $valid[] = $key;
                }
            }
        }

        return $valid;
    }

    /**
     * Build the filtered & sorted Product query from export options.
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildQuery(array $filters): Builder
    {
        $query = Product::query()->with('category');

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $sub) use ($search): void {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('model_number', 'like', "%{$search}%");
            });
        }

        $categoryScope = (string) ($filters['category_scope'] ?? 'all');
        $rawCategories = is_array($filters['categories'] ?? null) ? $filters['categories'] : [];

        if ($categoryScope === 'selected') {
            $includeUncategorized = in_array('uncategorized', $rawCategories, true);
            $categoryIds = array_values(array_unique(array_filter(array_map(
                static fn ($val): int => is_numeric($val) ? (int) $val : 0,
                $rawCategories
            ), static fn (int $id): bool => $id > 0)));

            if (! $includeUncategorized && $categoryIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where(function (Builder $sub) use ($categoryIds, $includeUncategorized): void {
                    if ($categoryIds !== []) {
                        $sub->whereIn('category_id', $categoryIds);
                    }
                    if ($includeUncategorized) {
                        if ($categoryIds !== []) {
                            $sub->orWhereNull('category_id');
                        } else {
                            $sub->whereNull('category_id');
                        }
                    }
                });
            }
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $flag = (string) ($filters['flag'] ?? '');
        if ($flag === 'featured') {
            $query->where('is_featured', true);
        } elseif ($flag === 'new_launch') {
            $query->where('is_new_launch', true);
        }

        $sort = (string) ($filters['sort'] ?? 'category_order');
        match ($sort) {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'latest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'arranged' => $query->ordered(),
            'name_asc' => $query->orderBy('name')->orderBy('id'),
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderBy('id'),
            default => $query->orderedByCategory(true),
        };

        return $query;
    }

    /**
     * Build headers and formatted rows for preview and export writers.
     *
     * @param  Collection<int, Product>  $products
     * @param  list<string>  $fields
     * @return array{headers: list<string>, rows: list<list<mixed>>, json_rows: list<array<string, mixed>>}
     */
    public function buildTableData(
        Collection $products,
        array $fields,
        string $headerStyle = 'readable',
        string $booleanFormat = 'yes_no',
        bool $includeSerial = false
    ): array {
        $fields = $this->normalizeFields($fields);
        $useImportHeaders = $headerStyle === 'import';

        $headers = [];
        if ($includeSerial) {
            $headers[] = $useImportHeaders ? 's_no' : '#';
        }
        foreach ($fields as $field) {
            $meta = self::AVAILABLE_FIELDS[$field];
            $headers[] = $useImportHeaders ? $meta['import_header'] : $meta['label'];
        }

        $rows = [];
        $jsonRows = [];
        foreach ($products->values() as $index => $product) {
            $row = [];
            $jsonItem = [];

            if ($includeSerial) {
                $serial = $index + 1;
                $row[] = $serial;
                $jsonItem['s_no'] = $serial;
            }

            foreach ($fields as $field) {
                $val = $this->extractFieldValue($product, $field, $booleanFormat);
                $row[] = $val;
                $jsonKey = $useImportHeaders ? self::AVAILABLE_FIELDS[$field]['import_header'] : $field;
                $jsonItem[$jsonKey] = $val;
            }

            $rows[] = $row;
            $jsonRows[] = $jsonItem;
        }

        return [
            'headers' => $headers,
            'rows' => $rows,
            'json_rows' => $jsonRows,
        ];
    }

    /**
     * Generate a spreadsheet file (.xlsx, .xls, or .csv) and return its temp file path.
     *
     * @param  Collection<int, Product>  $products
     * @param  list<string>  $fields
     */
    public function writeSpreadsheetFile(
        Collection $products,
        array $fields,
        string $format = 'xlsx',
        string $headerStyle = 'readable',
        string $booleanFormat = 'yes_no',
        bool $includeSerial = false
    ): string {
        $fields = $this->normalizeFields($fields);
        $table = $this->buildTableData($products, $fields, $headerStyle, $booleanFormat, $includeSerial);
        $orderedFieldMeta = [];
        if ($includeSerial) {
            $orderedFieldMeta[] = ['type' => 'integer'];
        }
        foreach ($fields as $field) {
            $orderedFieldMeta[] = self::AVAILABLE_FIELDS[$field];
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Shivams Products');

        foreach ($table['headers'] as $colIndex => $headerText) {
            $cellRef = Coordinate::stringFromColumnIndex($colIndex + 1).'1';
            $sheet->setCellValueExplicit($cellRef, (string) $headerText, DataType::TYPE_STRING);
        }

        $rowNumber = 2;
        foreach ($table['rows'] as $row) {
            foreach ($row as $colIndex => $value) {
                $cellRef = Coordinate::stringFromColumnIndex($colIndex + 1).$rowNumber;
                $type = $orderedFieldMeta[$colIndex]['type'] ?? 'string';

                if ($value === null || $value === '') {
                    $sheet->setCellValue($cellRef, '');
                } elseif (in_array($type, ['number', 'integer'], true) && is_numeric($value)) {
                    $sheet->setCellValue($cellRef, $type === 'integer' ? (int) $value : (float) $value);
                } else {
                    $sheet->setCellValueExplicit($cellRef, $this->sanitizeSpreadsheetCell((string) $value), DataType::TYPE_STRING);
                }
            }
            $rowNumber++;
        }

        if (in_array($format, ['xlsx', 'xls'], true)) {
            $lastColLetter = Coordinate::stringFromColumnIndex(max(1, count($table['headers'])));
            $headerRange = 'A1:'.$lastColLetter.'1';
            $sheet->getStyle($headerRange)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D91E2A']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension(1)->setRowHeight(24);
            $sheet->freezePane('A2');

            for ($col = 1; $col <= count($table['headers']); $col++) {
                $colLetter = Coordinate::stringFromColumnIndex($col);
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }
        }

        $extension = in_array($format, ['xlsx', 'xls', 'csv'], true) ? $format : 'xlsx';
        $tempPath = storage_path('app/products-export-'.Str::random(8).'.'.$extension);

        $writer = match ($extension) {
            'csv' => new Csv($spreadsheet),
            'xls' => new Xls($spreadsheet),
            default => new Xlsx($spreadsheet),
        };
        $writer->save($tempPath);

        return $tempPath;
    }

    /**
     * Render a branded PDF export and return raw PDF bytes.
     *
     * @param  Collection<int, Product>  $products
     * @param  list<string>  $fields
     */
    public function renderPdfBytes(
        Collection $products,
        array $fields,
        string $headerStyle = 'readable',
        string $booleanFormat = 'yes_no',
        bool $includeSerial = false,
        string $title = 'Products Catalog Export',
        string $scopeSummary = 'All Categories'
    ): string {
        $table = $this->buildTableData($products, $fields, $headerStyle, $booleanFormat, $includeSerial);
        $settings = SiteSetting::getAllCached();
        $orientation = count($table['headers']) > 6 ? 'landscape' : 'portrait';

        $pdf = Pdf::loadView('pdf.products-export', [
            'title' => $title !== '' ? $title : 'Products Catalog Export',
            'scopeSummary' => $scopeSummary,
            'headers' => $table['headers'],
            'rows' => $table['rows'],
            'totalCount' => $products->count(),
            'settings' => $settings,
            'generatedAt' => now()->format('d M Y, h:i A'),
        ])->setPaper('a4', $orientation);

        return $pdf->output();
    }

    private function extractFieldValue(Product $product, string $field, string $booleanFormat): mixed
    {
        $yes = $booleanFormat === 'binary' ? '1' : 'Yes';
        $no = $booleanFormat === 'binary' ? '0' : 'No';

        return match ($field) {
            'sku' => $product->sku,
            'model_number' => $product->model_number ?? '',
            'name' => $product->name,
            'category' => $product->category?->name ?? '',
            'price' => (float) $product->price,
            'mrp' => $product->mrp !== null ? (float) $product->mrp : '',
            'warranty' => $product->warranty ?? '',
            'stock' => (int) $product->stock,
            'min_order_qty' => (int) $product->min_order_qty,
            'unit' => $product->unit,
            'short_description' => $product->short_description ?? '',
            'description' => $product->description ?? '',
            'is_new_launch' => $product->is_new_launch ? $yes : $no,
            'is_featured' => $product->is_featured ? $yes : $no,
            'is_hot' => $product->is_hot ? $yes : $no,
            'is_active' => $product->is_active ? $yes : $no,
            'image' => $product->image ?? '',
            'sort_order' => (int) $product->sort_order,
            'created_at' => $product->created_at?->format('Y-m-d H:i:s') ?? '',
            default => '',
        };
    }
}
