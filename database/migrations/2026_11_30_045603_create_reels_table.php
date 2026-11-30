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
        Schema::create('reels', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 160);
            $table->string('caption', 255)->nullable();
            $table->string('video_type', 30)->default('upload'); // upload | instagram | youtube | mp4_url
            $table->string('video_url', 500)->nullable();
            $table->string('video_file', 255)->nullable();
            $table->string('thumbnail', 255)->nullable();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reels');
    }
};
