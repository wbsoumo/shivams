<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add warranty to products and price_tier (default/wp/rp/both) to users.
     */
    public function up(): void
    {
        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'warranty')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->string('warranty', 120)->nullable()->after('unit');
            });
        }

        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'price_tier')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('price_tier', 20)->default('default')->after('price_access');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'warranty')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn('warranty');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'price_tier')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('price_tier');
            });
        }
    }
};
