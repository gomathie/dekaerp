<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-company purchase switches (TRACE365, user 2026-11-30). Its own table,
 * not CompanyAwareSettingsRepository, whose default-company fallback would
 * turn one company's choice on for every company without a row.
 *
 * goods_received_on_confirm: whether "Goods received" starts ticked on
 * Confirm. True by default, which is how it shipped in v1.18.4.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchases_company_settings')) {
            return;
        }

        Schema::create('purchases_company_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
            $table->boolean('goods_received_on_confirm')->default(true)->comment('Goods received starts ticked on Confirm');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases_company_settings');
    }
};
