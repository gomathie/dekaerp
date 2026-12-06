<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FIFO costing (I1 / INV-D2, user 2026-12-02: per product category, may be
 * changed while there is stock, goods out with no batch left are booked at the
 * last cost and corrected on the next receipt).
 *
 * - products_categories.cost_method: `average`, `fifo`, or null to follow the
 *   parent category (a company's root category decides for the whole company;
 *   no root setting means average, today's behaviour). Owned by Inventory.
 * - inventories_valuation_layers: the method a layer was recorded under, and
 *   for FIFO the quantity and value of a batch not yet used up. These two are
 *   running bookkeeping, not ledger figures: quantity, unit cost and value stay
 *   immutable (ValuationLayer guard). A negative remainder on an outgoing
 *   layer is goods sent with no batch left, waiting for the next receipt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products_categories', function (Blueprint $table) {
            $table->string('cost_method', 16)->nullable()->comment('average or fifo; null follows the parent');
        });

        Schema::table('inventories_valuation_layers', function (Blueprint $table) {
            $table->string('cost_method', 16)->nullable()->comment('average or fifo, the method the layer was recorded under');
            $table->decimal('remaining_quantity', 15, 4)->nullable();
            $table->decimal('remaining_value', 20, 4)->nullable();
            $table->unsignedBigInteger('batch_layer_id')->nullable()->comment('FIFO: the batch a cost correction was added to');

            $table->index(['company_id', 'product_id', 'remaining_quantity'], 'inventories_valuation_layers_open_batches_index');
        });
    }

    public function down(): void
    {
        Schema::table('inventories_valuation_layers', function (Blueprint $table) {
            $table->dropIndex('inventories_valuation_layers_open_batches_index');
            $table->dropColumn(['cost_method', 'remaining_quantity', 'remaining_value', 'batch_layer_id']);
        });

        Schema::table('products_categories', function (Blueprint $table) {
            $table->dropColumn('cost_method');
        });
    }
};
