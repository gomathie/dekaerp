<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fleet plan B1, VB11 (user, 2026-12-05): which vehicles staff may book.
     * A vehicle entered by hand starts bookable; one brought in from a GPS
     * platform does not, because a GPS account also lists lorries and
     * generators that must never appear in a pool-car list. A manager ticks
     * the box per vehicle, and the sync never changes it.
     *
     * Existing vehicles with a GPS device came from the sync, so they start
     * not bookable. A query update: migrate runs with no user, and the
     * read-only guard refuses no-user model saves in a locked company.
     */
    public function up(): void
    {
        Schema::table('logistics_vehicles', function (Blueprint $table) {
            $table->boolean('is_bookable')->default(true)->after('is_active');
        });

        DB::table('logistics_vehicles')
            ->whereNotNull('telematics_device_ref')
            ->where('telematics_device_ref', '!=', '')
            ->update(['is_bookable' => false]);
    }

    public function down(): void
    {
        Schema::table('logistics_vehicles', function (Blueprint $table) {
            $table->dropColumn('is_bookable');
        });
    }
};
