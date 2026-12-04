<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add model_number to products and GST / other charges fields to orders.
     */
    public function up(): void
    {
        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'model_number')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->string('model_number', 100)->nullable()->after('sku')->index();
            });
        }

        if (Schema::hasTable('order_items') && ! Schema::hasColumn('order_items', 'model_number')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->string('model_number', 100)->nullable()->after('sku');
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table): void {
                if (! Schema::hasColumn('orders', 'gst_percent')) {
                    $table->decimal('gst_percent', 5, 2)->default(0)->after('discount_amount');
                }
                if (! Schema::hasColumn('orders', 'gst_amount')) {
                    $table->decimal('gst_amount', 12, 2)->default(0)->after('gst_percent');
                }
                if (! Schema::hasColumn('orders', 'other_charges')) {
                    $table->decimal('other_charges', 12, 2)->default(0)->after('gst_amount');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'model_number')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropIndex(['model_number']);
                $table->dropColumn('model_number');
            });
        }

        if (Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'model_number')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->dropColumn('model_number');
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table): void {
                $cols = array_filter(['gst_percent', 'gst_amount', 'other_charges'], fn ($c) => Schema::hasColumn('orders', $c));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
