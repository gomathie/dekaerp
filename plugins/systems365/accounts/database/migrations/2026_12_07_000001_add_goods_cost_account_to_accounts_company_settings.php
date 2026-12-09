<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts_company_settings', function (Blueprint $table): void {
            // The company's chosen cost-of-goods-sold account (user, 2026-12-07).
            // Empty keeps the rule it had: the first cost-of-sales account by code.
            $table->foreignId('goods_cost_account_id')->nullable()->constrained('accounts_accounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('accounts_company_settings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('goods_cost_account_id');
        });
    }
};
