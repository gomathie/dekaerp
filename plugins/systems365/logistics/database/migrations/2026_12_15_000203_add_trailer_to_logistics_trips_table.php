<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * WP-22 (G9): an optional trailer hitched to the trip's vehicle. Its
     * capacity adds to the vehicle's in the capacity check. A trailer is a
     * Fleet vehicle whose type has is_trailer; removing it from the fleet
     * clears the link rather than the trip.
     */
    public function up(): void
    {
        Schema::table('logistics_trips', function (Blueprint $table) {
            $table->foreignId('trailer_id')
                ->nullable()
                ->constrained('logistics_vehicles')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('logistics_trips', function (Blueprint $table) {
            $table->dropConstrainedForeignId('trailer_id');
        });
    }
};
