<?php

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
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('sku', 100)->unique();
            $table->string('name', 200);
            $table->string('slug', 180)->unique();
            $table->string('short_description', 255)->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('mrp', 12, 2)->nullable();
            $table->integer('stock')->default(0);
            $table->integer('min_order_qty')->default(1);
            $table->string('unit', 40)->default('Piece');
            $table->string('image', 255)->nullable();
            $table->json('gallery')->nullable();
            $table->json('specifications')->nullable();
            $table->boolean('is_new_launch')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
