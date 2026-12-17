<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How many days before a document expires it shows as expiring (WP-14).
 *
 * On Fleet's own settings row, not logistics_company_settings as the WP-14
 * spec said: documents are Fleet's (Fleet plan §2), and a Fleet-only company
 * (an NGO) has no Logistics settings row. Never the shared settings store.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fleet_company_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('document_alert_days')->default(30);
        });
    }

    public function down(): void
    {
        Schema::table('fleet_company_settings', function (Blueprint $table) {
            $table->dropColumn('document_alert_days');
        });
    }
};
