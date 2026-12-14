<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-company booking rules (VB2, VB6, VB7). On Fleet's own settings row,
 * never the shared settings store: its default-company fallback would give
 * one company's rules to every company without a row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fleet_company_settings', function (Blueprint $table) {
            // VB2: null means every booking waits for an approver; a number
            // approves at once a booking of at most that many hours.
            $table->unsignedSmallInteger('booking_auto_approve_hours')->nullable();
            $table->unsignedSmallInteger('booking_max_hours')->nullable();
            // VB6: a booking not picked up this long after its start is a no-show.
            $table->unsignedSmallInteger('booking_no_show_minutes')->default(60);
            // VB7: SMS only with the company's own provider, and only when on.
            $table->boolean('booking_sms')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('fleet_company_settings', function (Blueprint $table) {
            $table->dropColumn(['booking_auto_approve_hours', 'booking_max_hours', 'booking_no_show_minutes', 'booking_sms']);
        });
    }
};
