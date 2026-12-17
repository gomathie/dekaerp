<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-company water factory switch (plan 11 WF-1).
 *
 * Its own table, never the shared settings store: a company-aware settings
 * row falls back to the default company's values, which would switch the
 * workspace on for every company.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_factory_company_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->timestamp('enabled_at')->nullable();
            $table->timestamp('disabled_at')->nullable();
            $table->foreignId('enabled_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_factory_company_settings');
    }
};
