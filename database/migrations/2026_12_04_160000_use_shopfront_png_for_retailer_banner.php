<?php

use App\Models\HomepageSection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Switch default retailer banner illustration to Shivam’s Red-and-White Shopfront PNG.
     */
    public function up(): void
    {
        if (! Schema::hasTable('homepage_sections')) {
            return;
        }

        $section = HomepageSection::query()->where('section_key', 'retailer_banner')->first();
        if (! $section) {
            return;
        }

        $content = is_array($section->content) ? $section->content : [];
        if (empty($content['image']) || $content['image'] === 'uploads/seed/retailer-shop.svg') {
            $content['image'] = 'uploads/categories/Shivam’s Red-and-White Shopfront.png';
            $section->update(['content' => $content]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('homepage_sections')) {
            return;
        }

        $section = HomepageSection::query()->where('section_key', 'retailer_banner')->first();
        if (! $section) {
            return;
        }

        $content = is_array($section->content) ? $section->content : [];
        if (($content['image'] ?? null) === 'uploads/categories/Shivam’s Red-and-White Shopfront.png') {
            $content['image'] = 'uploads/seed/retailer-shop.svg';
            $section->update(['content' => $content]);
        }
    }
};
