<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * WP-17 (G4, O7): shipments made from Inventory delivery operations, and
     * trips loaded at a dock in a stated order.
     *
     * inventory_operation_id carries no foreign key on purpose: Logistics
     * does not depend on Inventory, and a server without Inventory has no
     * inventories_operations table to point at. It is unique, so one
     * delivery becomes at most one shipment, also when two dispatchers press
     * the button at the same moment.
     */
    public function up(): void
    {
        Schema::table('logistics_shipments', function (Blueprint $table) {
            $table->unsignedBigInteger('inventory_operation_id')->nullable()->unique();
        });

        Schema::table('logistics_trips', function (Blueprint $table) {
            $table->string('loading_dock')->nullable();
        });

        Schema::table('logistics_trip_shipments', function (Blueprint $table) {
            $table->unsignedInteger('loading_sequence')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('logistics_trip_shipments', function (Blueprint $table) {
            $table->dropColumn('loading_sequence');
        });

        Schema::table('logistics_trips', function (Blueprint $table) {
            $table->dropColumn('loading_dock');
        });

        Schema::table('logistics_shipments', function (Blueprint $table) {
            $table->dropUnique(['inventory_operation_id']);
            $table->dropColumn('inventory_operation_id');
        });
    }
};
