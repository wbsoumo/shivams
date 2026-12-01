<?php

use App\Models\PriceGroup;
use App\Models\Product;
use App\Models\Reel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            Product::query()->where('sku', 'SHV-CAR-MNT')->update([
                'image' => 'uploads/products/prod-car-mount-v2.svg',
            ]);

            Product::query()->where('sku', 'SHV-TWS-001')->update([
                'short_description' => '220 Hour standby, 24 Hours playback, clear voice calls & ergonomic fit.',
                'description' => "220 Hour standby, 24 Hours playback, clear voice calls & ergonomic fit. Designed for Indian retail counters and wholesale distribution with Shivam's quality assurance and easy replacement support.",
            ]);
        }

        if (Schema::hasTable('reels')) {
            Reel::query()->where('video_file', 'uploads/reels/shivams-reel-4.mp4')->update([
                'video_file' => 'uploads/reels/shivams-reel-4-v2.mp4',
            ]);
            Reel::query()->where('video_file', 'uploads/reels/shivams-reel-5.mp4')->update([
                'video_file' => 'uploads/reels/shivams-reel-5-v2.mp4',
            ]);
        }

        if (Schema::hasTable('price_groups')) {
            PriceGroup::query()->where('slug', 'shivams-battery')->update([
                'image' => 'uploads/categories/cat-batteries.png',
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserves desktop polished assets.
    }
};
