<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What dispatch does with an expired vehicle or driver document (WP-14,
 * D17): warn and allow by default, refuse when the company chooses block.
 * No "off". The same shape as capacity_check and off_road_check, on this
 * table and never the shared settings store.
 *
 * The expiring window (document_alert_days) is Fleet's setting
 * (fleet_company_settings): documents live in Fleet, and a Fleet-only
 * company has no Logistics row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logistics_company_settings', function (Blueprint $table) {
            $table->string('document_check')->default('warn');
        });
    }

    public function down(): void
    {
        Schema::table('logistics_company_settings', function (Blueprint $table) {
            $table->dropColumn('document_check');
        });
    }
};
