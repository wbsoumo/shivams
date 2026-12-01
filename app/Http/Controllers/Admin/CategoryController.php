<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PriceGroup;
use App\Services\MediaUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:160', Rule::unique('categories', 'slug')->ignore($category->id)],
            'price_group_id' => ['nullable', 'exists:price_groups,id'],
            'description' => ['nullable', 'string'],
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
}
