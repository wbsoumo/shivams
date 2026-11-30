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
        Schema::create('banners', function (Blueprint $table): void {
            $table->id();
            $table->string('eyebrow', 120)->nullable();
            $table->string('title', 200);
            $table->string('subtitle', 255)->nullable();
            $table->string('cta_text', 80)->nullable();
            $table->string('cta_link', 255)->nullable();
            $table->string('image', 255)->nullable();
            $table->json('highlights')->nullable();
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
        Schema::dropIfExists('banners');
    }
};
