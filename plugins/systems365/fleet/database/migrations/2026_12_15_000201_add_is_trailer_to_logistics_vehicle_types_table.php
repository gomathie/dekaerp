<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Logistics WP-22 (G9): a trailer is a vehicle whose type says so. It has
     * no engine and no driver of its own, so it is hitched to a trip as
     * extra capacity, never booked or dispatched alone. Every existing type
     * is a powered vehicle, hence the false default.
     */
    public function up(): void
    {
        Schema::table('logistics_vehicle_types', function (Blueprint $table) {
            $table->boolean('is_trailer')->default(false)->after('capacity_m3');
        });
    }

    public function down(): void
    {
        Schema::table('logistics_vehicle_types', function (Blueprint $table) {
            $table->dropColumn('is_trailer');
        });
    }
};
