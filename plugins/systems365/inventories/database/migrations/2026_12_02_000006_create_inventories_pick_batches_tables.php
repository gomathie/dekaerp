<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Batch picking (I6). Several outgoing deliveries of one warehouse, walked
 * as one round. open_operation_id is set only while the batch is open
 * (draft or in progress) and is unique, so a delivery is in one open batch
 * at a time. Clearing it when the batch is done or cancelled releases the
 * delivery. A partial index on the batch state cannot see the parent row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventories_pick_batches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('state')->default('draft');
            $table->timestamp('scheduled_at')->nullable();
            $table->text('note')->nullable();

            $table->foreignId('warehouse_id')->constrained('inventories_warehouses')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'name']);
            $table->index(['company_id', 'state']);
        });

        Schema::create('inventories_pick_batch_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pick_batch_id')->constrained('inventories_pick_batches')->cascadeOnDelete();
            $table->foreignId('operation_id')->constrained('inventories_operations')->cascadeOnDelete();
            $table->unsignedBigInteger('open_operation_id')->nullable();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->timestamps();

            $table->unique('open_operation_id');
            $table->index(['pick_batch_id', 'operation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories_pick_batch_operations');
        Schema::dropIfExists('inventories_pick_batches');
    }
};
