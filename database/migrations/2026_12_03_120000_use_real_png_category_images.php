<?php

use App\Models\Category;
use App\Models\PriceGroup;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Update category icons to realistic transparent product PNG cutouts.
     */
    public function up(): void
    {
        if (Schema::hasTable('categories')) {
            $icons = [
                'earbuds-tws' => 'uploads/categories/real-earbuds.png',
                'neckbands' => 'uploads/categories/real-neckbands.png',
                'chargers' => 'uploads/categories/real-chargers.png',
                'cables' => 'uploads/categories/real-cables.png',
                'powerbanks' => 'uploads/categories/real-powerbanks.png',
                'batteries' => 'uploads/categories/real-batteries.png',
                'memory-cards' => 'uploads/categories/real-memory-cards.png',
                'mobile-stands' => 'uploads/categories/real-mobile-stands.png',
                'car-accessories' => 'uploads/categories/real-car-accessories.png',
            ];

            foreach ($icons as $slug => $path) {
                Category::query()->where('slug', $slug)->update(['image' => $path]);
            }
        }

        if (Schema::hasTable('price_groups')) {
            PriceGroup::query()->where('slug', 'shivams-battery')->update([
                'image' => 'uploads/categories/real-batteries.png',
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserves realistic PNG category images.
    }
};
