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
        Schema::create('visitor_page_views', function (Blueprint $table): void {
            $table->id();
            $table->string('visitor_id', 64)->index();
            $table->string('session_id', 100)->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('path', 255)->index();
            $table->string('page_title', 180)->nullable();
            $table->string('route_name', 100)->nullable()->index();
            $table->string('page_type', 40)->default('other')->index();
            $table->string('referrer', 255)->nullable();
            $table->string('referrer_source', 60)->default('Direct')->index();
            $table->string('device_type', 20)->default('desktop')->index();
            $table->string('browser', 60)->nullable();
            $table->string('os', 60)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('country_code', 8)->nullable()->index();
            $table->string('state_name', 80)->nullable()->index();
            $table->string('city_name', 80)->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->timestamp('viewed_at')->index();
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();

            $table->index(['viewed_at', 'state_name']);
            $table->index(['viewed_at', 'device_type']);
            $table->index(['viewed_at', 'product_id']);
            $table->index(['viewed_at', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visitor_page_views');
    }
};
