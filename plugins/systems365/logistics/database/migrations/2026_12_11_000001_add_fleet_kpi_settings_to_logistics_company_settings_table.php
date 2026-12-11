<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fleet utilisation settings, per company (WP-25):
 *
 *  - working_days_per_week and working_hours_per_day: the time a vehicle
 *    could work, against which productive time is measured (K4: 6 x 10).
 *  - off_road_check: whether dispatch warns about (default) or refuses a
 *    vehicle that is off the road (K3), like capacity_check.
 *
 * On this table, never the shared settings store: a company-aware settings
 * row falls back to the default company's values.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logistics_company_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('working_days_per_week')->default(6);
            $table->decimal('working_hours_per_day', 4, 2)->default(10);
            $table->string('off_road_check')->default('warn');
        });
    }

    public function down(): void
    {
        Schema::table('logistics_company_settings', function (Blueprint $table) {
            $table->dropColumn(['working_days_per_week', 'working_hours_per_day', 'off_road_check']);
        });
    }
};
