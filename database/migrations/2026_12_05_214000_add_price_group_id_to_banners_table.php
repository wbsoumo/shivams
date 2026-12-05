<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table): void {
            if (! Schema::hasColumn('banners', 'price_group_id')) {
                $table->foreignId('price_group_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('price_groups')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table): void {
            if (Schema::hasColumn('banners', 'price_group_id')) {
                $table->dropConstrainedForeignId('price_group_id');
            }
        });
    }
};
