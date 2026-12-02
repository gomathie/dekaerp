<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Landed costs (I2, docs/planned/04-inventory-plan.md, user 2026-12-02:
 * entered from the supplier bill, shared by value, one shipment = one
 * purchase order with its own freight, duty and clearing).
 *
 * purchases_landed_costs: one row per bill line added to stock cost. The
 * amount (company currency) and the account it was first booked to are kept,
 * so a reversal takes back exactly what was posted. `reversed_at` marks a
 * landed cost taken back (bill reset or cancelled); the row stays as history
 * and the line may be added again.
 *
 * purchases_landed_cost_orders: the purchase orders (shipments) whose
 * received goods carry the cost.
 *
 * No foreign key to Inventory: Purchases does not require it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('purchases_landed_costs')) {
            Schema::create('purchases_landed_costs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('bill_id')->constrained('accounts_account_moves')->restrictOnDelete();
                $table->foreignId('bill_line_id')->constrained('accounts_account_move_lines')->restrictOnDelete();
                $table->unsignedBigInteger('account_id')->comment('Account the bill line was booked to, credited when added to stock');
                $table->decimal('amount', 20, 4)->comment('Company currency');
                $table->string('split_method', 16)->default('value');
                $table->unsignedBigInteger('account_move_id')->nullable()->comment('Stock valuation entry');
                $table->timestamp('reversed_at')->nullable();
                $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['bill_line_id', 'reversed_at']);
            });
        }

        if (! Schema::hasTable('purchases_landed_cost_orders')) {
            Schema::create('purchases_landed_cost_orders', function (Blueprint $table) {
                $table->foreignId('landed_cost_id')->constrained('purchases_landed_costs')->cascadeOnDelete();
                $table->foreignId('order_id')->constrained('purchases_orders')->restrictOnDelete();

                $table->primary(['landed_cost_id', 'order_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases_landed_cost_orders');
        Schema::dropIfExists('purchases_landed_costs');
    }
};
