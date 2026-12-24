<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A company's own letterhead text for letters (HiTrace, user 2026-12-24:
 * "design the letterhead in a way that all the text on it can be edited").
 *
 * One row per company, and every column nullable: an empty value means "use
 * the company record", so a company that never opens the page prints exactly
 * as before. Not the CompanyAwareSettingsRepository store: that falls back to
 * the default company's values, which would print one client's letterhead on
 * another client's letters.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('support_company_letterheads')) {
            return;
        }

        Schema::create('support_company_letterheads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
            $table->string('company_name')->nullable();
            $table->string('tagline')->nullable();
            $table->text('address')->nullable()->comment('One line per address line');
            $table->string('phone', 100)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->text('registration')->nullable()->comment('Registration and tax numbers, one per line');
            $table->text('footer')->nullable();
            $table->string('accent_color', 7)->nullable()->comment('#rrggbb');
            $table->string('logo_position', 10)->nullable()->comment('left or center');
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_company_letterheads');
    }
};
