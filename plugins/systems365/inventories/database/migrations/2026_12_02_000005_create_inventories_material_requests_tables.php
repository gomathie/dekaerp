<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Material requests (I8, INV-D5). An internal request in Inventory that an
 * approver turns into an internal transfer and, when the company has
 * Purchases, a draft purchase order for the shortfall.
 *
 * purchase_order_id has no foreign key: Purchases is optional, the same
 * reason purchases_order_operations is created only when purchases_orders
 * exists. The service writes the id only then.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventories_material_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('state')->default('draft');
            $table->date('needed_on')->nullable();
            $table->text('note')->nullable();
            $table->text('refusal_reason')->nullable();
            $table->text('unordered_reason')->nullable();
            $table->timestamp('decided_at')->nullable();

            $table->foreignId('warehouse_id')->constrained('inventories_warehouses')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('inventories_locations')->restrictOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('operation_id')->nullable()->constrained('inventories_operations')->nullOnDelete();
            $table->unsignedBigInteger('purchase_order_id')->nullable();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'name']);
            $table->index(['company_id', 'state']);
            $table->index('purchase_order_id');
        });

        Schema::create('inventories_material_request_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_request_id')->constrained('inventories_material_requests')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products_products')->restrictOnDelete();
            $table->foreignId('uom_id')->constrained('unit_of_measures')->restrictOnDelete();
            $table->decimal('quantity', 15, 4);
            $table->decimal('transfer_quantity', 15, 4)->nullable();
            $table->decimal('purchase_quantity', 15, 4)->nullable();
            $table->string('description')->nullable();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories_material_request_lines');
        Schema::dropIfExists('inventories_material_requests');
    }
};
