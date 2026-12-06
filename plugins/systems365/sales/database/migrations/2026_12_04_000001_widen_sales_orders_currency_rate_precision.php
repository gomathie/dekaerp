<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2026-12-04 (CR-6 DRC check): four decimals turned a weak company
 * currency's rate (a CDF company's USD rate is about 0.00044) into zero,
 * and every report that divides by it counted the order 1:1. Twelve
 * decimals, the same as invoices and the rate table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table): void {
            $table->decimal('currency_rate', 24, 12)->nullable()->default(0)->comment('Currency Rate')->change();
        });
    }

    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table): void {
            $table->decimal('currency_rate', 15, 4)->nullable()->default(0)->comment('Currency Rate')->change();
        });
    }
};
