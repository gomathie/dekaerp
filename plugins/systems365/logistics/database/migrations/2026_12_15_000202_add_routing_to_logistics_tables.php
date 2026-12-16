<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * WP-18 (G5, D18): stop order with a per-stop lock, and the planned
     * distance and duration of a trip.
     *
     * "Planned" on purpose: the distance actually driven comes from the GPS
     * platform (D18's third source) into a column of its own, so fuel and
     * cost per km can prefer the actual figure without losing the plan.
     *
     * The routing provider is a name plus an options bag (D18, vendor
     * agnostic), per company. "manual" means distances are typed by hand.
     */
    public function up(): void
    {
        Schema::table('logistics_stops', function (Blueprint $table) {
            $table->boolean('is_locked')->default(false);
            $table->decimal('distance_km', 10, 2)->nullable();
        });

        Schema::table('logistics_trips', function (Blueprint $table) {
            $table->decimal('planned_distance_km', 10, 2)->nullable();
            $table->unsignedInteger('planned_duration_minutes')->nullable();
            $table->string('routing_source')->nullable();
        });

        Schema::table('logistics_company_settings', function (Blueprint $table) {
            $table->string('routing_provider')->default('manual');
            $table->json('routing_options')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('logistics_company_settings', function (Blueprint $table) {
            $table->dropColumn(['routing_provider', 'routing_options']);
        });

        Schema::table('logistics_trips', function (Blueprint $table) {
            $table->dropColumn(['planned_distance_km', 'planned_duration_minutes', 'routing_source']);
        });

        Schema::table('logistics_stops', function (Blueprint $table) {
            $table->dropColumn(['is_locked', 'distance_km']);
        });
    }
};
