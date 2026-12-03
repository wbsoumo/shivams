<?php

use App\Models\Banner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Use seamless widescreen image for the second hero banner slide.
     */
    public function up(): void
    {
        if (Schema::hasTable('banners')) {
            Banner::query()
                ->where('image', 'uploads/banners/hero-eb30.jpg')
                ->update(['image' => 'uploads/banners/hero-eb30-wide.jpg']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserves widescreen hero banner image.
    }
};
