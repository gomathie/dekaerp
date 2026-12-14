<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fleet plan B5: when the late-return notice went out. The follow-up runs
 * every 15 minutes; without this mark a vehicle kept out for a day would
 * send ninety-six notices.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logistics_vehicle_bookings', function (Blueprint $table) {
            $table->timestamp('late_return_notified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('logistics_vehicle_bookings', function (Blueprint $table) {
            $table->dropColumn('late_return_notified_at');
        });
    }
};
