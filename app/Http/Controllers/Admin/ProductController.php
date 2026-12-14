<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PriceGroup;
use App\Models\Product;
use App\Models\ProductUpdateLog;
use App\Services\MediaUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(public MediaUploadService $mediaService) {}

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
            'is_active' => ['nullable', 'boolean'],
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
            'is_active' => $request->boolean('is_active'),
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
            'is_active' => ['nullable', 'boolean'],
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
            'is_active' => $request->boolean('is_active'),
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
