<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan 13 GF-1: which parts of the factory flow a company uses.
 *
 * The defaults are plan 11's standard flow (trucks on, every gate part
 * off), so every company that already runs the water factory keeps
 * working exactly as before until someone chooses the gate set-up.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('water_factory_company_settings', function (Blueprint $table) {
            $table->boolean('gate_sales')->default(false);
            $table->boolean('truck_deliveries')->default(true);
            $table->boolean('bagger_register')->default(false);
            $table->boolean('material_check')->default(false);
            $table->boolean('security_collections')->default(false);
            $table->boolean('day_close')->default(false);
            $table->foreignId('production_floor_location_id')
                ->nullable()
                ->constrained('inventories_locations')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('water_factory_company_settings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('production_floor_location_id');
            $table->dropColumn([
                'gate_sales',
                'truck_deliveries',
                'bagger_register',
                'material_check',
                'security_collections',
                'day_close',
            ]);
        });
    }
};
