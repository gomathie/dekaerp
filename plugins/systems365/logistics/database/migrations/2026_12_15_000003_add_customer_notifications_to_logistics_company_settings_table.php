<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WP-16: whether a company tells its customers, by email and by SMS, when a
 * shipment is on its way, out for delivery, delivered or could not be
 * delivered. Both off: a company's customers start receiving messages only
 * when the company decides so.
 *
 * On this table, never the shared settings store: a company-aware settings
 * row falls back to the default company's values, and one company's choice
 * would message another company's customers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logistics_company_settings', function (Blueprint $table) {
            $table->boolean('notify_customer_email')->default(false);
            $table->boolean('notify_customer_sms')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('logistics_company_settings', function (Blueprint $table) {
            $table->dropColumn(['notify_customer_email', 'notify_customer_sms']);
        });
    }
};
