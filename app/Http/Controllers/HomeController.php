<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\PriceGroup;
use App\Models\Product;
use App\Models\Reel;
use App\Models\WholesaleInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Render the responsive homepage following the updated layout & section-by-section product blocks.
     */
    public function index(): View
    {
        $sections = HomepageSection::query()
            ->ordered()
            ->where('is_active', true)
            ->get()
            ->keyBy('section_key');

        $banners = Banner::query()->active()->get();
        $categories = Category::query()->active()->get();
        $priceGroups = PriceGroup::query()->active()->get();

        $allActiveProducts = Product::query()
            ->active()
            ->with(['category.priceGroup', 'priceGroup'])
            ->orderByDesc('is_featured')
            ->orderByDesc('is_new_launch')
            ->orderBy('id')
            ->get();

        $chargers = $allActiveProducts->filter(fn (Product $p): bool => $p->category?->slug === 'chargers')->values();
        $earphonesNeckbands = $allActiveProducts->filter(
            fn (Product $p): bool => in_array($p->category?->slug, ['earbuds-tws', 'neckbands', 'earphones'], true)
        )->values();
        $cables = $allActiveProducts->filter(fn (Product $p): bool => $p->category?->slug === 'cables')->values();
        $batteries = $allActiveProducts->filter(fn (Product $p): bool => $p->category?->slug === 'batteries')->values();
        $otherAccessories = $allActiveProducts->filter(
            fn (Product $p): bool => ! in_array($p->category?->slug, ['chargers', 'earbuds-tws', 'neckbands', 'earphones', 'cables', 'batteries'], true)
        )->values();

        $productSections = [
            [
                'key' => 'chargers',
                'title' => 'CHARGERS',
                'subtitle' => 'Fast GaN, PD & QC 3.0 Wall Adapters',
                'link' => route('categories.show', 'chargers'),
                'products' => $chargers,
            ],
            [
                'key' => 'earphones-neckbands',
                'title' => 'EARPHONES & NECKBANDS',
                'subtitle' => 'TWS Earbuds, Dolby Neckbands & Wired Audio',
                'link' => route('categories.show', 'neckbands'),
                'products' => $earphonesNeckbands,
            ],
            [
                'key' => 'cables',
                'title' => 'CABLES',
                'subtitle' => '65W Braided Type-C, Micro USB & 3-in-1 Fast Cables',
                'link' => route('categories.show', 'cables'),
                'products' => $cables,
            ],
            [
                'key' => 'batteries',
                'title' => 'BATTERIES',
                'subtitle' => 'High-Capacity Replacement Batteries with Dual IC',
                'link' => route('categories.show', 'batteries'),
                'products' => $batteries,
            ],
            [
                'key' => 'other-accessories',
                'title' => 'OTHER ACCESSORIES',
                'subtitle' => 'Powerbanks, Memory Cards, Mobile Stands & Car Mounts',
                'link' => route('products.index'),
                'products' => $otherAccessories,
            ],
        ];

        $reels = Reel::query()->active()->with('product')->get();

        return view('storefront.home', [
            'sections' => $sections,
            'banners' => $banners,
            'categories' => $categories,
            'priceGroups' => $priceGroups,
            'productSections' => $productSections,
            'reels' => $reels,
        ]);
    }

    /**
     * Handle retailer/wholesaler inquiry form submission.
     */
    public function submitInquiry(Request $request): RedirectResponse
    {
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
