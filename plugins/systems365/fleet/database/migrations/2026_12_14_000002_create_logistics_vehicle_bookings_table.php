<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Vehicle bookings (Fleet plan §4, B2). Named logistics_* like the other
 * fleet tables (F0 kept the names). The check-out and check-in columns are
 * created now so B4 adds behaviour, not a second migration.
 *
 * Overlap is refused by VehicleBookingService under a vehicle row lock, not
 * by an exclusion constraint, so MySQL installs keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_vehicle_bookings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            // Null while only a type was asked for; the approver picks one.
            $table->foreignId('vehicle_id')->nullable()->constrained('logistics_vehicles')->nullOnDelete();
            $table->foreignId('vehicle_type_id')->nullable()->constrained('logistics_vehicle_types')->nullOnDelete();
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees_employees')->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('logistics_drivers')->nullOnDelete();

            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('purpose');
            $table->text('reason');
            $table->string('destination')->nullable();
            $table->unsignedSmallInteger('passengers')->nullable();
            $table->boolean('needs_driver')->default(false);

            $table->string('state')->default('requested');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->boolean('self_approved')->default(false);

            $table->timestamp('checked_out_at')->nullable();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('odometer_out', 12, 1)->nullable();
            $table->unsignedTinyInteger('fuel_out')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('odometer_in', 12, 1)->nullable();
            $table->unsignedTinyInteger('fuel_in')->nullable();
            $table->boolean('damage_reported')->default(false);
            $table->text('return_note')->nullable();
            $table->unsignedBigInteger('maintenance_request_id')->nullable();

            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['vehicle_id', 'starts_at', 'ends_at']);
            $table->index(['company_id', 'state']);
            $table->index(['requester_id', 'starts_at']);
        });

        if (in_array(DB::getDriverName(), ['pgsql', 'mysql', 'mariadb'], true)) {
            // A booking that ends before it starts would never clash with
            // anything and would count negative time.
            DB::statement('ALTER TABLE logistics_vehicle_bookings ADD CONSTRAINT logistics_vehicle_bookings_ends_after_start CHECK (ends_at > starts_at)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_vehicle_bookings');
    }
};
