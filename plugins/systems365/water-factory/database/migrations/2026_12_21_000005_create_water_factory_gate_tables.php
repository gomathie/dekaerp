<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan 13 GF-5: gate sales, gate loads and the credit list.
 *
 * A gate sale is a sales order with its invoice; a load validates that
 * order's delivery for what went on the vehicle (A-GF-1), so stock leaves
 * once. Both are replay-safe per company and submission key. The vehicle is
 * free text: any vehicle loads at the gate (owner, D-GF-14).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_factory_credit_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained('partners_partners')->cascadeOnDelete();
            $table->foreignId('allowed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'partner_id']);
        });

        Schema::create('water_factory_gate_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('partners_partners')->restrictOnDelete();
            $table->string('driver_name')->nullable();
            $table->string('vehicle_registration', 50)->nullable();
            $table->foreignId('product_id')->constrained('products_products')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('price_unit', 15, 4);
            $table->boolean('on_credit')->default(false);
            $table->foreignId('sale_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('accounts_account_moves')->nullOnDelete();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('submission_key');
            $table->timestamps();

            $table->unique(['company_id', 'submission_key']);
            $table->index(['company_id', 'created_at']);
        });

        Schema::create('water_factory_gate_loads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('gate_sale_id')->nullable()->constrained('water_factory_gate_sales')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('partners_partners')->restrictOnDelete();
            $table->string('driver_name')->nullable();
            $table->string('vehicle_registration', 50)->nullable();
            $table->foreignId('product_id')->constrained('products_products')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->foreignId('sale_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
            $table->foreignId('operation_id')->nullable()->constrained('inventories_operations')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('accounts_account_moves')->nullOnDelete();
            $table->string('invoice_state')->default('linked');
            $table->string('payment_state')->default('paid');
            $table->boolean('went_below_stock')->default(false);
            $table->foreignId('loader_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('loaded_at');
            $table->date('business_date');
            $table->text('notes')->nullable();
            $table->string('submission_key');
            $table->timestamps();

            $table->unique(['company_id', 'submission_key']);
            $table->index(['company_id', 'business_date']);
            $table->index(['gate_sale_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_factory_gate_loads');
        Schema::dropIfExists('water_factory_gate_sales');
        Schema::dropIfExists('water_factory_credit_customers');
    }
};
