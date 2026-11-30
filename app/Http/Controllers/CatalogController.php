<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    /**
     * Product listing page with search, category filter, and sorting.
     */
    public function index(Request $request): View
    {
        $query = Product::query()->active()->with('category');

        $selectedCategory = null;
        if ($request->filled('category')) {
            $selectedCategory = Category::query()
                ->active()
                ->where('slug', $request->string('category'))
                ->first();

            if ($selectedCategory) {
                $query->where('category_id', $selectedCategory->id);
            }
        }

        if ($request->boolean('new_launches')) {
            $query->where('is_new_launch', true);
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('short_description', 'like', "%{$term}%");
            });
        }

        $sort = (string) $request->input('sort', 'latest');
        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name_asc' => $query->orderBy('name'),
            default => $query->orderByDesc('is_featured')->orderByDesc('id'),
        };

        $products = $query->paginate(16)->withQueryString();
        $categories = Category::query()->active()->withCount(['products' => fn ($q) => $q->where('is_active', true)])->get();

        return view('storefront.products.index', [
            'products' => $products,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'sort' => $sort,
        ]);
    }

    /**
     * Category-specific listing page.
     */
    public function category(Request $request, string $slug): View
    {
        $category = Category::query()->active()->where('slug', $slug)->firstOrFail();

        $query = Product::query()
            ->active()
            ->where('category_id', $category->id)
            ->with('category');

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%");
            });
        }

        $sort = (string) $request->input('sort', 'latest');
        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name_asc' => $query->orderBy('name'),
            default => $query->orderByDesc('is_featured')->orderByDesc('id'),
        };

        $products = $query->paginate(16)->withQueryString();
        $categories = Category::query()->active()->withCount(['products' => fn ($q) => $q->where('is_active', true)])->get();

        return view('storefront.products.index', [
            'products' => $products,
            'categories' => $categories,
            'selectedCategory' => $category,
            'sort' => $sort,
        ]);
    }

    /**
     * Product detail page.
     */
    public function show(string $slug): View
    {
        $product = Product::query()
            ->active()
            ->where('slug', $slug)
            ->with('category')
            ->firstOrFail();

        $relatedProducts = Product::query()
            ->active()
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->limit(4)
            ->get();

        return view('storefront.products.show', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
        ]);
    }

    /**
     * Live search JSON endpoint for header quick search.
     */
    public function searchSuggestions(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $products = Product::query()
            ->active()
            ->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%");
            })
            ->limit(6)
            ->get(['id', 'name', 'slug', 'sku', 'image']);

        return response()->json($products->map(fn (Product $p): array => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'url' => route('products.show', $p->slug),
            'image' => $p->image_url,
        ]));
    }
}
