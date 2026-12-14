<?php

use App\Services\LiveVisitorService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Clear pre-fix analytics rows and reset live visitor cache so counts start fresh.
     */
    public function up(): void
    {
        if (Schema::hasTable('visitor_page_views')) {
            DB::table('visitor_page_views')->delete();
        }

        if (Schema::hasTable('visitor_activities')) {
            DB::table('visitor_activities')->delete();
        }

        Cache::forget(LiveVisitorService::CACHE_KEY);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-reversible analytics reset migration.
    }
};
