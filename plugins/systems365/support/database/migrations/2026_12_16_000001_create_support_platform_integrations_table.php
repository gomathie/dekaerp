<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DEKA-wide connections to outside services, set by a Super Admin on
 * Settings › Integrations (owner, 2026-12-16: "Geoapify should be able to
 * be added in superadmin side in integrations").
 *
 * One row per service (`name`), with its secrets encrypted with APP_KEY.
 * Not per company: a company's own keys stay on that company's settings
 * row. The repository is public, so a secret is never in code or config.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('support_platform_integrations')) {
            return;
        }

        Schema::create('support_platform_integrations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64)->unique()->comment('Service key, e.g. geoapify');
            $table->text('secrets')->nullable()->comment('Encrypted JSON, never shown back');
            $table->json('options')->nullable()->comment('Non-secret settings');
            $table->timestamp('tested_at')->nullable()->comment('Last passing connection test');
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_platform_integrations');
    }
};
