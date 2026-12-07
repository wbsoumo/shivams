<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table): void {
            if (! Schema::hasColumn('banners', 'placement')) {
                $table->string('placement', 40)->default('homepage')->after('price_group_id');
            }
        });

        DB::table('banners')
            ->whereNotNull('price_group_id')
            ->update(['placement' => 'collection']);
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table): void {
            if (Schema::hasColumn('banners', 'placement')) {
                $table->dropColumn('placement');
            }
        });
    }
};
