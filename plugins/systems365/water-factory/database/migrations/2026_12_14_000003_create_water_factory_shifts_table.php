<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One shift report per company key. Submit is replay-safe through
 * submission_key: a second submit with the same key returns the stored row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_factory_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('shift_key');
            $table->string('submission_key')->nullable();
            $table->date('produced_on');
            $table->string('shift_name');
            $table->foreignId('work_center_id')->nullable()->constrained('manufacturing_work_centers')->nullOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products_products')->restrictOnDelete();
            $table->decimal('good_bags', 16, 4);
            $table->decimal('rejected_sachets', 16, 4)->default(0);
            $table->decimal('film_used_kg', 16, 4)->default(0);
            $table->foreignId('film_lot_id')->nullable()->constrained('inventories_lots')->nullOnDelete();
            $table->decimal('packing_used', 16, 4)->default(0);
            $table->decimal('labels_used', 16, 4)->default(0);
            $table->json('component_quantities')->nullable();
            $table->unsignedInteger('downtime_minutes')->default(0);
            $table->string('downtime_reason')->nullable();
            $table->text('notes')->nullable();
            $table->string('state')->default('draft');
            $table->foreignId('order_id')->nullable()->constrained('manufacturing_orders')->nullOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('inventories_lots')->nullOnDelete();
            $table->foreignId('submitted_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reversed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->string('reverse_reason')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'shift_key']);
            $table->unique(['company_id', 'submission_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_factory_shifts');
    }
};
