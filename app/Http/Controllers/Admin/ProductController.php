<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PriceGroup;
use App\Models\Product;
use App\Models\ProductUpdateLog;
use App\Services\MediaUploadService;
use App\Services\ProductExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProductController extends Controller
{
    public function __construct(
        public MediaUploadService $mediaService,
        public ProductExportService $exportService
    ) {}

    /**
     * List all products with search and filters.
     */
    public function index(Request $request): View
    {
        $query = Product::query()->with('category');

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('model_number', 'like', "%{$term}%");
            });
        }

        if ($request->input('category_id') === 'uncategorized') {
            $query->whereNull('category_id');
        } elseif ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $sort = (string) $request->input('sort', 'category_order');
        if (! in_array($sort, ['category_order', 'oldest', 'latest', 'arranged', 'name_asc', 'price_asc', 'price_desc'], true)) {
            $sort = 'category_order';
        }

        match ($sort) {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'latest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'arranged' => $query->ordered(),
            'name_asc' => $query->orderBy('name')->orderBy('id'),
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderBy('id'),
            default => $query->orderedByCategory(true),
        };

        $products = $query->paginate(20)->withQueryString();
        $categories = Category::query()->orderBy('sort_order')->orderBy('id')->get();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => $categories,
            'sort' => $sort,
        ]);
    }

    /**
     * Show create product form.
     */
    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'min_order_qty' => 1, 'unit' => 'Piece']),
            'categories' => Category::query()->orderBy('sort_order')->get(),
            'priceGroups' => PriceGroup::query()->orderBy('sort_order')->get(),
        ]);
    }

    /**
     * Store a newly created product.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'exists:categories,id'],
            'price_group_id' => ['nullable', 'exists:price_groups,id'],
            'sku' => ['required', 'string', 'max:100', 'unique:products,sku'],
            'model_number' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:200'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'mrp' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_order_qty' => ['required', 'integer', 'min:1'],
            'unit' => ['required', 'string', 'max:40'],
            'warranty' => ['nullable', 'string', 'max:120'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg', 'max:10240'],
            'selected_image' => ['nullable', 'string', 'max:255'],
            'gallery_images' => ['nullable', 'array'],
            'gallery_images.*' => ['string', 'max:255'],
            'gallery_files' => ['nullable', 'array'],
            'gallery_files.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif,svg', 'max:10240'],
            'is_new_launch' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_hot' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
        ]);

        $sku = strtoupper(trim($validated['sku']));
        $slug = Str::slug($validated['name'].'-'.$sku);
        if (Product::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.strtolower(Str::random(4));
        }

        $imagePath = $request->hasFile('image')
            ? $this->mediaService->upload($request->file('image'), 'products')
            : (! empty($validated['selected_image']) ? ltrim($validated['selected_image'], '/') : null);

        $gallery = $this->buildGalleryArray($request);

        $product = Product::query()->create([
            'category_id' => $validated['category_id'] ?? null,
            'price_group_id' => $validated['price_group_id'] ?? null,
            'sku' => $sku,
            'model_number' => ! empty($validated['model_number']) ? trim((string) $validated['model_number']) : null,
            'name' => $validated['name'],
            'slug' => $slug,
            'short_description' => $validated['short_description'] ?? null,
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'mrp' => $validated['mrp'] ?? null,
            'stock' => $validated['stock'],
            'min_order_qty' => $validated['min_order_qty'],
            'unit' => $validated['unit'],
            'warranty' => ! empty($validated['warranty']) ? trim((string) $validated['warranty']) : null,
            'image' => $imagePath,
            'gallery' => $gallery,
            'is_new_launch' => $request->boolean('is_new_launch'),
            'is_featured' => $request->boolean('is_featured'),
            'is_hot' => $request->boolean('is_hot'),
            'is_active' => $request->boolean('is_active'),
            'meta_title' => ! empty($validated['meta_title']) ? trim((string) $validated['meta_title']) : null,
            'meta_description' => ! empty($validated['meta_description']) ? trim((string) $validated['meta_description']) : null,
            'sort_order' => (int) Product::query()->max('sort_order') + 1,
        ]);

        ProductUpdateLog::query()->create([
            'product_id' => $product->id,
            'user_id' => Auth::id(),
            'sku' => $product->sku,
            'action' => 'created',
            'old_values' => null,
            'new_values' => $product->toArray(),
            'description' => 'Manually created by admin',
        ]);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product "'.$product->name.'" created successfully.');
    }

    /**
     * Show edit product form.
     */
    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::query()->orderBy('sort_order')->get(),
            'priceGroups' => PriceGroup::query()->orderBy('sort_order')->get(),
        ]);
    }

    /**
     * Update an existing product.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'exists:categories,id'],
            'price_group_id' => ['nullable', 'exists:price_groups,id'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product->id)],
            'model_number' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:200'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'mrp' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_order_qty' => ['required', 'integer', 'min:1'],
            'unit' => ['required', 'string', 'max:40'],
            'warranty' => ['nullable', 'string', 'max:120'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg', 'max:10240'],
            'selected_image' => ['nullable', 'string', 'max:255'],
            'gallery_images' => ['nullable', 'array'],
            'gallery_images.*' => ['string', 'max:255'],
            'gallery_files' => ['nullable', 'array'],
            'gallery_files.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif,svg', 'max:10240'],
            'is_new_launch' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_hot' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
        ]);

        $oldValues = $product->only(['sku', 'name', 'category_id', 'price', 'mrp', 'warranty', 'stock', 'is_active']);

        $imagePath = $product->image;
        if ($request->hasFile('image')) {
            $imagePath = $this->mediaService->upload($request->file('image'), 'products');
        } elseif (! empty($validated['selected_image'])) {
            $imagePath = ltrim($validated['selected_image'], '/');
        }

        $gallery = $this->buildGalleryArray($request);

        $product->update([
            'category_id' => $validated['category_id'] ?? null,
            'price_group_id' => $validated['price_group_id'] ?? null,
            'sku' => strtoupper(trim($validated['sku'])),
            'model_number' => ! empty($validated['model_number']) ? trim((string) $validated['model_number']) : null,
            'name' => $validated['name'],
            'short_description' => $validated['short_description'] ?? null,
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'mrp' => $validated['mrp'] ?? null,
            'stock' => $validated['stock'],
            'min_order_qty' => $validated['min_order_qty'],
            'unit' => $validated['unit'],
            'warranty' => ! empty($validated['warranty']) ? trim((string) $validated['warranty']) : null,
            'image' => $imagePath,
            'gallery' => $gallery,
            'is_new_launch' => $request->boolean('is_new_launch'),
            'is_featured' => $request->boolean('is_featured'),
            'is_hot' => $request->boolean('is_hot'),
            'is_active' => $request->boolean('is_active'),
            'meta_title' => ! empty($validated['meta_title']) ? trim((string) $validated['meta_title']) : null,
            'meta_description' => ! empty($validated['meta_description']) ? trim((string) $validated['meta_description']) : null,
            'sort_order' => (int) Product::query()->max('sort_order') + 1,
        ]);

        $action = ((float) $oldValues['price'] !== (float) $product->price) ? 'price_updated' : 'updated';

        ProductUpdateLog::query()->create([
            'product_id' => $product->id,
            'user_id' => Auth::id(),
            'sku' => $product->sku,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $product->fresh()->only(['sku', 'name', 'category_id', 'price', 'mrp', 'warranty', 'stock', 'is_active']),
            'description' => 'Manually updated by admin',
        ]);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product "'.$product->name.'" updated successfully.');
    }

    /**
     * Toggle active/inactive visibility for a single product.
     */
    public function toggleStatus(Product $product): RedirectResponse
    {
        $oldActive = $product->is_active;
        $product->update(['is_active' => ! $oldActive]);

        ProductUpdateLog::query()->create([
            'product_id' => $product->id,
            'user_id' => Auth::id(),
            'sku' => $product->sku,
            'action' => 'updated',
            'old_values' => ['is_active' => $oldActive],
            'new_values' => ['is_active' => $product->is_active],
            'description' => $product->is_active ? 'Activated product' : 'Deactivated product',
        ]);

        return back()->with('success', 'Product "'.$product->name.'" is now '.($product->is_active ? 'Active' : 'Inactive').'.');
    }

    /**
     * Delete a product.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $sku = $product->sku;
        $name = $product->name;

        ProductUpdateLog::query()->create([
            'product_id' => null,
            'user_id' => Auth::id(),
            'sku' => $sku,
            'action' => 'deleted',
            'old_values' => $product->toArray(),
            'new_values' => null,
            'description' => 'Deleted product '.$name,
        ]);

        $this->mediaService->deleteIfCustom($product->image);
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', 'Product "'.$name.'" deleted.');
    }

    /**
     * Show drag-and-drop Product Arrangement manager.
     */
    public function arrange(): View
    {
        $products = Product::query()
            ->with('category')
            ->orderedByCategory()
            ->get();

        $categories = Category::query()->orderBy('sort_order')->orderBy('id')->get();

        return view('admin.products.arrange', [
            'products' => $products,
            'categories' => $categories,
        ]);
    }

    /**
     * Persist drag-and-drop product display order globally.
     */
    public function saveArrangement(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['required', 'integer', 'distinct', 'exists:products,id'],
        ]);

        $orderedIds = array_values(array_map('intval', $validated['ordered_ids']));

        DB::transaction(function () use ($orderedIds): void {
            $position = 1;
            foreach ($orderedIds as $productId) {
                Product::query()
                    ->where('id', $productId)
                    ->update(['sort_order' => $position++]);
            }

            // Preserve any unsubmitted/newly created products cleanly at the end
            $remainingIds = Product::query()
                ->whereNotIn('id', $orderedIds)
                ->orderedByCategory()
                ->pluck('id');

            foreach ($remainingIds as $remainingId) {
                Product::query()
                    ->where('id', $remainingId)
                    ->update(['sort_order' => $position++]);
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Product display arrangement saved and applied across the storefront.',
            ]);
        }

        return redirect()->route('admin.products.arrange')
            ->with('success', 'Product display arrangement saved! This order now applies everywhere on the site.');
    }

    /**
     * Show customizable product export builder page.
     */
    public function export(Request $request): View
    {
        $categories = Category::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $uncategorizedCount = Product::query()->whereNull('category_id')->count();

        $requestedCategory = (string) $request->query('category_id', '');
        $initialCategoryScope = $requestedCategory !== '' ? 'selected' : 'all';
        $initialCategories = $requestedCategory !== '' ? [$requestedCategory] : [];

        $initialFilters = [
            'q' => (string) $request->query('q', ''),
            'category_scope' => $initialCategoryScope,
            'categories' => $initialCategories,
            'status' => (string) $request->query('status', ''),
            'flag' => '',
            'sort' => (string) $request->query('sort', 'category_order'),
        ];

        $defaultFields = $this->exportService->normalizeFields([]);
        $previewQuery = $this->exportService->buildQuery($initialFilters);
        $initialMatchCount = (clone $previewQuery)->count();
        $sampleProducts = $previewQuery->limit(5)->get();
        $initialTable = $this->exportService->buildTableData($sampleProducts, $defaultFields);

        return view('admin.products.export', [
            'categories' => $categories,
            'uncategorizedCount' => $uncategorizedCount,
            'availableFields' => ProductExportService::AVAILABLE_FIELDS,
            'supportedFormats' => ProductExportService::SUPPORTED_FORMATS,
            'initialFilters' => $initialFilters,
            'initialMatchCount' => $initialMatchCount,
            'initialTable' => $initialTable,
        ]);
    }

    /**
     * Return live JSON count & sample rows for the export builder preview.
     */
    public function exportPreview(Request $request): JsonResponse
    {
        $filters = [
            'q' => (string) $request->input('q', ''),
            'category_scope' => (string) $request->input('category_scope', 'all'),
            'categories' => is_array($request->input('categories')) ? $request->input('categories') : [],
            'status' => (string) $request->input('status', ''),
            'flag' => (string) $request->input('flag', ''),
            'sort' => (string) $request->input('sort', 'category_order'),
        ];

        $fields = $this->exportService->normalizeFields(
            is_array($request->input('fields')) ? $request->input('fields') : []
        );
        $headerStyle = (string) $request->input('header_style', 'readable');
        $booleanFormat = (string) $request->input('boolean_format', 'yes_no');
        $includeSerial = $request->boolean('include_serial');

        $query = $this->exportService->buildQuery($filters);
        $count = (clone $query)->count();
        $sample = $query->limit(5)->get();
        $table = $this->exportService->buildTableData($sample, $fields, $headerStyle, $booleanFormat, $includeSerial);

        return response()->json([
            'count' => $count,
            'headers' => $table['headers'],
            'rows' => $table['rows'],
        ]);
    }

    /**
     * Download customized product export in Excel (.xlsx / .xls), CSV, PDF, or JSON.
     */
    public function exportDownload(Request $request): Response|BinaryFileResponse|RedirectResponse
    {
        $allowedFields = array_keys(ProductExportService::AVAILABLE_FIELDS);
        $allowedFormats = array_keys(ProductExportService::SUPPORTED_FORMATS);

        $validated = $request->validate([
            'format' => ['required', 'string', Rule::in($allowedFormats)],
            'category_scope' => ['required', 'in:all,selected'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['string'],
            'fields' => ['required', 'array', 'min:1'],
            'fields.*' => ['string', Rule::in($allowedFields)],
            'status' => ['nullable', 'in:active,inactive'],
            'flag' => ['nullable', 'in:featured,new_launch'],
            'q' => ['nullable', 'string', 'max:200'],
            'sort' => ['nullable', 'in:category_order,oldest,latest,arranged,name_asc,price_asc,price_desc'],
            'header_style' => ['nullable', 'in:readable,import'],
            'boolean_format' => ['nullable', 'in:yes_no,binary'],
            'include_serial' => ['nullable', 'boolean'],
            'filename' => ['nullable', 'string', 'max:100'],
            'pdf_title' => ['nullable', 'string', 'max:140'],
        ], [
            'fields.required' => 'Please select at least one column field to export.',
            'fields.min' => 'Please select at least one column field to export.',
        ]);

        $selectedCategories = array_values($validated['categories'] ?? []);
        if ($validated['category_scope'] === 'selected' && $selectedCategories === []) {
            return back()
                ->withInput()
                ->with('error', 'Please select at least one category or switch to All Categories.');
        }

        $filters = [
            'q' => (string) ($validated['q'] ?? ''),
            'category_scope' => $validated['category_scope'],
            'categories' => $selectedCategories,
            'status' => (string) ($validated['status'] ?? ''),
            'flag' => (string) ($validated['flag'] ?? ''),
            'sort' => (string) ($validated['sort'] ?? 'category_order'),
        ];

        $fields = $this->exportService->normalizeFields($validated['fields']);
        $format = $validated['format'];
        $headerStyle = (string) ($validated['header_style'] ?? 'readable');
        $booleanFormat = (string) ($validated['boolean_format'] ?? 'yes_no');
        $includeSerial = $request->boolean('include_serial');

        $products = $this->exportService->buildQuery($filters)->get();

        $baseName = Str::slug((string) ($validated['filename'] ?? ''));
        if ($baseName === '') {
            $baseName = 'shivams-products-'.now()->format('Y-m-d');
        }
        $downloadName = $baseName.'.'.ProductExportService::SUPPORTED_FORMATS[$format]['extension'];

        if ($format === 'json') {
            $table = $this->exportService->buildTableData($products, $fields, $headerStyle, $booleanFormat, $includeSerial);
            $json = json_encode($table['json_rows'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '[]';

            return response($json, 200, [
                'Content-Type' => ProductExportService::SUPPORTED_FORMATS['json']['mime'],
                'Content-Disposition' => 'attachment; filename="'.$downloadName.'"',
            ]);
        }

        if ($format === 'pdf') {
            $scopeSummary = $this->buildExportScopeSummary($validated['category_scope'], $selectedCategories, $filters);
            $pdfBytes = $this->exportService->renderPdfBytes(
                $products,
                $fields,
                $headerStyle,
                $booleanFormat,
                $includeSerial,
                trim((string) ($validated['pdf_title'] ?? 'Products Catalog Export')),
                $scopeSummary
            );

            return response($pdfBytes, 200, [
                'Content-Type' => ProductExportService::SUPPORTED_FORMATS['pdf']['mime'],
                'Content-Disposition' => 'attachment; filename="'.$downloadName.'"',
            ]);
        }

        $tempPath = $this->exportService->writeSpreadsheetFile(
            $products,
            $fields,
            $format,
            $headerStyle,
            $booleanFormat,
            $includeSerial
        );

        return response()->download($tempPath, $downloadName, [
            'Content-Type' => ProductExportService::SUPPORTED_FORMATS[$format]['mime'],
        ])->deleteFileAfterSend(true);
    }

    /**
     * Build a human-readable category/filter scope summary for PDF exports.
     *
     * @param  list<string>  $selectedCategories
     * @param  array<string, mixed>  $filters
     */
    private function buildExportScopeSummary(string $categoryScope, array $selectedCategories, array $filters): string
    {
        $parts = [];
        if ($categoryScope === 'all') {
            $parts[] = 'All Categories';
        } else {
            $names = [];
            $ids = array_values(array_filter(array_map(
                static fn ($v): int => is_numeric($v) ? (int) $v : 0,
                $selectedCategories
            ), static fn (int $id): bool => $id > 0));

            if ($ids !== []) {
                $names = Category::query()->whereIn('id', $ids)->orderBy('sort_order')->orderBy('id')->pluck('name')->all();
            }
            if (in_array('uncategorized', $selectedCategories, true)) {
                $names[] = 'Uncategorized';
            }
            $parts[] = $names !== [] ? implode(', ', $names) : 'Selected Categories';
        }

        if (($filters['status'] ?? '') !== '') {
            $parts[] = 'Status: '.ucfirst((string) $filters['status']);
        }
        if (($filters['flag'] ?? '') !== '') {
            $parts[] = $filters['flag'] === 'featured' ? 'Featured Only' : 'New Launches Only';
        }
        if (($filters['q'] ?? '') !== '') {
            $parts[] = 'Search: "'.$filters['q'].'"';
        }

        return implode(' • ', $parts);
    }

    /**
     * Collect gallery paths from Media Picker inputs and newly uploaded gallery files.
     *
     * @return list<string>
     */
    private function buildGalleryArray(Request $request): array
    {
        $paths = [];
        foreach ($request->input('gallery_images', []) as $path) {
            $clean = ltrim(trim((string) $path), '/');
            if ($clean !== '' && ! in_array($clean, $paths, true)) {
                $paths[] = $clean;
            }
        }

        foreach ($request->file('gallery_files', []) as $file) {
            $uploaded = $this->mediaService->upload($file, 'products');
            if (! in_array($uploaded, $paths, true)) {
                $paths[] = $uploaded;
            }
        }

        return $paths;
    }
}
