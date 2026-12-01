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

        Category::query()->where('slug', 'earbuds-tws')->update([
            'image' => 'uploads/categories/cat-earbuds.svg',
        ]);

        Category::query()->where('slug', 'neckbands')->update([
            'image' => 'uploads/categories/cat-neckbands.svg',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserves uniform category SVG icons.
    }
};
