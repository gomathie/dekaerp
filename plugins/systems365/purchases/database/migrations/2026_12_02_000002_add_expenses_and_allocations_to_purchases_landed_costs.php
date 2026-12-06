<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Landed costs, second slice (I2, user 2026-12-02: duty paid without a bill,
 * more split methods, the shipment's cost on the order).
 *
 * - expense_id: a landed cost can come from an expense (customs duty or port
 *   charges paid by bank or mobile money, no supplier bill). `bill_id` and
 *   `bill_line_id` then point at the expense's own journal entry and its
 *   expense line, so reversal and the one-active-per-line rule stay the same.
 * - purchases_landed_cost_allocations: how each landed cost was shared, per
 *   order and product, with the quantity received, so the order can show its
 *   cost per unit exactly as posted rather than recomputing it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('purchases_landed_costs', 'expense_id')) {
            Schema::table('purchases_landed_costs', function (Blueprint $table) {
                $table->unsignedBigInteger('expense_id')->nullable()->index()->comment('Source expense, when not a bill');
            });
        }

        if (! Schema::hasTable('purchases_landed_cost_allocations')) {
            Schema::create('purchases_landed_cost_allocations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('landed_cost_id')->constrained('purchases_landed_costs')->cascadeOnDelete();
                $table->foreignId('order_id')->constrained('purchases_orders')->restrictOnDelete();
                $table->foreignId('product_id')->constrained('products_products')->restrictOnDelete();
                $table->decimal('quantity', 15, 4)->comment('Received on that order, product unit');
                $table->decimal('amount', 20, 4)->comment('Share of the landed cost, company currency');
                $table->timestamps();

                $table->index(['order_id', 'landed_cost_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases_landed_cost_allocations');

        if (Schema::hasColumn('purchases_landed_costs', 'expense_id')) {
            Schema::table('purchases_landed_costs', function (Blueprint $table) {
                $table->dropIndex(['expense_id']);
                $table->dropColumn('expense_id');
            });
        }
    }
};
