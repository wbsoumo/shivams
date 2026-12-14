<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('visitor_page_views', function (Blueprint $table) {
            $table->boolean('is_verified')->default(false)->index()->after('duration_seconds');
        });

        // Mark existing human sessions (JS heartbeat duration > 0, resolved location, or authenticated user) as verified
        $verifiedVisitorIds = DB::table('visitor_page_views')
            ->where(function ($q): void {
                $q->where('duration_seconds', '>', 0)
                    ->orWhereNotNull('user_id')
                    ->orWhere(function ($stateQ): void {
                        $stateQ->whereNotNull('state_name')->where('state_name', '!=', '');
                    });
            })
            ->distinct()
            ->pluck('visitor_id')
            ->all();

        if ($verifiedVisitorIds !== []) {
            foreach (array_chunk($verifiedVisitorIds, 500) as $chunk) {
                DB::table('visitor_page_views')
                    ->whereIn('visitor_id', $chunk)
                    ->update(['is_verified' => true]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('visitor_page_views', function (Blueprint $table) {
            $table->dropColumn('is_verified');
        });
    }
};
