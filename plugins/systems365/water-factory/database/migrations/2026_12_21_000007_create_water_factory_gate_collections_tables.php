<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan 13 GF-7: money security takes at the gate, and the office's handover.
 *
 * A collection is a record, not a payment (A-GF-4): it reaches the books only
 * when the office counts and accepts it. Who holds the money is kept apart
 * from who typed it in, so a guard without a smartphone can phone it in
 * (D-GF-16). A short count is a money difference, never an invoice change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_factory_gate_handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('received_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('journal_id')->nullable()->constrained('accounts_journals')->nullOnDelete();
            $table->foreignId('currency_id')->nullable()->constrained('currencies')->nullOnDelete();
            $table->decimal('recorded_total', 15, 4);
            $table->decimal('counted_total', 15, 4);
            $table->foreignId('difference_id')->nullable()->constrained('water_factory_differences')->nullOnDelete();
            $table->string('submission_key');
            $table->timestamps();

            $table->unique(['company_id', 'submission_key']);
        });

        Schema::create('water_factory_gate_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('gate_load_id')->nullable()->constrained('water_factory_gate_loads')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('partners_partners')->restrictOnDelete();
            $table->decimal('amount', 15, 4);
            $table->foreignId('currency_id')->constrained('currencies')->restrictOnDelete();
            $table->string('method');
            $table->string('reference', 100)->nullable();
            $table->foreignId('collected_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('collected_by_name')->nullable();
            $table->foreignId('recorded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source')->default('own');
            $table->timestamp('collected_at');
            $table->string('state')->default('held');
            $table->foreignId('handover_id')->nullable()->constrained('water_factory_gate_handovers')->nullOnDelete();
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->string('submission_key');
            $table->timestamps();

            $table->unique(['company_id', 'submission_key']);
            $table->index(['company_id', 'state']);
            $table->index(['gate_load_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_factory_gate_collections');
        Schema::dropIfExists('water_factory_gate_handovers');
    }
};
