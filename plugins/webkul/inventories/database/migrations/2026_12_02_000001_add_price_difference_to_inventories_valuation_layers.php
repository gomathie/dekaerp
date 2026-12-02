<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bill price differences (I1, docs/planned/04-inventory-plan.md §6.5, user
 * decision 2026-12-01: "price difference goes into stock value").
 *
 * A supplier bill that differs from the receipt it pays for is recorded as a
 * `price_difference` layer with no quantity: its `value` is the part that
 * corrects stock still on hand, `cost_of_goods_value` the part already sold,
 * posted to Cost of Goods Sold and kept out of stock value.
 * `purchase_order_line_id` ties the correction to the order line it settles,
 * so recomputing a line posts only what is still missing. No foreign key:
 * Inventory does not require Purchases.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventories_valuation_layers', function (Blueprint $table) {
            $table->unsignedBigInteger('purchase_order_line_id')->nullable()->index();
            $table->decimal('cost_of_goods_value', 20, 4)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('inventories_valuation_layers', function (Blueprint $table) {
            $table->dropIndex(['purchase_order_line_id']);
            $table->dropColumn(['purchase_order_line_id', 'cost_of_goods_value']);
        });
    }
};
