<?php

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
        if (! Schema::hasTable('reels')) {
            return;
        }

        // Remove old placeholder YouTube/Instagram dummy reels if present
        Reel::query()
            ->whereIn('video_url', [
                'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'https://www.instagram.com/reel/C0000000001/',
                'https://www.instagram.com/reel/C0000000002/',
            ])
            ->delete();

        $nb30 = Product::query()->where('sku', 'SHV-NB-101')->first();
        $eb30 = Product::query()->where('sku', 'SHV-TWS-001')->first();
        $nb25 = Product::query()->where('sku', 'SHV-NB-102')->first();
        $igUrl = 'https://www.instagram.com/shivams_mobile_india?hvrq=MXJhZGlzOHZsa2p5cA==';

        $reels = [
            [
                'title' => 'SH-NB30 Dolby Wireless Neckband',
                'caption' => '250H Standby • Dolby Audio Experience',
                'video_type' => 'upload',
                'video_file' => 'uploads/reels/shivams-reel-1.mp4',
                'video_url' => $igUrl,
                'thumbnail' => 'uploads/products/prod-sh-nb30.jpg',
                'product_id' => $nb30?->id,
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'SH-EB30 Tune TWS Earbuds',
                'caption' => '24H Playback • Clear Voice Calls',
                'video_type' => 'upload',
                'video_file' => 'uploads/reels/shivams-reel-2.mp4',
                'video_url' => $igUrl,
                'thumbnail' => 'uploads/products/prod-sh-eb30.jpg',
                'product_id' => $eb30?->id,
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'title' => 'SH-NB25 Touch Fingerprint Neckband',
                'caption' => 'Fingerprint Control • Vibration Alert',
                'video_type' => 'upload',
                'video_file' => 'uploads/reels/shivams-reel-3.mp4',
                'video_url' => $igUrl,
                'thumbnail' => 'uploads/products/prod-sh-nb25.jpg',
                'product_id' => $nb25?->id,
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'title' => 'Dolby Studio Neckband Showcase',
                'caption' => 'Stable Wireless Connection • Magnetic Buds',
                'video_type' => 'upload',
                'video_file' => 'uploads/reels/shivams-reel-4.mp4',
                'video_url' => $igUrl,
                'thumbnail' => 'uploads/banners/hero-nb30.jpg',
                'product_id' => $nb30?->id,
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'title' => 'Tune TWS Series Launching Highlights',
                'caption' => '220H Standby • Since 2002',
                'video_type' => 'upload',
                'video_file' => 'uploads/reels/shivams-reel-5.mp4',
                'video_url' => $igUrl,
                'thumbnail' => 'uploads/banners/hero-eb30.jpg',
                'product_id' => $eb30?->id,
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'title' => "Shivam's Pan India Wholesale Supply",
                'caption' => 'Best Dealer Margins & Fast Dispatch',
                'video_type' => 'upload',
                'video_file' => 'uploads/reels/shivams-reel-6.mp4',
                'video_url' => $igUrl,
                'thumbnail' => 'uploads/settings/shivams-logo.jpg',
                'product_id' => null,
                'sort_order' => 6,
                'is_active' => true,
            ],
        ];

        foreach ($reels as $reel) {
            Reel::query()->updateOrCreate(['title' => $reel['title']], $reel);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserves MP4 reels.
    }
};
