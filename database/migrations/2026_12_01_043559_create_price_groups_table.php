<?php

use App\Models\Category;
use App\Models\PriceGroup;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('price_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10);
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('description', 255)->nullable();
            $table->string('image', 255)->nullable();
            $table->boolean('price_visible')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->foreignId('price_group_id')->nullable()->after('id')->constrained('price_groups')->nullOnDelete();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->foreignId('price_group_id')->nullable()->after('category_id')->constrained('price_groups')->nullOnDelete();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->decimal('discount_amount', 12, 2)->default(0)->after('subtotal');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->string('category_name', 120)->nullable()->after('product_id');
            $table->boolean('price_visible')->default(true)->after('line_total');
        });

        // Seed the 3 independent Price Control groups (Price OFF by default)
        $allAcc = PriceGroup::query()->create([
            'code' => '01',
            'name' => 'SHIVAMS ALL ACCESSORIES',
            'slug' => 'shivams-all-accessories',
            'description' => 'Complete range of Chargers, Earphones, Neckbands, Cables, Powerbanks & Mobile Accessories.',
            'image' => 'uploads/banners/hero-nb30.jpg',
            'price_visible' => false,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $runningSchemes = PriceGroup::query()->create([
            'code' => '02',
            'name' => 'SHIVAMS RUNNING SCHEMES',
            'slug' => 'shivams-running-schemes',
            'description' => 'Special dealer schemes, new launches, and high-margin bulk combo offers.',
            'image' => 'uploads/banners/hero-eb30.jpg',
            'price_visible' => false,
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $battery = PriceGroup::query()->create([
            'code' => '03',
            'name' => 'SHIVAMS BATTERY',
            'slug' => 'shivams-battery',
            'description' => 'High-capacity mobile replacement batteries with dual IC protection.',
            'image' => 'uploads/categories/cat-batteries.svg',
            'price_visible' => false,
            'sort_order' => 3,
            'is_active' => true,
        ]);

        // Map existing Categories & Products to the 3 Price Groups
        Category::query()->where('slug', 'batteries')->update(['price_group_id' => $battery->id]);
        Category::query()->where('slug', '!=', 'batteries')->update(['price_group_id' => $allAcc->id]);

        $batteryCatIds = Category::query()->where('slug', 'batteries')->pluck('id');
        if ($batteryCatIds->isNotEmpty()) {
            Product::query()->whereIn('category_id', $batteryCatIds)->update(['price_group_id' => $battery->id]);
        }

        Product::query()
            ->whereNull('price_group_id')
            ->where('is_new_launch', true)
            ->update(['price_group_id' => $runningSchemes->id]);

        Product::query()
            ->whereNull('price_group_id')
            ->update(['price_group_id' => $allAcc->id]);

        // Default to category-toggle price control mode when upgrading existing installation
        if (SiteSetting::query()->where('key', 'price_visibility_mode')->exists()) {
            SiteSetting::setValue('price_visibility_mode', 'category_toggle', 'pricing');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn(['category_name', 'price_visible']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('discount_amount');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('price_group_id');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('price_group_id');
        });

        Schema::dropIfExists('price_groups');
    }
};
