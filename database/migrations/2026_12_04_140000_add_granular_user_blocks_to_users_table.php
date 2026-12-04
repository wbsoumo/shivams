<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add granular task-based blocking flags and block reason to users.
     */
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'block_login')) {
                    $table->boolean('block_login')->default(false)->after('is_active');
                }
                if (! Schema::hasColumn('users', 'block_orders')) {
                    $table->boolean('block_orders')->default(false)->after('block_login');
                }
                if (! Schema::hasColumn('users', 'block_price_access')) {
                    $table->boolean('block_price_access')->default(false)->after('block_orders');
                }
                if (! Schema::hasColumn('users', 'block_profile_edit')) {
                    $table->boolean('block_profile_edit')->default(false)->after('block_price_access');
                }
                if (! Schema::hasColumn('users', 'block_inquiry')) {
                    $table->boolean('block_inquiry')->default(false)->after('block_profile_edit');
                }
                if (! Schema::hasColumn('users', 'block_reason')) {
                    $table->text('block_reason')->nullable()->after('block_inquiry');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                $cols = array_filter([
                    'block_login',
                    'block_orders',
                    'block_price_access',
                    'block_profile_edit',
                    'block_inquiry',
                    'block_reason',
                ], fn (string $c): bool => Schema::hasColumn('users', $c));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
