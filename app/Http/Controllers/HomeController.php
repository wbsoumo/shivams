<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\PriceGroup;
use App\Models\Product;
use App\Models\Reel;
use App\Models\User;
use App\Models\WholesaleInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Render the responsive homepage following the updated layout & section-by-section product blocks.
     */
    public function index(Request $request): View|Response
    {
        $categories = Category::query()->active()->get();
        $selectedCategorySlug = trim((string) $request->query('category', ''));
        if ($selectedCategorySlug === 'all') {
            $selectedCategorySlug = '';
        }

        $selectedCategory = $selectedCategorySlug !== ''
            ? $categories->firstWhere('slug', $selectedCategorySlug)
            : null;

        $productsQuery = Product::query()
            ->active()
            ->with(['category.priceGroup', 'priceGroup'])
            ->orderedByCategory();

        if ($selectedCategory !== null) {
            $productsQuery->where('category_id', $selectedCategory->id);
        } elseif ($selectedCategorySlug !== '') {
            $productsQuery->whereRaw('1 = 0');
        }

        $products = $productsQuery
            ->paginate(12)
            ->onEachSide(1)
            ->withQueryString();

        if ($request->header('X-Home-Products-Partial') === '1') {
            return response()->view('storefront.partials.home-products', [
                'categories' => $categories,
                'products' => $products,
                'selectedCategorySlug' => $selectedCategorySlug,
                'selectedCategory' => $selectedCategory,
            ]);
        }

        $sections = HomepageSection::query()
            ->ordered()
            ->where('is_active', true)
            ->get()
            ->keyBy('section_key');

        $banners = Banner::query()->forHomepage()->active()->get();
        $priceGroups = PriceGroup::query()->active()->get();
        $reels = Reel::query()->active()->with('product')->get();
        $hasActiveProducts = $selectedCategorySlug === ''
            ? $products->isNotEmpty()
            : Product::query()->active()->exists();

        return view('storefront.home', [
            'sections' => $sections,
            'banners' => $banners,
            'categories' => $categories,
            'priceGroups' => $priceGroups,
            'products' => $products,
            'reels' => $reels,
            'selectedCategorySlug' => $selectedCategorySlug,
            'selectedCategory' => $selectedCategory,
            'hasActiveProducts' => $hasActiveProducts,
        ]);
    }

    /**
     * Render the public About Us page with live brand, collection, category, and contact context.
     */
    public function about(): View
    {
        $categories = Category::query()
            ->active()
            ->withCount(['products' => fn ($q) => $q->active()])
            ->get();

        $priceGroups = PriceGroup::query()->active()->get();
        $activeProductCount = Product::query()->active()->count();

        $retailerSection = HomepageSection::query()
            ->where('section_key', 'retailer_banner')
            ->first();
        $benefitsSection = HomepageSection::query()
            ->where('section_key', 'benefits')
            ->first();

        return view('storefront.about', [
            'categories' => $categories,
            'priceGroups' => $priceGroups,
            'activeProductCount' => $activeProductCount,
            'retailerSection' => $retailerSection,
            'benefitsSection' => $benefitsSection,
        ]);
    }

    /**
     * Handle retailer/wholesaler inquiry form submission.
     */
    public function submitInquiry(Request $request): RedirectResponse
    {
        $authUser = Auth::user();
        if ($authUser instanceof User && $authUser->isInquiryBlocked()) {
            return back()->with('error', $authUser->blockMessage('submitting wholesale inquiries'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'shop_name' => ['nullable', 'string', 'max:160'],
            'mobile' => ['required', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:160'],
            'business_type' => ['required', 'in:retailer,wholesaler,distributor'],
            'city' => ['nullable', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        WholesaleInquiry::query()->create([
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'shop_name' => $validated['shop_name'] ?? null,
            'mobile' => $validated['mobile'],
            'email' => $validated['email'] ?? null,
            'business_type' => $validated['business_type'],
            'city' => $validated['city'] ?? null,
            'message' => $validated['message'] ?? null,
            'status' => 'new',
        ]);

        return back()->with('success', 'Thank you! Your retailer/wholesaler inquiry has been received. Our team will contact you shortly.');
    }
}
