<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Merge auto-created duplicate import categories into existing categories (or null) and remove them.
     */
    public function up(): void
    {
        if (! Schema::hasTable('categories') || ! Schema::hasTable('products')) {
            return;
        }

        DB::transaction(function (): void {
            /** @var array<string, list<string>> $mergeMap */
            $mergeMap = [
                'ac-android-series' => ['ac-android-charger'],
                'power-bank' => ['powerbank', 'powerbanks'],
                'dc-android-series' => [],
            ];

            foreach ($mergeMap as $sourceSlug => $targetSlugs) {
                $source = DB::table('categories')->where('slug', $sourceSlug)->first();
                if (! $source) {
                    continue;
                }

                $targetId = null;
                foreach ($targetSlugs as $targetSlug) {
                    $target = DB::table('categories')->where('slug', $targetSlug)->first();
                    if ($target && (int) $target->id !== (int) $source->id) {
                        $targetId = (int) $target->id;
                        break;
                    }
                }

                DB::table('products')
                    ->where('category_id', $source->id)
                    ->update(['category_id' => $targetId]);

                DB::table('categories')
                    ->where('id', $source->id)
                    ->delete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-reversible data cleanup migration.
    }
};
