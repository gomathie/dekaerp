<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2026-12-04 (CR-6 DRC check): six decimals kept only three significant
 * digits of a weak company currency's rate (a CDF company's USD rate is
 * about 0.00044). Twelve decimals, the same as invoices and the rate table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases_orders', function (Blueprint $table): void {
            $table->decimal('currency_rate', 24, 12)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('purchases_orders', function (Blueprint $table): void {
            $table->decimal('currency_rate', 15, 6)->default(0)->change();
        });
    }
};
