<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * GPS position history (Fleet plan T5), read by VB12 (movement with no booking
 * or trip). Kept 90 days (TelematicsPositions::RETENTION_DAYS) and then
 * pruned: positions say where people were, so they are not kept longer than
 * the warning needs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fleet_vehicle_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('logistics_vehicles')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed_kmh', 6, 1)->nullable();
            $table->timestamp('located_at');
            // VB12: the vehicle moved since its previous position and no
            // booking or trip covered that time. A warning, never a block.
            $table->boolean('without_cover')->default(false);
            $table->timestamp('created_at')->nullable();

            // The same fix read twice (a platform repeats the last position
            // while a vehicle is parked) is stored once.
            $table->unique(['vehicle_id', 'located_at']);
            $table->index(['company_id', 'without_cover', 'located_at']);
            $table->index('located_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fleet_vehicle_positions');
    }
};
