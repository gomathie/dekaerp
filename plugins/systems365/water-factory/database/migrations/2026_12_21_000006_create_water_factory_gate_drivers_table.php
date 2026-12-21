<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan 13 GF-5b (D-GF-15): a gate driver is a known person, not only a
 * typed name, so his visits, loads and the money he carries add up to one
 * driver. A driver who is also a company Fleet driver is linked to it. The
 * typed name on older sales and loads stays.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_factory_gate_drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('partners_partners')->nullOnDelete();
            $table->foreignId('fleet_driver_id')->nullable()->constrained('logistics_drivers')->nullOnDelete();
            $table->string('last_vehicle_registration', 50)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'name']);
        });

        foreach (['water_factory_gate_sales', 'water_factory_gate_loads'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('gate_driver_id')->nullable()->after('customer_id')->constrained('water_factory_gate_drivers')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['water_factory_gate_loads', 'water_factory_gate_sales'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('gate_driver_id');
            });
        }

        Schema::dropIfExists('water_factory_gate_drivers');
    }
};
