<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fleet plan B5: photos taken at pick-up and at return (state of the
 * vehicle, damage). Lists of storage paths written only by
 * VehicleBookingService, which checks each path's shape.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logistics_vehicle_bookings', function (Blueprint $table) {
            $table->json('photos_out')->nullable();
            $table->json('photos_in')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('logistics_vehicle_bookings', function (Blueprint $table) {
            $table->dropColumn(['photos_out', 'photos_in']);
        });
    }
};
