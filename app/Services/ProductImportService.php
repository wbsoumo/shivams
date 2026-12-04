<?php

namespace App\Services;

use App\Models\Category;
use App\Models\ImportBatch;
use App\Models\Product;
use App\Models\ProductImportItem;
use App\Models\ProductUpdateLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ProductImportService
{
    /**
     * Parse an uploaded CSV or Excel file and return structured validation preview data.
     *
     * @return array{
     *     filename: string,
     *     file_type: string,
     *     import_mode: string,
     *     total_rows: int,
     *     valid_count: int,
     *     error_count: int,
     *     new_count: int,
     *     update_count: int,
     *     valid_items: list<array<string, mixed>>,
     *     errors: list<array<string, mixed>>
     * }
     */
    public function parseAndValidate(UploadedFile $file, string $importMode = 'mixed'): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        if (count($rows) < 2) {
            return [
                'filename' => $file->getClientOriginalName(),
                'file_type' => strtolower($file->getClientOriginalExtension()),
                'import_mode' => $importMode,
                'total_rows' => 0,
                'valid_count' => 0,
                'error_count' => 1,
                'new_count' => 0,
                'update_count' => 0,
                'valid_items' => [],
                'errors' => [[
                    'row' => 1,
                    'sku' => '',
                    'reason' => 'File has no data rows. Please include a header row and at least one product row.',
                ]],
            ];
        }

        $headerMap = $this->mapHeaders($rows[0]);
        if (! isset($headerMap['sku'])) {
            return [
                'filename' => $file->getClientOriginalName(),
                'file_type' => strtolower($file->getClientOriginalExtension()),
                'import_mode' => $importMode,
                'total_rows' => max(0, count($rows) - 1),
                'valid_count' => 0,
                'error_count' => 1,
                'new_count' => 0,
                'update_count' => 0,
                'valid_items' => [],
                'errors' => [[
                    'row' => 1,
                    'sku' => '',
                    'reason' => 'Missing required "sku" (or "product_code") column in header row.',
                ]],
            ];
        }

        $existingProducts = Product::query()->with('category')->get()->keyBy(
            fn (Product $p): string => strtoupper(trim($p->sku))
        );

        $seenSkus = [];
        $validItems = [];
        $errors = [];
        $newCount = 0;
        $updateCount = 0;
        $totalDataRows = 0;

        foreach (array_slice($rows, 1, null, true) as $rowIndex => $rawRow) {
            $excelRowNumber = $rowIndex + 1;
            $rowAssoc = $this->extractRow($rawRow, $headerMap);

            // Skip completely empty rows
            $nonEmpty = array_filter($rowAssoc, fn ($v): bool => $v !== null && trim((string) $v) !== '');
            if ($nonEmpty === []) {
                continue;
            }

            $totalDataRows++;
            $sku = strtoupper(trim((string) ($rowAssoc['sku'] ?? '')));

            if ($sku === '') {
                $errors[] = [
                    'row' => $excelRowNumber,
                    'sku' => '',
                    'name' => (string) ($rowAssoc['name'] ?? ''),
                    'reason' => 'Missing SKU / Product Code.',
                ];

                continue;
            }

            if (isset($seenSkus[$sku])) {
                $errors[] = [
                    'row' => $excelRowNumber,
                    'sku' => $sku,
                    'name' => (string) ($rowAssoc['name'] ?? ''),
                    'reason' => 'Duplicate SKU in uploaded file (first appeared at row '.$seenSkus[$sku].').',
                ];

                continue;
            }
            $seenSkus[$sku] = $excelRowNumber;

            $existing = $existingProducts->get($sku);

            if ($importMode === 'price_update' && ! $existing) {
                $errors[] = [
                    'row' => $excelRowNumber,
                    'sku' => $sku,
                    'name' => (string) ($rowAssoc['name'] ?? ''),
                    'reason' => 'Product SKU not found in catalog for price update.',
                ];

                continue;
            }

            // Validate price when provided or when creating/updating price
            $rawPrice = $rowAssoc['price'] ?? null;
            $hasPrice = $rawPrice !== null && trim((string) $rawPrice) !== '';
            $parsedPrice = null;

            if ($hasPrice) {
                $cleanPrice = str_replace([',', '₹', 'INR', ' '], '', (string) $rawPrice);
                if (! is_numeric($cleanPrice) || (float) $cleanPrice < 0) {
                    $errors[] = [
                        'row' => $excelRowNumber,
                        'sku' => $sku,
                        'name' => (string) ($rowAssoc['name'] ?? ($existing->name ?? '')),
                        'reason' => 'Invalid price value: "'.$rawPrice.'". Price must be a non-negative number.',
                    ];

                    continue;
                }
                $parsedPrice = round((float) $cleanPrice, 2);
            } elseif ($importMode === 'price_update' || ! $existing) {
                $errors[] = [
                    'row' => $excelRowNumber,
                    'sku' => $sku,
                    'name' => (string) ($rowAssoc['name'] ?? ($existing->name ?? '')),
                    'reason' => 'Missing required wholesale price (WP / price) value.',
                ];

                continue;
            }

            // Validate RP / MRP if provided
            $parsedMrp = null;
            if (isset($rowAssoc['mrp']) && trim((string) $rowAssoc['mrp']) !== '') {
                $cleanMrp = str_replace([',', '₹', 'INR', ' '], '', (string) $rowAssoc['mrp']);
                if (! is_numeric($cleanMrp) || (float) $cleanMrp < 0) {
                    $errors[] = [
                        'row' => $excelRowNumber,
                        'sku' => $sku,
                        'name' => (string) ($rowAssoc['name'] ?? ($existing->name ?? '')),
                        'reason' => 'Invalid RP / MRP value: "'.$rowAssoc['mrp'].'".',
                    ];

                    continue;
                }
                $parsedMrp = round((float) $cleanMrp, 2);
            }

            // Validate Stock if provided
            $parsedStock = null;
            if (isset($rowAssoc['stock']) && trim((string) $rowAssoc['stock']) !== '') {
                if (! is_numeric($rowAssoc['stock']) || (int) $rowAssoc['stock'] < 0) {
                    $errors[] = [
                        'row' => $excelRowNumber,
                        'sku' => $sku,
                        'name' => (string) ($rowAssoc['name'] ?? ($existing->name ?? '')),
                        'reason' => 'Invalid stock value: "'.$rowAssoc['stock'].'".',
                    ];

                    continue;
                }
                $parsedStock = (int) $rowAssoc['stock'];
            }

            if (! $existing) {
                $name = trim((string) ($rowAssoc['name'] ?? ''));
                if ($name === '') {
                    $errors[] = [
                        'row' => $excelRowNumber,
                        'sku' => $sku,
                        'name' => '',
                        'reason' => 'Product name is required when creating a new SKU.',
                    ];

                    continue;
                }

                $newCount++;
                $validItems[] = [
                    'row' => $excelRowNumber,
                    'product_id' => null,
                    'sku' => $sku,
                    'action_type' => 'create',
                    'old_price' => null,
                    'new_price' => $parsedPrice,
                    'old_data' => null,
                    'new_data' => [
                        'sku' => $sku,
                        'model_number' => trim((string) ($rowAssoc['model_number'] ?? '')) ?: null,
                        'name' => $name,
                        'category' => trim((string) ($rowAssoc['category'] ?? 'General')),
                        'price' => $parsedPrice,
                        'mrp' => $parsedMrp,
                        'warranty' => trim((string) ($rowAssoc['warranty'] ?? '')) ?: null,
                        'stock' => $parsedStock ?? 0,
                        'min_order_qty' => max(1, (int) ($rowAssoc['min_order_qty'] ?? 1)),
                        'unit' => trim((string) ($rowAssoc['unit'] ?? '')) ?: 'Piece',
                        'short_description' => trim((string) ($rowAssoc['short_description'] ?? '')),
                        'description' => trim((string) ($rowAssoc['description'] ?? '')),
                        'image' => trim((string) ($rowAssoc['image'] ?? '')),
                        'is_new_launch' => $this->toBool($rowAssoc['is_new_launch'] ?? false),
                        'is_featured' => $this->toBool($rowAssoc['is_featured'] ?? false),
                        'is_active' => $this->toBool($rowAssoc['is_active'] ?? true),
                    ],
                ];
            } else {
                $updateCount++;
                $oldData = [
                    'sku' => $existing->sku,
                    'model_number' => $existing->model_number,
                    'name' => $existing->name,
                    'category' => $existing->category?->name ?? '',
                    'price' => (float) $existing->price,
                    'mrp' => $existing->mrp !== null ? (float) $existing->mrp : null,
                    'warranty' => $existing->warranty,
                    'stock' => $existing->stock,
                    'min_order_qty' => $existing->min_order_qty,
                    'unit' => $existing->unit,
                    'short_description' => $existing->short_description,
                    'description' => $existing->description,
                    'image' => $existing->image,
                    'is_new_launch' => $existing->is_new_launch,
                    'is_featured' => $existing->is_featured,
                    'is_active' => $existing->is_active,
                ];

                $newData = $oldData;
                if (isset($rowAssoc['model_number']) && trim((string) $rowAssoc['model_number']) !== '') {
                    $newData['model_number'] = trim((string) $rowAssoc['model_number']);
                }
                if (isset($rowAssoc['name']) && trim((string) $rowAssoc['name']) !== '') {
                    $newData['name'] = trim((string) $rowAssoc['name']);
                }
                if (isset($rowAssoc['category']) && trim((string) $rowAssoc['category']) !== '') {
                    $newData['category'] = trim((string) $rowAssoc['category']);
                }
                if ($parsedPrice !== null) {
                    $newData['price'] = $parsedPrice;
                }
                if ($parsedMrp !== null) {
                    $newData['mrp'] = $parsedMrp;
                }
                if (isset($rowAssoc['warranty']) && trim((string) $rowAssoc['warranty']) !== '') {
                    $newData['warranty'] = trim((string) $rowAssoc['warranty']);
                }
                if ($parsedStock !== null) {
                    $newData['stock'] = $parsedStock;
                }
                if (isset($rowAssoc['min_order_qty']) && is_numeric($rowAssoc['min_order_qty'])) {
                    $newData['min_order_qty'] = max(1, (int) $rowAssoc['min_order_qty']);
                }
                if (isset($rowAssoc['unit']) && trim((string) $rowAssoc['unit']) !== '') {
                    $newData['unit'] = trim((string) $rowAssoc['unit']);
                }
                if (isset($rowAssoc['short_description']) && trim((string) $rowAssoc['short_description']) !== '') {
                    $newData['short_description'] = trim((string) $rowAssoc['short_description']);
                }
                if (isset($rowAssoc['description']) && trim((string) $rowAssoc['description']) !== '') {
                    $newData['description'] = trim((string) $rowAssoc['description']);
                }
                if (isset($rowAssoc['image']) && trim((string) $rowAssoc['image']) !== '') {
                    $newData['image'] = trim((string) $rowAssoc['image']);
                }
                if (isset($rowAssoc['is_new_launch']) && trim((string) $rowAssoc['is_new_launch']) !== '') {
                    $newData['is_new_launch'] = $this->toBool($rowAssoc['is_new_launch']);
                }
                if (isset($rowAssoc['is_featured']) && trim((string) $rowAssoc['is_featured']) !== '') {
                    $newData['is_featured'] = $this->toBool($rowAssoc['is_featured']);
                }
                if (isset($rowAssoc['is_active']) && trim((string) $rowAssoc['is_active']) !== '') {
                    $newData['is_active'] = $this->toBool($rowAssoc['is_active']);
                }

                $validItems[] = [
                    'row' => $excelRowNumber,
                    'product_id' => $existing->id,
                    'sku' => $sku,
                    'action_type' => 'update',
                    'old_price' => (float) $existing->price,
                    'new_price' => $newData['price'],
                    'old_data' => $oldData,
                    'new_data' => $newData,
                ];
            }
        }

        return [
            'filename' => $file->getClientOriginalName(),
            'file_type' => strtolower($file->getClientOriginalExtension()),
            'import_mode' => $importMode,
            'total_rows' => $totalDataRows,
            'valid_count' => count($validItems),
            'error_count' => count($errors),
            'new_count' => $newCount,
            'update_count' => $updateCount,
            'valid_items' => $validItems,
            'errors' => $errors,
        ];
    }

    /**
     * Stage validated preview rows into Pending Review (import_batches + product_import_items).
     *
     * @param  array<string, mixed>  $preview
     */
    public function stageToPendingReview(array $preview, User $admin, ?string $notes = null): ImportBatch
    {
        return DB::transaction(function () use ($preview, $admin, $notes): ImportBatch {
            $batch = ImportBatch::query()->create([
                'batch_code' => 'IMP-'.now()->format('Ymd-His').'-'.strtoupper(Str::random(3)),
                'uploaded_by' => $admin->id,
                'filename' => $preview['filename'],
                'file_type' => $preview['file_type'] ?: 'csv',
                'import_mode' => $preview['import_mode'] ?: 'mixed',
                'total_rows' => $preview['total_rows'],
                'valid_rows' => $preview['valid_count'],
                'error_rows' => $preview['error_count'],
                'new_products_count' => $preview['new_count'],
                'updates_count' => $preview['update_count'],
                'errors_json' => $preview['errors'],
                'status' => $preview['valid_count'] > 0 ? 'pending_review' : 'rejected',
                'notes' => $notes,
            ]);

            foreach ($preview['valid_items'] as $item) {
                ProductImportItem::query()->create([
                    'import_batch_id' => $batch->id,
                    'product_id' => $item['product_id'],
                    'sku' => $item['sku'],
                    'action_type' => $item['action_type'],
                    'old_data' => $item['old_data'],
                    'new_data' => $item['new_data'],
                    'old_price' => $item['old_price'],
                    'new_price' => $item['new_price'],
                    'status' => 'pending',
                ]);
            }

            return $batch;
        });
    }

    /**
     * Approve selected import items (or all pending items in a batch), updating live products and logging backups.
     *
     * @param  list<int>  $itemIds
     */
    public function approveItems(array $itemIds, User $admin): int
    {
        return DB::transaction(function () use ($itemIds, $admin): int {
            $items = ProductImportItem::query()
                ->whereIn('id', $itemIds)
                ->where('status', 'pending')
                ->with('batch', 'product')
                ->get();

            $approvedCount = 0;
            $touchedBatchIds = [];

            foreach ($items as $item) {
                $newData = $item->new_data;
                $categoryId = $this->resolveCategoryId($newData['category'] ?? null);

                if ($item->action_type === 'create') {
                    $baseSlug = Str::slug($newData['name'].' '.$item->sku);
                    $slug = $baseSlug ?: Str::slug($item->sku);
                    if (Product::query()->where('slug', $slug)->exists()) {
                        $slug .= '-'.strtolower(Str::random(4));
                    }

                    $product = Product::query()->create([
                        'category_id' => $categoryId,
                        'sku' => $item->sku,
                        'model_number' => ! empty($newData['model_number']) ? $newData['model_number'] : null,
                        'name' => $newData['name'],
                        'slug' => $slug,
                        'short_description' => $newData['short_description'] ?: null,
                        'description' => $newData['description'] ?: null,
                        'price' => $newData['price'],
                        'mrp' => $newData['mrp'] ?? null,
                        'stock' => (int) ($newData['stock'] ?? 0),
                        'min_order_qty' => max(1, (int) ($newData['min_order_qty'] ?? 1)),
                        'unit' => $newData['unit'] ?? 'Piece',
                        'warranty' => ! empty($newData['warranty']) ? $newData['warranty'] : null,
                        'image' => ! empty($newData['image']) ? $newData['image'] : null,
                        'is_new_launch' => (bool) ($newData['is_new_launch'] ?? false),
                        'is_featured' => (bool) ($newData['is_featured'] ?? false),
                        'is_active' => (bool) ($newData['is_active'] ?? true),
                    ]);

                    $item->update([
                        'product_id' => $product->id,
                        'status' => 'approved',
                        'reviewed_by' => $admin->id,
                        'reviewed_at' => now(),
                    ]);

                    ProductUpdateLog::query()->create([
                        'product_id' => $product->id,
                        'import_batch_id' => $item->import_batch_id,
                        'user_id' => $admin->id,
                        'sku' => $product->sku,
                        'action' => 'created',
                        'old_values' => null,
                        'new_values' => $product->toArray(),
                        'description' => 'Created via bulk import batch '.$item->batch->batch_code,
                    ]);
                } else {
                    $product = $item->product ?? Product::query()->where('sku', $item->sku)->first();
                    if (! $product) {
                        continue;
                    }

                    $snapshot = [
                        'category_id' => $product->category_id,
                        'model_number' => $product->model_number,
                        'name' => $product->name,
                        'short_description' => $product->short_description,
                        'description' => $product->description,
                        'price' => (float) $product->price,
                        'mrp' => $product->mrp !== null ? (float) $product->mrp : null,
                        'stock' => $product->stock,
                        'min_order_qty' => $product->min_order_qty,
                        'unit' => $product->unit,
                        'warranty' => $product->warranty,
                        'image' => $product->image,
                        'is_new_launch' => $product->is_new_launch,
                        'is_featured' => $product->is_featured,
                        'is_active' => $product->is_active,
                    ];

                    $product->update([
                        'category_id' => $categoryId ?? $product->category_id,
                        'model_number' => array_key_exists('model_number', $newData) ? ($newData['model_number'] ?: null) : $product->model_number,
                        'name' => $newData['name'] ?? $product->name,
                        'short_description' => $newData['short_description'] ?? $product->short_description,
                        'description' => $newData['description'] ?? $product->description,
                        'price' => $newData['price'] ?? $product->price,
                        'mrp' => array_key_exists('mrp', $newData) ? $newData['mrp'] : $product->mrp,
                        'stock' => $newData['stock'] ?? $product->stock,
                        'min_order_qty' => $newData['min_order_qty'] ?? $product->min_order_qty,
                        'unit' => $newData['unit'] ?? $product->unit,
                        'warranty' => array_key_exists('warranty', $newData) ? ($newData['warranty'] ?: null) : $product->warranty,
                        'image' => ! empty($newData['image']) ? $newData['image'] : $product->image,
                        'is_new_launch' => $newData['is_new_launch'] ?? $product->is_new_launch,
                        'is_featured' => $newData['is_featured'] ?? $product->is_featured,
                        'is_active' => $newData['is_active'] ?? $product->is_active,
                    ]);

                    $item->update([
                        'product_id' => $product->id,
                        'status' => 'approved',
                        'reviewed_by' => $admin->id,
                        'reviewed_at' => now(),
                    ]);

                    $action = ((float) $snapshot['price'] !== (float) $product->price || (float) ($snapshot['mrp'] ?? 0) !== (float) ($product->mrp ?? 0))
                        ? 'price_updated'
                        : 'updated';

                    ProductUpdateLog::query()->create([
                        'product_id' => $product->id,
                        'import_batch_id' => $item->import_batch_id,
                        'user_id' => $admin->id,
                        'sku' => $product->sku,
                        'action' => $action,
                        'old_values' => $snapshot,
                        'new_values' => $product->fresh()->only(array_keys($snapshot)),
                        'description' => 'Approved from batch '.$item->batch->batch_code,
                    ]);
                }

                $approvedCount++;
                $touchedBatchIds[$item->import_batch_id] = true;
            }

            foreach (array_keys($touchedBatchIds) as $batchId) {
                $this->refreshBatchStatus($batchId, $admin);
            }

            return $approvedCount;
        });
    }

    /**
     * Reject selected import items.
     *
     * @param  list<int>  $itemIds
     */
    public function rejectItems(array $itemIds, User $admin, ?string $reason = null): int
    {
        return DB::transaction(function () use ($itemIds, $admin, $reason): int {
            $items = ProductImportItem::query()
                ->whereIn('id', $itemIds)
                ->where('status', 'pending')
                ->get();

            $touchedBatchIds = [];
            foreach ($items as $item) {
                $item->update([
                    'status' => 'rejected',
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'rejection_reason' => $reason,
                ]);
                $touchedBatchIds[$item->import_batch_id] = true;
            }

            foreach (array_keys($touchedBatchIds) as $batchId) {
                $this->refreshBatchStatus($batchId, $admin);
            }

            return $items->count();
        });
    }

    /**
     * Roll back all approved changes made by an import batch using recorded snapshot logs.
     */
    public function rollbackBatch(ImportBatch $batch, User $admin): int
    {
        return DB::transaction(function () use ($batch, $admin): int {
            $logs = ProductUpdateLog::query()
                ->where('import_batch_id', $batch->id)
                ->whereIn('action', ['created', 'updated', 'price_updated'])
                ->orderByDesc('id')
                ->get();

            $restored = 0;

            foreach ($logs as $log) {
                $product = $log->product_id ? Product::query()->find($log->product_id) : null;
                if (! $product) {
                    continue;
                }

                if ($log->action === 'created') {
                    $before = $product->toArray();
                    $product->update(['is_active' => false]);
                    ProductUpdateLog::query()->create([
                        'product_id' => $product->id,
                        'import_batch_id' => $batch->id,
                        'user_id' => $admin->id,
                        'sku' => $product->sku,
                        'action' => 'rolled_back',
                        'old_values' => $before,
                        'new_values' => ['is_active' => false],
                        'description' => 'Rolled back newly imported product (deactivated) from batch '.$batch->batch_code,
                    ]);
                    $restored++;
                } elseif (is_array($log->old_values)) {
                    $before = $product->only(array_keys($log->old_values));
                    $product->update($log->old_values);
                    ProductUpdateLog::query()->create([
                        'product_id' => $product->id,
                        'import_batch_id' => $batch->id,
                        'user_id' => $admin->id,
                        'sku' => $product->sku,
                        'action' => 'rolled_back',
                        'old_values' => $before,
                        'new_values' => $log->old_values,
                        'description' => 'Rolled back prices/details to pre-batch snapshot from '.$batch->batch_code,
                    ]);
                    $restored++;
                }
            }

            $batch->update([
                'status' => 'rolled_back',
                'rolled_back_at' => now(),
                'rolled_back_by' => $admin->id,
            ]);

            return $restored;
        });
    }

    /**
     * Build a downloadable sample XLSX or CSV spreadsheet containing current catalog SKUs and an example new product.
     */
    public function writeSampleFile(string $format = 'xlsx'): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Shivams Products');

        $headers = [
            'sku',
            'model No.',
            'name',
            'category',
            'wp',
            'rp',
            'warranty',
            'stock',
            'min_order_qty',
            'unit',
            'short_description',
            'is_new_launch',
            'is_featured',
            'is_active',
        ];
        $sheet->fromArray($headers, null, 'A1');

        $rowNum = 2;
        $products = Product::query()->with('category')->orderBy('id')->limit(15)->get();
        foreach ($products as $product) {
            $sheet->fromArray([
                $product->sku,
                $product->model_number ?? '',
                $product->name,
                $product->category?->name ?? 'General',
                (float) $product->price,
                $product->mrp !== null ? (float) $product->mrp : '',
                $product->warranty ?? '',
                $product->stock,
                $product->min_order_qty,
                $product->unit,
                $product->short_description ?? '',
                $product->is_new_launch ? '1' : '0',
                $product->is_featured ? '1' : '0',
                $product->is_active ? '1' : '0',
            ], null, 'A'.$rowNum);
            $rowNum++;
        }

        if ($products->isEmpty()) {
            $sheet->fromArray([
                'SHV-SAMPLE-001',
                'SH-CH30',
                "Shivam's 30W Fast Charger",
                'Chargers',
                349.00,
                999.00,
                '6 Months',
                100,
                5,
                'Piece',
                'Compact 30W fast charger with Type-C cable',
                '1',
                '1',
                '1',
            ], null, 'A2');
        }

        $tempPath = storage_path('app/sample-products-'.Str::random(6).'.'.$format);
        if ($format === 'csv') {
            $writer = new Csv($spreadsheet);
        } else {
            $writer = new Xlsx($spreadsheet);
        }
        $writer->save($tempPath);

        return $tempPath;
    }

    /**
     * Map flexible header names to canonical field keys.
     *
     * @param  array<int, mixed>  $headerRow
     * @return array<string, int>
     */
    private function mapHeaders(array $headerRow): array
    {
        $aliases = [
            'sku' => ['sku', 'product_code', 'code', 'item_code', 'product_sku'],
            'model_number' => ['model_no', 'model_number', 'model', 'model_name'],
            'name' => ['name', 'product_name', 'title', 'item_name'],
            'category' => ['category', 'category_name'],
            'price' => ['wp', 'wholesale_price', 'w_p', 'price', 'new_price', 'rate', 'dealer_price', 'selling_price'],
            'mrp' => ['rp', 'retail_price', 'r_p', 'mrp', 'list_price'],
            'warranty' => ['warranty', 'warranty_period', 'guarantee'],
            'stock' => ['stock', 'qty', 'quantity', 'available_stock'],
            'min_order_qty' => ['min_order_qty', 'moq', 'min_qty'],
            'unit' => ['unit', 'uom'],
            'short_description' => ['short_description', 'summary'],
            'description' => ['description', 'details'],
            'image' => ['image', 'image_url', 'photo'],
            'is_new_launch' => ['is_new_launch', 'new_launch'],
            'is_featured' => ['is_featured', 'featured'],
            'is_active' => ['is_active', 'active', 'status'],
        ];

        $map = [];
        foreach ($headerRow as $index => $cell) {
            $normalized = Str::snake(strtolower(trim((string) $cell)));
            $normalized = trim((string) preg_replace('/_+/', '_', str_replace([' ', '-', '.'], ['_', '_', ''], $normalized)), '_');

            foreach ($aliases as $canonical => $candidates) {
                if (in_array($normalized, $candidates, true) && ! isset($map[$canonical])) {
                    $map[$canonical] = $index;
                }
            }
        }

        return $map;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $headerMap
     * @return array<string, mixed>
     */
    private function extractRow(array $row, array $headerMap): array
    {
        $data = [];
        foreach ($headerMap as $field => $colIndex) {
            $data[$field] = $row[$colIndex] ?? null;
        }

        return $data;
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $str = strtolower(trim((string) $value));

        return in_array($str, ['1', 'true', 'yes', 'y', 'active'], true);
    }

    private function resolveCategoryId(?string $categoryName): ?int
    {
        $name = trim((string) $categoryName);
        if ($name === '') {
            return null;
        }

        $slug = Str::slug($name);
        $category = Category::query()
            ->where('slug', $slug)
            ->orWhereRaw('LOWER(name) = ?', [strtolower($name)])
            ->first();

        if (! $category) {
            $category = Category::query()->create([
                'name' => $name,
                'slug' => $slug ?: 'cat-'.Str::random(5),
                'sort_order' => (int) Category::query()->max('sort_order') + 1,
                'is_active' => true,
            ]);
        }

        return $category->id;
    }

    private function refreshBatchStatus(int $batchId, User $admin): void
    {
        $batch = ImportBatch::query()->find($batchId);
        if (! $batch) {
            return;
        }

        $pending = $batch->items()->where('status', 'pending')->count();
        $approved = $batch->items()->where('status', 'approved')->count();
        $rejected = $batch->items()->where('status', 'rejected')->count();

        if ($pending > 0) {
            $status = $approved > 0 ? 'partially_approved' : 'pending_review';
        } elseif ($approved > 0 && $rejected > 0) {
            $status = 'partially_approved';
        } elseif ($approved > 0) {
            $status = 'approved';
        } else {
            $status = 'rejected';
        }

        $batch->update([
            'status' => $status,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);
    }
}
