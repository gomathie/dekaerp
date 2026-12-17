<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Checklist values for one lot decision. The company is the lot's, never
 * the acting user's.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_factory_qc_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('lot_id')->constrained('inventories_lots')->cascadeOnDelete();
            $table->foreignId('decision_id')->constrained('inventories_lot_quality_decisions')->cascadeOnDelete();
            $table->string('check_key');
            $table->string('result')->nullable();
            $table->boolean('passed')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_factory_qc_results');
    }
};
