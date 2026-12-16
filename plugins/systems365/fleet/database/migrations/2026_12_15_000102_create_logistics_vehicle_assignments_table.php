<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who drove which vehicle and when, and who is planned to (Logistics plan
 * §6b O4, in WP-14). Written only by Fleet\Services\AssignmentLog: by hand
 * from the vehicle page, and by Logistics when a trip starts and completes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_vehicle_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->foreignId('vehicle_id')
                ->constrained('logistics_vehicles')
                ->cascadeOnDelete();

            $table->foreignId('driver_id')
                ->constrained('logistics_drivers')
                ->cascadeOnDelete();

            $table->timestamp('started_at');
            // Null: this is the open assignment (or a planned one not ended).
            $table->timestamp('ended_at')->nullable();
            // A future driver, not the person on the road yet.
            $table->boolean('is_planned')->default(false);
            // Set when a trip opened the row. No foreign key: trips are
            // Logistics', and Fleet is installed without it.
            $table->unsignedBigInteger('trip_id')->nullable();

            $table->foreignId('creator_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['vehicle_id', 'started_at']);
            $table->index(['driver_id', 'started_at']);
            $table->index('trip_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            // Backstop for AssignmentLog: one person on the road per vehicle,
            // so a fine or an incident has one answer to "who drove it".
            DB::statement('CREATE UNIQUE INDEX logistics_vehicle_assignments_one_open ON logistics_vehicle_assignments (vehicle_id) WHERE ended_at IS NULL AND is_planned = false');
            DB::statement('ALTER TABLE logistics_vehicle_assignments ADD CONSTRAINT logistics_vehicle_assignments_ends_after_start CHECK (ended_at IS NULL OR ended_at >= started_at)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_vehicle_assignments');
    }
};
