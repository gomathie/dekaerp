<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-company Fleet switch and GPS settings (F0, docs/planned/03-fleet-plan.md).
 *
 * Its own table, never the shared settings store: a company-aware settings
 * row falls back to the default company's values, which would switch Fleet on
 * for every company. Guarded with hasTable because Logistics' handover
 * migration may run this file first on a server where Fleet arrives through
 * Logistics.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fleet_company_settings')) {
            return;
        }

        Schema::create('fleet_company_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->timestamp('enabled_at')->nullable();
            $table->timestamp('disabled_at')->nullable();
            $table->foreignId('enabled_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('telematics_provider')->nullable();
            $table->string('telematics_server')->nullable();
            $table->text('telematics_username')->nullable();
            $table->text('telematics_password')->nullable();
            $table->json('telematics_options')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fleet_company_settings');
    }
};
