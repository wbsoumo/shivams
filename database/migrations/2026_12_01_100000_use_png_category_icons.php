<?php

use App\Models\Category;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        $icons = [
            'earbuds-tws' => 'uploads/categories/cat-earbuds.png',
            'neckbands' => 'uploads/categories/cat-neckbands.png',
            'chargers' => 'uploads/categories/cat-chargers.png',
            'cables' => 'uploads/categories/cat-cables.png',
            'powerbanks' => 'uploads/categories/cat-powerbanks.png',
            'batteries' => 'uploads/categories/cat-batteries.png',
            'memory-cards' => 'uploads/categories/cat-memory-cards.png',
            'mobile-stands' => 'uploads/categories/cat-mobile-stands.png',
            'car-accessories' => 'uploads/categories/cat-car-accessories.png',
        ];

        foreach ($icons as $slug => $path) {
            Category::query()->where('slug', $slug)->update(['image' => $path]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserves downloaded PNG category icons.
    }
};
