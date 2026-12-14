<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The admin products page saves a per-product discount (has_discount + discount_percent),
 * but the columns were never created, so adding or editing a product failed.
 * Existing products get no special discount and keep the default 20% shown in the shop.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'has_discount')) {
                $table->boolean('has_discount')->default(false)->after('stock');
            }
            if (!Schema::hasColumn('products', 'discount_percent')) {
                $table->decimal('discount_percent', 5, 2)->default(0)->after('has_discount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['has_discount', 'discount_percent']);
        });
    }
};
