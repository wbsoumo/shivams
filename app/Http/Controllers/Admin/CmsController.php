<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\PriceGroup;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\WholesaleInquiry;
use App\Services\MediaUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CmsController extends Controller
{
    public function __construct(public MediaUploadService $mediaService) {}

    /**
     * Manage Hero & Collection Banners.
     */
    public function banners(): View
    {
        $banners = Banner::query()
            ->with('priceGroup')
            ->orderByRaw('price_group_id IS NOT NULL')
            ->orderBy('price_group_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.cms.banners', [
            'banners' => $banners,
            'settings' => SiteSetting::getAllCached(),
        ]);
    }

    /**
     * Save responsive banner heights (mobile, tablet, desktop) for Hero & Collection banners.
     */
    public function updateBannerSizes(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hero_banner_height_mobile' => ['required', 'integer', 'min:100', 'max:900'],
            'hero_banner_height_tablet' => ['required', 'integer', 'min:120', 'max:900'],
            'hero_banner_height_desktop' => ['required', 'integer', 'min:150', 'max:900'],
            'collection_banner_height_mobile' => ['required', 'integer', 'min:100', 'max:900'],
            'collection_banner_height_tablet' => ['required', 'integer', 'min:120', 'max:900'],
            'collection_banner_height_desktop' => ['required', 'integer', 'min:150', 'max:900'],
        ]);

        foreach ($validated as $key => $val) {
            SiteSetting::setValue($key, (string) $val, 'banners');
        }

        return back()->with('success', 'Hero & Catalogue banner heights updated for Mobile, Tablet, and Desktop.');
    }

    public function createBanner(): View
    {
        return view('admin.cms.banner-form', [
            'banner' => new Banner([
                'is_active' => true,
                'sort_order' => (int) Banner::query()->max('sort_order') + 1,
                'highlights' => [
                    ['icon' => 'fa-shield-alt', 'label' => 'Trusted Brand'],
                    ['icon' => 'fa-award', 'label' => 'Wide Range'],
                    ['icon' => 'fa-handshake', 'label' => 'Best Support'],
                    ['icon' => 'fa-truck', 'label' => 'Pan India Supply'],
                ],
            ]),
            'priceGroups' => PriceGroup::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function storeBanner(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_placement' => ['nullable', 'string', 'max:60'],
            'placement' => ['nullable', 'in:homepage,explore_products,collection'],
            'price_group_id' => ['nullable', 'integer', 'exists:price_groups,id'],
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'cta_text' => ['nullable', 'string', 'max:80'],
            'cta_link' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:10240'],
            'selected_image' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'highlights_icons' => ['nullable', 'array'],
            'highlights_labels' => ['nullable', 'array'],
        ]);

        [$priceGroupId, $placement] = $this->resolveBannerTarget($request, $validated);

        $imagePath = $request->hasFile('image')
            ? $this->mediaService->upload($request->file('image'), 'banners')
            : (! empty($validated['selected_image']) ? ltrim($validated['selected_image'], '/') : null);

        Banner::query()->create([
            'price_group_id' => $priceGroupId,
            'placement' => $placement,
            'eyebrow' => $validated['eyebrow'] ?? null,
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'cta_text' => $validated['cta_text'] ?? null,
            'cta_link' => $validated['cta_link'] ?? '/products',
            'image' => $imagePath,
            'highlights' => $this->parseHighlights($request),
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.cms.banners')->with('success', 'Banner added.');
    }

    public function editBanner(Banner $banner): View
    {
        return view('admin.cms.banner-form', [
            'banner' => $banner,
            'priceGroups' => PriceGroup::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function updateBanner(Request $request, Banner $banner): RedirectResponse
    {
        $validated = $request->validate([
            'target_placement' => ['nullable', 'string', 'max:60'],
            'placement' => ['nullable', 'in:homepage,explore_products,collection'],
            'price_group_id' => ['nullable', 'integer', 'exists:price_groups,id'],
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'cta_text' => ['nullable', 'string', 'max:80'],
            'cta_link' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:10240'],
            'selected_image' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        [$priceGroupId, $placement] = $this->resolveBannerTarget($request, $validated);

        $imagePath = $banner->image;
        if ($request->hasFile('image')) {
            $imagePath = $this->mediaService->upload($request->file('image'), 'banners');
        } elseif (! empty($validated['selected_image'])) {
            $imagePath = ltrim($validated['selected_image'], '/');
        }

        $banner->update([
            'price_group_id' => $priceGroupId,
            'placement' => $placement,
            'eyebrow' => $validated['eyebrow'] ?? null,
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'cta_text' => $validated['cta_text'] ?? null,
            'cta_link' => $validated['cta_link'] ?? '/products',
            'image' => $imagePath,
            'highlights' => $this->parseHighlights($request),
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.cms.banners')->with('success', 'Banner updated.');
    }

    /**
     * Resolve banner placement and optional PriceGroup foreign key cleanly.
     *
     * @param  array<string, mixed>  $validated
     * @return array{0: int|null, 1: string}
     */
    private function resolveBannerTarget(Request $request, array $validated): array
    {
        $target = (string) ($validated['target_placement'] ?? '');
        if ($target === 'explore_products') {
            return [null, 'explore_products'];
        }
        if (str_starts_with($target, 'collection:')) {
            $pgId = (int) substr($target, strlen('collection:'));
            if ($pgId > 0 && PriceGroup::query()->where('id', $pgId)->exists()) {
                return [$pgId, 'collection'];
            }
        }
        if (! empty($validated['price_group_id'])) {
            return [(int) $validated['price_group_id'], 'collection'];
        }
        if (($validated['placement'] ?? '') === 'explore_products') {
            return [null, 'explore_products'];
        }

        return [null, 'homepage'];
    }

    public function destroyBanner(Banner $banner): RedirectResponse
    {
        $this->mediaService->deleteIfCustom($banner->image);
        $banner->delete();

        return redirect()->route('admin.cms.banners')->with('success', 'Hero banner deleted.');
    }

    /**
     * Manage Homepage Sections (visibility, ordering, and section content).
     */
    public function sections(): View
    {
        $sections = HomepageSection::query()->ordered()->get();

        return view('admin.cms.sections', [
            'sections' => $sections,
        ]);
    }

    /**
     * Save visibility and ordering for all homepage sections.
     */
    public function updateSectionsOrder(Request $request): RedirectResponse
    {
        $sections = HomepageSection::query()->get();
        $orders = $request->input('orders', []);
        $actives = $request->input('actives', []);

        foreach ($sections as $section) {
            $section->update([
                'sort_order' => isset($orders[$section->id]) ? (int) $orders[$section->id] : $section->sort_order,
                'is_active' => array_key_exists((string) $section->id, $actives),
            ]);
        }

        return back()->with('success', 'Homepage section visibility & order updated.');
    }

    /**
     * Edit content of a specific homepage section (Retailer Banner, New Launches, Benefits, etc.).
     */
    public function updateSectionContent(Request $request, HomepageSection $section): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:5120'],
            'selected_image' => ['nullable', 'string', 'max:255'],
        ]);

        $content = $section->content ?? [];
        $extra = $request->input('content', []);
        if (is_array($extra)) {
            $content = array_merge($content, $extra);
        }

        if ($request->hasFile('image')) {
            $content['image'] = $this->mediaService->upload($request->file('image'), 'banners');
        } elseif (! empty($validated['selected_image'])) {
            $content['image'] = ltrim($validated['selected_image'], '/');
        }

        if ($section->section_key === 'benefits' && $request->has('benefit_titles')) {
            $icons = $request->input('benefit_icons', []);
            $titles = $request->input('benefit_titles', []);
            $items = [];
            foreach ($titles as $idx => $label) {
                if (trim((string) $label) !== '') {
                    $items[] = [
                        'icon' => trim((string) ($icons[$idx] ?? 'fa-check-circle')),
                        'title' => trim((string) $label),
                    ];
                }
            }
            $content['items'] = $items;
        }

        $section->update([
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'content' => $content,
        ]);

        return back()->with('success', $section->title.' content updated.');
    }

    /**
     * Site Settings (Contact info, WhatsApp, Instagram, Price Visibility, Logo & SEO Metadata).
     */
    public function settings(): View
    {
        $categoryCount = Category::query()->active()->count();
        $productCount = Product::query()->active()->count();

        return view('admin.cms.settings', [
            'settings' => SiteSetting::getAllCached(),
            'sitemapStats' => [
                'categories' => $categoryCount,
                'products' => $productCount,
                'total_urls' => 5 + $categoryCount + $productCount,
            ],
            'defaultRobotsTxt' => $this->buildDefaultRobotsTxt(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:80'],
            'contact_email' => ['nullable', 'email', 'max:160'],
            'contact_address' => ['nullable', 'string', 'max:500'],
            'business_hours' => ['nullable', 'string', 'max:160'],
            'gst_info' => ['nullable', 'string', 'max:255'],
            'footer_about' => ['nullable', 'string', 'max:1000'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'whatsapp_prefill' => ['nullable', 'string', 'max:500'],
            'whatsapp_channel_url' => ['nullable', 'url', 'max:500'],
            'instagram_url' => ['nullable', 'url', 'max:500'],
            'price_visibility_mode' => ['required', 'in:category_toggle,approved_only,logged_in_only,hidden_all,public'],
            'stock_visibility_mode' => ['nullable', 'in:approved_only,logged_in_only,public'],
            'system_price_tier_mode' => ['nullable', 'in:per_customer,wp,rp,both'],
            'default_price_tier' => ['nullable', 'in:wp,rp,both'],
            'currency_symbol' => ['required', 'string', 'max:10'],
            'default_gst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'site_logo' => ['nullable', 'image', 'max:5120'],
            'selected_logo' => ['nullable', 'string', 'max:255'],
            'category_scroll_speed' => ['nullable', 'integer', 'min:0', 'max:120'],

            // SEO & Multi-App Meta Data
            'seo_meta_title' => ['nullable', 'string', 'max:180'],
            'seo_title_suffix' => ['nullable', 'string', 'max:80'],
            'seo_meta_description' => ['nullable', 'string', 'max:500'],
            'seo_meta_keywords' => ['nullable', 'string', 'max:500'],
            'seo_author' => ['nullable', 'string', 'max:120'],
            'seo_robots_index' => ['nullable', 'in:index,noindex'],
            'seo_theme_color' => ['nullable', 'string', 'max:20'],
            'og_title' => ['nullable', 'string', 'max:180'],
            'og_description' => ['nullable', 'string', 'max:500'],
            'og_type' => ['nullable', 'in:website,business.business,product'],
            'og_locale' => ['nullable', 'string', 'max:20'],
            'twitter_card_type' => ['nullable', 'in:summary_large_image,summary'],
            'twitter_site' => ['nullable', 'string', 'max:60'],
            'twitter_creator' => ['nullable', 'string', 'max:60'],
            'twitter_title' => ['nullable', 'string', 'max:180'],
            'twitter_description' => ['nullable', 'string', 'max:500'],
            'seo_google_verification' => ['nullable', 'string', 'max:180'],
            'seo_bing_verification' => ['nullable', 'string', 'max:180'],
            'seo_facebook_verification' => ['nullable', 'string', 'max:180'],
            'seo_ga4_id' => ['nullable', 'string', 'max:60'],
            'seo_meta_pixel_id' => ['nullable', 'string', 'max:60'],
            'seo_robots_txt' => ['nullable', 'string', 'max:3000'],

            'site_favicon' => ['nullable', 'file', 'mimes:ico,png,svg,webp,gif,jpg,jpeg', 'max:2048'],
            'selected_favicon' => ['nullable', 'string', 'max:255'],
            'site_apple_icon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'selected_apple_icon' => ['nullable', 'string', 'max:255'],
            'og_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg', 'max:5120'],
            'selected_og_image' => ['nullable', 'string', 'max:255'],
            'twitter_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg', 'max:5120'],
            'selected_twitter_image' => ['nullable', 'string', 'max:255'],
        ]);

        $this->saveImageSetting($request, 'site_logo', 'site_logo', 'selected_logo', 'remove_logo', 'branding');
        $this->saveImageSetting($request, 'site_favicon', 'site_favicon', 'selected_favicon', 'remove_favicon', 'seo');
        $this->saveImageSetting($request, 'site_apple_icon', 'site_apple_icon', 'selected_apple_icon', 'remove_apple_icon', 'seo');
        $this->saveImageSetting($request, 'og_image', 'og_image', 'selected_og_image', 'remove_og_image', 'seo');
        $this->saveImageSetting($request, 'twitter_image', 'twitter_image', 'selected_twitter_image', 'remove_twitter_image', 'seo');

        $textKeys = [
            'site_name' => 'branding',
            'site_tagline' => 'branding',
            'footer_about' => 'branding',
            'contact_phone' => 'contact',
            'contact_email' => 'contact',
            'contact_address' => 'contact',
            'business_hours' => 'contact',
            'gst_info' => 'contact',
            'whatsapp_number' => 'social',
            'whatsapp_prefill' => 'social',
            'whatsapp_channel_url' => 'social',
            'instagram_url' => 'social',
            'price_visibility_mode' => 'pricing',
            'currency_symbol' => 'pricing',
            'default_gst_percent' => 'pricing',
            'seo_meta_title' => 'seo',
            'seo_title_suffix' => 'seo',
            'seo_meta_description' => 'seo',
            'seo_meta_keywords' => 'seo',
            'seo_author' => 'seo',
            'seo_robots_index' => 'seo',
            'seo_theme_color' => 'seo',
            'og_title' => 'seo',
            'og_description' => 'seo',
            'og_type' => 'seo',
            'og_locale' => 'seo',
            'twitter_card_type' => 'seo',
            'twitter_site' => 'seo',
            'twitter_creator' => 'seo',
            'twitter_title' => 'seo',
            'twitter_description' => 'seo',
            'seo_google_verification' => 'seo',
            'seo_bing_verification' => 'seo',
            'seo_facebook_verification' => 'seo',
            'seo_ga4_id' => 'seo',
            'seo_meta_pixel_id' => 'seo',
            'seo_robots_txt' => 'seo',
        ];

        foreach ($textKeys as $key => $group) {
            if ($key === 'seo_robots_index' && empty($validated[$key])) {
                SiteSetting::setValue($key, 'index', $group);

                continue;
            }
            SiteSetting::setValue($key, trim((string) ($validated[$key] ?? '')), $group);
        }

        SiteSetting::setValue('show_floating_social', $request->boolean('show_floating_social') ? '1' : '0', 'social');
        SiteSetting::setValue('allow_orders_without_price_access', $request->boolean('allow_orders_without_price_access') ? '1' : '0', 'pricing');
        SiteSetting::setValue('gst_enabled', $request->boolean('gst_enabled') ? '1' : '0', 'pricing');
        if ($request->boolean('seo_toggles_submitted')) {
            SiteSetting::setValue('seo_canonical_enabled', $request->boolean('seo_canonical_enabled') ? '1' : '0', 'seo');
            SiteSetting::setValue('seo_schema_enabled', $request->boolean('seo_schema_enabled') ? '1' : '0', 'seo');
            SiteSetting::setValue('seo_auto_product_meta', $request->boolean('seo_auto_product_meta') ? '1' : '0', 'seo');
        }
        if ($request->boolean('moq_toggle_submitted') || $request->has('moq_required')) {
            SiteSetting::setValue('moq_required', $request->boolean('moq_required') ? '1' : '0', 'pricing');
        }
        if (! empty($validated['system_price_tier_mode'])) {
            SiteSetting::setValue('system_price_tier_mode', $validated['system_price_tier_mode'], 'pricing');
        }
        if (! empty($validated['stock_visibility_mode'])) {
            SiteSetting::setValue('stock_visibility_mode', $validated['stock_visibility_mode'], 'pricing');
        }
        if (! empty($validated['default_price_tier'])) {
            SiteSetting::setValue('default_price_tier', $validated['default_price_tier'], 'pricing');
        }
        if ($request->has('category_scroll_speed')) {
            SiteSetting::setValue('category_scroll_speed', (string) ($validated['category_scroll_speed'] ?? '22'), 'branding');
        }

        $redirectParams = $request->input('active_tab') === 'seo' ? ['tab' => 'seo'] : [];

        return redirect()->route('admin.cms.settings', $redirectParams)
            ->with('success', 'Website & Meta Data settings updated successfully.');
    }

    private function saveImageSetting(
        Request $request,
        string $settingKey,
        string $fileInput,
        string $selectedInput,
        string $removeCheckbox,
        string $group
    ): void {
        if ($request->hasFile($fileInput)) {
            $path = $this->mediaService->upload($request->file($fileInput), 'settings');
            SiteSetting::setValue($settingKey, $path, $group);
        } elseif ($request->boolean($removeCheckbox)) {
            SiteSetting::setValue($settingKey, '', $group);
        } elseif ($request->filled($selectedInput)) {
            SiteSetting::setValue($settingKey, ltrim((string) $request->input($selectedInput), '/'), $group);
        }
    }

    private function buildDefaultRobotsTxt(): string
    {
        return implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /account',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /api/',
            'Sitemap: '.url('/sitemap.xml'),
        ]);
    }

    /**
     * Wholesale & Retailer Inquiries inbox.
     */
    public function inquiries(): View
    {
        $inquiries = WholesaleInquiry::query()->with('user')->latest()->paginate(20);

        return view('admin.cms.inquiries', ['inquiries' => $inquiries]);
    }

    public function updateInquiryStatus(Request $request, WholesaleInquiry $inquiry): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,contacted,converted,closed'],
        ]);

        $inquiry->update(['status' => $validated['status']]);

        return back()->with('success', 'Inquiry status updated.');
    }

    /**
     * @return list<array{icon: string, label: string}>
     */
    private function parseHighlights(Request $request): array
    {
        $icons = $request->input('highlights_icons', []);
        $labels = $request->input('highlights_labels', []);
        $result = [];

        foreach ($labels as $i => $label) {
            if (trim((string) $label) !== '') {
                $result[] = [
                    'icon' => trim((string) ($icons[$i] ?? 'fa-check')),
                    'label' => trim((string) $label),
                ];
            }
        }

        return $result;
    }
}
