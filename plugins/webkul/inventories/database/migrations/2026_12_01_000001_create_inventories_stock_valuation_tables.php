<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perpetual stock valuation, first slice (I1, docs/planned/04-inventory-plan.md
 * §6, user decisions 2026-12-01).
 *
 * - inventories_company_settings: one row per company. `stock_valuation` is
 *   `periodic` (today's behaviour, also when there is no row) or `perpetual`.
 *   Its own table, never CompanyAwareSettingsRepository, whose default-company
 *   fallback would switch every company at once. The three accounts and the
 *   journal are stored as ids, chosen when switching (I1-D3, I1-D4): account
 *   codes are recoded per country, so a lookup by code or name at posting time
 *   is not safe. No foreign keys to the accounts tables: Inventory does not
 *   require Accounts.
 * - inventories_valuation_layers: one row per valued stock movement, signed
 *   (in positive, out negative). Rows are never changed after creation;
 *   corrections are new rows (never reprice the past, §6.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventories_company_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
            $table->string('stock_valuation', 16)->default('periodic')->comment('periodic or perpetual');
            $table->timestamp('perpetual_since')->nullable();
            $table->unsignedBigInteger('stock_valuation_account_id')->nullable();
            $table->unsignedBigInteger('stock_input_account_id')->nullable()->comment('Stock Interim (Received)');
            $table->unsignedBigInteger('cost_of_goods_account_id')->nullable();
            $table->unsignedBigInteger('valuation_journal_id')->nullable();
            $table->timestamps();
        });

        Schema::create('inventories_valuation_layers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products_products')->restrictOnDelete();
            $table->foreignId('move_id')->nullable()->constrained('inventories_moves')->nullOnDelete();
            $table->string('kind', 24)->comment('receipt, delivery, adjustment, scrap, opening');
            $table->decimal('quantity', 15, 4);
            $table->decimal('unit_cost', 20, 6);
            $table->decimal('value', 20, 4);
            $table->unsignedBigInteger('account_move_id')->nullable();
            $table->string('description')->nullable();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'product_id']);
            // One valuation per stock movement: a move completed twice (a
            // retried request) must not be valued twice.
            $table->unique('move_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories_valuation_layers');
        Schema::dropIfExists('inventories_company_settings');
    }
};
