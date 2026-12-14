<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PriceGroup;
use App\Models\Product;
use App\Services\MediaUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(public MediaUploadService $mediaService) {}

    public function index(): View
    {
        $categories = Category::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.categories.index', [
            'categories' => $categories,
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category(['is_active' => true, 'sort_order' => (int) Category::query()->max('sort_order') + 1]),
            'priceGroups' => PriceGroup::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:160', 'unique:categories,slug'],
            'price_group_id' => ['nullable', 'exists:price_groups,id'],
            'description' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'icon_class' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
            'selected_image' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $slug = ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']);
        if (Category::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.strtolower(Str::random(4));
        }

        $imagePath = $request->hasFile('image')
            ? $this->mediaService->upload($request->file('image'), 'categories')
            : (! empty($validated['selected_image']) ? ltrim($validated['selected_image'], '/') : null);

        Category::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'price_group_id' => $validated['price_group_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'meta_title' => ! empty($validated['meta_title']) ? trim((string) $validated['meta_title']) : null,
            'meta_description' => ! empty($validated['meta_description']) ? trim((string) $validated['meta_description']) : null,
            'icon_class' => $validated['icon_class'] ?? null,
            'sort_order' => $validated['sort_order'],
            'image' => $imagePath,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category created successfully.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'priceGroups' => PriceGroup::query()->orderBy('sort_order')->get(),
            'otherCategories' => Category::query()
                ->where('id', '!=', $category->id)
                ->withCount('products')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:160', Rule::unique('categories', 'slug')->ignore($category->id)],
            'price_group_id' => ['nullable', 'exists:price_groups,id'],
            'description' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'icon_class' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
            'selected_image' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $imagePath = $category->image;
        if ($request->hasFile('image')) {
            $imagePath = $this->mediaService->upload($request->file('image'), 'categories');
        } elseif (! empty($validated['selected_image'])) {
            $imagePath = ltrim($validated['selected_image'], '/');
        }

        $category->update([
            'name' => $validated['name'],
            'slug' => ! empty($validated['slug']) ? Str::slug($validated['slug']) : $category->slug,
            'price_group_id' => $validated['price_group_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'meta_title' => ! empty($validated['meta_title']) ? trim((string) $validated['meta_title']) : null,
            'meta_description' => ! empty($validated['meta_description']) ? trim((string) $validated['meta_description']) : null,
            'icon_class' => $validated['icon_class'] ?? null,
            'sort_order' => $validated['sort_order'],
            'image' => $imagePath,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category updated successfully.');
    }

    public function toggleStatus(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', 'Category status updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->mediaService->deleteIfCustom($category->image);
        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category deleted.');
    }

    /**
     * Reassign all products from this category into a target category (or null) and delete this category.
     */
    public function merge(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'target_category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where(fn ($q) => $q->where('id', '!=', $category->id))],
        ]);

        $targetId = ! empty($validated['target_category_id']) ? (int) $validated['target_category_id'] : null;
        $targetCategory = $targetId !== null ? Category::query()->find($targetId) : null;
        $sourceName = $category->name;

        $movedCount = DB::transaction(function () use ($category, $targetId): int {
            $updated = Product::query()
                ->where('category_id', $category->id)
                ->update(['category_id' => $targetId]);

            $this->mediaService->deleteIfCustom($category->image);
            $category->delete();

            return $updated;
        });

        $destinationLabel = $targetCategory ? '"'.$targetCategory->name.'"' : 'Uncategorized (No Category)';

        return redirect()->route('admin.categories.index')
            ->with('success', "Moved {$movedCount} product(s) from \"{$sourceName}\" into {$destinationLabel} and removed \"{$sourceName}\".");
    }
}
