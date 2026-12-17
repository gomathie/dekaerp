<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot quality state and its append-only decisions (plan 11 WF-2).
 *
 * Existing lots stay `none`, which is today's behaviour. The hold applies
 * only after LotQuality writes a state. Decision rows take the lot's
 * company. quality_state is not fillable: only LotQuality writes it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventories_lots', function (Blueprint $table) {
            $table->string('quality_state')->default('none')->index();
        });

        Schema::table('products_products', function (Blueprint $table) {
            $table->boolean('requires_release')->default(false);
        });

        Schema::create('inventories_lot_quality_decisions', function (Blueprint $table) {
            $table->id();
            $table->string('state');
            $table->text('reason')->nullable();
            $table->json('checklist')->nullable();
            $table->unsignedBigInteger('maker_id')->nullable();
            $table->foreignId('lot_id')
                ->constrained('inventories_lots')
                ->restrictOnDelete();
            $table->foreignId('decided_by_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('company_id')
                ->nullable()
                ->constrained('companies')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['lot_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories_lot_quality_decisions');

        Schema::table('inventories_lots', function (Blueprint $table) {
            $table->dropColumn('quality_state');
        });

        Schema::table('products_products', function (Blueprint $table) {
            $table->dropColumn('requires_release');
        });
    }
};
