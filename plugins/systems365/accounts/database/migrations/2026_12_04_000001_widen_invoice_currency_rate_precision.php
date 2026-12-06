<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2026-12-04 (CR-6 DRC check): with four decimals, a CDF company's USD
 * invoice stored its rate (about 0.00044) as 0.0000, and the invoice was
 * booked 1:1 (USD 100 as 100 CDF). Twelve decimals keep the rate for any
 * currency in use. Stored rates are not recomputed: posted entries keep
 * their own rate (D-CR-4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts_account_moves', function (Blueprint $table): void {
            $table->decimal('invoice_currency_rate', 24, 12)->nullable()->comment('Currency Rate')->change();
        });
    }

    public function down(): void
    {
        Schema::table('accounts_account_moves', function (Blueprint $table): void {
            $table->decimal('invoice_currency_rate', 15, 4)->nullable()->comment('Currency Rate')->change();
        });
    }
};
