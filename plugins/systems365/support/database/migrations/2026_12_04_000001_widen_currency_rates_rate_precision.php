<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2026-12-04 (CR-6 DRC check): a rate is units of the currency per unit of
 * the company currency, so a weak company currency gives tiny rates (a CDF
 * company's USD rate is about 0.00044). Six decimals kept only three
 * significant digits, an error of up to 1% on every conversion. Twelve keep
 * the precision for any currency in use.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('currency_rates', function (Blueprint $table): void {
            $table->decimal('rate', 24, 12)->default(1)->change();
        });
    }

    public function down(): void
    {
        Schema::table('currency_rates', function (Blueprint $table): void {
            $table->decimal('rate', 15, 6)->default(1.000000)->change();
        });
    }
};
