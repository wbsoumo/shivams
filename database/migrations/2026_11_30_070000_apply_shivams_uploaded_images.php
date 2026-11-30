<?php

use App\Models\Banner;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Models\Reel;
use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Apply Shivam's official brand logo and product/banner dummy images.
     */
    public function up(): void
    {
        if (SiteSetting::query()->exists()) {
            SiteSetting::setValue('site_logo', 'uploads/settings/shivams-logo.jpg', 'branding');
        }

        // Update Hero Banners with uploaded visuals
        $banner1 = Banner::query()->orderBy('sort_order')->first();
        if ($banner1) {
            $banner1->update([
                'eyebrow' => 'SH-NB30 WIRELESS NECKBAND',
                'title' => 'Dolby Sound Experience — 250H Standby',
                'subtitle' => 'Stable Wireless Connection • Lightweight • Magnetic Buds',
                'image' => 'uploads/banners/hero-nb30.jpg',
            ]);
        }

        $banner2 = Banner::query()->orderBy('sort_order')->skip(1)->first();
        if ($banner2) {
            $banner2->update([
                'eyebrow' => 'SH-EB30 TUNE TWS • SINCE 2002',
                'title' => '24 Hours Playback & Crystal Clear Calls',
                'subtitle' => '220 Hour Standby • High-Margin Retailer & Wholesaler Supply',
                'image' => 'uploads/banners/hero-eb30.jpg',
            ]);
        }

        // Update matching products
        Product::query()->where('sku', 'SHV-NB-101')->update([
            'name' => "Shivam's SH-NB30 Dolby Wireless Neckband",
            'short_description' => '250 Hour standby, Dolby sound experience, magnetic earbuds, lightweight comfort.',
            'image' => 'uploads/products/prod-sh-nb30.jpg',
        ]);

        Product::query()->where('sku', 'SHV-NB-102')->update([
            'name' => "Shivam's SH-NB25 Touch Fingerprint Neckband",
            'short_description' => '250 Hour standby, Voice Changer, Vibration alert, Fingerprint touch control.',
            'image' => 'uploads/products/prod-sh-nb25.jpg',
        ]);

        Product::query()->where('sku', 'SHV-TWS-001')->update([
            'name' => "Shivam's SH-EB30 Tune TWS Earbuds",
            'short_description' => '220 Hour standby, 24 Hours playback, clear voice calls & ergonomic fit.',
            'image' => 'uploads/products/prod-sh-eb30.jpg',
        ]);

        // Update matching categories & reels thumbnails
        Category::query()->where('slug', 'neckbands')->update([
            'image' => 'uploads/products/prod-sh-nb30.jpg',
        ]);

        Category::query()->where('slug', 'earbuds-tws')->update([
            'image' => 'uploads/products/prod-sh-eb30.jpg',
        ]);

        $newLaunches = HomepageSection::query()->where('section_key', 'new_launches')->first();
        if ($newLaunches) {
            $content = $newLaunches->content ?? [];
            $content['image'] = 'uploads/banners/hero-eb30.jpg';
            $newLaunches->update(['content' => $content]);
        }

        $reels = Reel::query()->orderBy('sort_order')->get();
        $reelImages = [
            'uploads/products/prod-sh-nb30.jpg',
            'uploads/products/prod-sh-nb25.jpg',
            'uploads/banners/hero-eb30.jpg',
            'uploads/banners/hero-nb30.jpg',
        ];
        foreach ($reels as $i => $reel) {
            if (isset($reelImages[$i])) {
                $reel->update(['thumbnail' => $reelImages[$i]]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive media update
    }
};
