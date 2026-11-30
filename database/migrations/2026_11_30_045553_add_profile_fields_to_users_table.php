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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email', 160)->nullable()->change();
            $table->string('mobile', 25)->nullable()->unique()->after('email');
            $table->string('role', 30)->default('customer')->after('password');
            $table->string('shop_name', 160)->nullable()->after('role');
            $table->string('business_type', 40)->default('retailer')->after('shop_name');
            $table->string('gst_number', 40)->nullable()->after('business_type');
            $table->text('address')->nullable()->after('gst_number');
            $table->string('city', 100)->nullable()->after('address');
            $table->string('state', 100)->nullable()->after('city');
            $table->string('pincode', 20)->nullable()->after('state');
            $table->boolean('is_active')->default(true)->after('pincode');
            $table->boolean('price_access')->default(false)->after('is_active');
            $table->timestamp('price_access_requested_at')->nullable()->after('price_access');
            $table->text('price_access_note')->nullable()->after('price_access_requested_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['mobile']);
            $table->dropColumn([
                'mobile',
                'role',
                'shop_name',
                'business_type',
                'gst_number',
                'address',
                'city',
                'state',
                'pincode',
                'is_active',
                'price_access',
                'price_access_requested_at',
                'price_access_note',
            ]);
            $table->string('email')->nullable(false)->change();
        });
    }
};
