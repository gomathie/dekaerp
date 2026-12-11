<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Off-the-road periods (Logistics plan WP-25, Fleet plan B1).
 *
 * A status flag on the vehicle could say whether it is off the road now, but
 * never what last month's availability was: that needs the periods. Named
 * logistics_* like the other fleet tables (F0 kept the names).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_vehicle_downtimes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('vehicle_id')
                ->constrained('logistics_vehicles')
                ->cascadeOnDelete();

            // Always the vehicle's company (InheritsParentCompany), never the
            // session's.
            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->timestamp('starts_at');
            // Null while the vehicle is still off the road.
            $table->timestamp('ends_at')->nullable();
            $table->string('reason')->default('repair');
            $table->text('notes')->nullable();

            $table->foreignId('creator_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('ended_by_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['company_id', 'starts_at']);
            $table->index(['vehicle_id', 'starts_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            // Backstops for VehicleDowntimeService: a double click must not
            // open two periods for one vehicle, and a period cannot end before
            // it started (it would count negative time off the road).
            DB::statement('CREATE UNIQUE INDEX logistics_vehicle_downtimes_one_open ON logistics_vehicle_downtimes (vehicle_id) WHERE ends_at IS NULL');
            DB::statement('ALTER TABLE logistics_vehicle_downtimes ADD CONSTRAINT logistics_vehicle_downtimes_ends_after_start CHECK (ends_at IS NULL OR ends_at >= starts_at)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_vehicle_downtimes');
    }
};
