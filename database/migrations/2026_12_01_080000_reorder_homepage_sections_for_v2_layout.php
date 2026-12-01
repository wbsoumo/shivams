<?php

use App\Models\HomepageSection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('homepage_sections')) {
            return;
        }

        $orders = [
            'order_cta' => 1,
            'hero_banner' => 2,
            'retailer_banner' => 3,
            'categories' => 4,
            'featured_products' => 5,
            'new_launches' => 6,
            'reels' => 7,
            'benefits' => 8,
        ];

        foreach ($orders as $key => $sortOrder) {
            $update = ['sort_order' => $sortOrder, 'is_active' => true];
            if ($key === 'featured_products') {
                $update['title'] = 'Products';
            }
            HomepageSection::query()->where('section_key', $key)->update($update);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserves updated storefront section layout order.
    }
};
