<?php

use App\Models\Banner;
use App\Models\Reel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Use seamless widescreen hero banner and 9:16 vertical demo MP4 reels.
     */
    public function up(): void
    {
        if (Schema::hasTable('banners')) {
            Banner::query()
                ->where('image', 'uploads/banners/hero-nb30.jpg')
                ->update(['image' => 'uploads/banners/hero-nb30-wide.jpg']);
        }

        if (Schema::hasTable('reels')) {
            $demoMap = [
                'uploads/reels/shivams-reel-1.mp4' => 'uploads/reels/demo-reel-1.mp4',
                'uploads/reels/shivams-reel-2.mp4' => 'uploads/reels/demo-reel-2.mp4',
                'uploads/reels/shivams-reel-3.mp4' => 'uploads/reels/demo-reel-3.mp4',
                'uploads/reels/shivams-reel-4-v2.mp4' => 'uploads/reels/demo-reel-4.mp4',
                'uploads/reels/shivams-reel-4.mp4' => 'uploads/reels/demo-reel-4.mp4',
                'uploads/reels/shivams-reel-5-v2.mp4' => 'uploads/reels/demo-reel-5.mp4',
                'uploads/reels/shivams-reel-5.mp4' => 'uploads/reels/demo-reel-5.mp4',
                'uploads/reels/shivams-reel-6.mp4' => 'uploads/reels/demo-reel-6.mp4',
            ];

            foreach ($demoMap as $oldPath => $newPath) {
                Reel::query()->where('video_file', $oldPath)->update(['video_file' => $newPath]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserves widescreen hero and demo MP4 reels.
    }
};
