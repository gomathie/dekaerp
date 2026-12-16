<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Actual distance driven on a trip, from the GPS platform (Fleet plan T6,
 * Logistics D18: "planned and actual distance are stored separately, so fuel
 * and cost per km use actual figures when present"). Null means "not
 * measured by GPS", never 0 km.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('logistics_trips', 'actual_distance_km')) {
            return;
        }

        Schema::table('logistics_trips', function (Blueprint $table) {
            $table->decimal('actual_distance_km', 10, 1)->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('logistics_trips', 'actual_distance_km')) {
            Schema::table('logistics_trips', function (Blueprint $table) {
                $table->dropColumn('actual_distance_km');
            });
        }
    }
};
