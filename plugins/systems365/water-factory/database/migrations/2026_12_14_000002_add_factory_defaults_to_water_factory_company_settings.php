<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot prefix, shift names and the QC checklist live on the company switch
 * row. The shared settings store falls back to the default company.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('water_factory_company_settings', function (Blueprint $table) {
            $table->string('lot_prefix', 20)->default('WF');
            $table->json('shift_names')->nullable();
            $table->json('checklist_items')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('water_factory_company_settings', function (Blueprint $table) {
            $table->dropColumn(['lot_prefix', 'shift_names', 'checklist_items']);
        });
    }
};
