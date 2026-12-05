<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Landed costs (I2, 2026-12-02): a `landed_cost` layer adds freight, duty or
 * clearing to stock value (and `cost_of_goods_value` for goods already sold).
 * `landed_cost_id` ties it to the Purchases landed cost it came from, so a
 * reversal finds exactly the layers to take back. No foreign key: Inventory
 * does not require Purchases.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventories_valuation_layers', function (Blueprint $table) {
            $table->unsignedBigInteger('landed_cost_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('inventories_valuation_layers', function (Blueprint $table) {
            $table->dropIndex(['landed_cost_id']);
            $table->dropColumn('landed_cost_id');
        });
    }
};
