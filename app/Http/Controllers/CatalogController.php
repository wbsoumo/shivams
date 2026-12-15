<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\PriceGroup;
use App\Models\Product;
use App\Services\VisitorTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(public VisitorTrackingService $visitorTracking) {}

    /**
     * Separate Category Grid Showcase opened by EXPLORE PRODUCTS button.
     */
    public function exploreCategories(): View
    {
        $categories = Category::query()
            ->active()
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->get();

        $exploreBanners = Banner::query()->forExploreProducts()->active()->get();

        return view('storefront.explore-categories', [
            'categories' => $categories,
            'exploreBanners' => $exploreBanners,
        ]);
    }

    /**
     * Separate Category Selection Page opened by ORDER NOW button (01 All Accessories, 02 Running Schemes, 03 Battery).
     */
    public function orderCategories(): View
    {
        $priceGroups = PriceGroup::query()
            ->active()
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->get();

        return view('storefront.order-categories', [
            'priceGroups' => $priceGroups,
        ]);
    }

    /**
     * Listing page for one of the 3 Price Groups / Collections.
     */
    public function collection(Request $request, string $slug): View
    {
        $priceGroup = PriceGroup::query()->active()->where('slug', $slug)->firstOrFail();
        $collectionBanners = Banner::query()->forPriceGroup($priceGroup->id)->active()->get();

        $baseQuery = Product::query()
            ->active()
            ->where(function ($sub) use ($priceGroup): void {
                $sub->where('price_group_id', $priceGroup->id)
                    ->orWhereHas('category', fn ($cq) => $cq->where('price_group_id', $priceGroup->id));
            })
            ->with(['category.priceGroup', 'priceGroup']);

        if ($request->filled('q')) {
            $term = mb_substr(trim((string) $request->input('q')), 0, 100);
            $baseQuery->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('model_number', 'like', "%{$term}%");
            });
        }

        $categories = Category::query()->active()->withCount(['products' => fn ($q) => $q->where('is_active', true)])->get();

        if ($priceGroup->slug === 'shivams-all-accessories') {
            $allProducts = (clone $baseQuery)->ordered()->get();
            $groupedByCategory = $allProducts->groupBy('category_id');

            $categoryGroups = collect();
            foreach ($categories as $cat) {
                $catProducts = $groupedByCategory->get($cat->id);
                if ($catProducts && $catProducts->isNotEmpty()) {
                    $categoryGroups->push([
                        'category' => $cat,
                        'products' => $catProducts->values(),
                    ]);
                }
            }

            $selectedCatSlug = trim((string) $request->query('category', 'all'));
            if ($selectedCatSlug === '') {
                $selectedCatSlug = 'all';
            }

            return view('storefront.products.index', [
                'products' => collect(),
                'categories' => $categories,
                'selectedCategory' => null,
                'selectedPriceGroup' => $priceGroup,
                'collectionBanners' => $collectionBanners,
                'isAllAccessories' => true,
                'categoryGroups' => $categoryGroups,
                'totalAccessoriesCount' => $allProducts->count(),
                'selectedCatSlug' => $selectedCatSlug,
                'sort' => 'latest',
            ]);
        }

        $sort = (string) $request->input('sort', 'latest');
        match ($sort) {
            'price_asc' => $baseQuery->orderBy('price'),
            'price_desc' => $baseQuery->orderByDesc('price'),
            'name_asc' => $baseQuery->orderBy('name'),
            default => $baseQuery->ordered(),
        };

        $products = $baseQuery->paginate(12)->onEachSide(1)->withQueryString();

        return view('storefront.products.index', [
            'products' => $products,
            'categories' => $categories,
            'selectedCategory' => null,
            'selectedPriceGroup' => $priceGroup,
            'collectionBanners' => $collectionBanners,
            'isAllAccessories' => false,
            'categoryGroups' => collect(),
            'totalAccessoriesCount' => 0,
            'selectedCatSlug' => 'all',
            'sort' => $sort,
        ]);
    }

    /**
     * Product listing page with search, category filter, and sorting.
     */
    public function index(Request $request): View
    {
        $query = Product::query()->active()->with(['category.priceGroup', 'priceGroup']);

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

        $searchTerm = null;
        if ($request->filled('q')) {
            $searchTerm = mb_substr(trim((string) $request->input('q')), 0, 100);
            $query->where(function ($sub) use ($searchTerm): void {
                $sub->where('name', 'like', "%{$searchTerm}%")
                    ->orWhere('sku', 'like', "%{$searchTerm}%")
                    ->orWhere('model_number', 'like', "%{$searchTerm}%")
                    ->orWhere('short_description', 'like', "%{$searchTerm}%");
            });
        }

        $sort = (string) $request->input('sort', 'latest');
        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name_asc' => $query->orderBy('name'),
            default => $query->ordered(),
        };

        $products = $query->paginate(12)->onEachSide(1)->withQueryString();
        if ($searchTerm !== null) {
            try {
                $this->visitorTracking->recordActivity(
                    $request,
                    'search',
                    'Searched: '.$searchTerm,
                    null,
                    $selectedCategory?->id ?? null,
                    ['q' => $searchTerm, 'results_count' => $products->total()]
                );
            } catch (\Throwable) {
            }
        }
        $categories = Category::query()->active()->withCount(['products' => fn ($q) => $q->where('is_active', true)])->get();

        return view('storefront.products.index', [
            'products' => $products,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'selectedPriceGroup' => null,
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
            ->with(['category.priceGroup', 'priceGroup']);

        if ($request->filled('q')) {
            $term = mb_substr(trim((string) $request->input('q')), 0, 100);
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('model_number', 'like', "%{$term}%");
            });
        }

        $sort = (string) $request->input('sort', 'latest');
        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name_asc' => $query->orderBy('name'),
            default => $query->ordered(),
        };

        $products = $query->paginate(12)->onEachSide(1)->withQueryString();
        $categories = Category::query()->active()->withCount(['products' => fn ($q) => $q->where('is_active', true)])->get();

        return view('storefront.products.index', [
            'products' => $products,
            'categories' => $categories,
            'selectedCategory' => $category,
            'selectedPriceGroup' => null,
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
            ->with(['category.priceGroup', 'priceGroup'])
            ->firstOrFail();

        $relatedProducts = Product::query()
            ->active()
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->with(['category.priceGroup', 'priceGroup'])
            ->ordered()
            ->limit(4)
            ->get();

        if ($relatedProducts->count() < 4) {
            $excludeIds = $relatedProducts->pluck('id')->push($product->id)->all();
            $fallback = Product::query()
                ->active()
                ->whereNotIn('id', $excludeIds)
                ->with(['category.priceGroup', 'priceGroup'])
                ->ordered()
                ->limit(4 - $relatedProducts->count())
                ->get();
            $relatedProducts = $relatedProducts->concat($fallback);
        }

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
        $term = mb_substr(trim((string) $request->input('q', '')), 0, 100);
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $products = Product::query()
            ->active()
            ->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('model_number', 'like', "%{$term}%");
            })
            ->ordered()
            ->limit(6)
            ->get(['id', 'name', 'slug', 'sku', 'model_number', 'image']);

        return response()->json($products->map(fn (Product $p): array => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'model_number' => $p->display_model_number,
            'url' => route('products.show', $p->slug),
            'image' => $p->image_url,
        ]));
    }
}
