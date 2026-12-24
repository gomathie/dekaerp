<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per company for Procedures' own per-company facts (never the
 * default-company fallback settings store). default_spaces_at marks that the
 * company was given its default spaces once (DefaultSpaces), so a space it
 * deleted is not given back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procedures_company_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
            $table->timestamp('default_spaces_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procedures_company_settings');
    }
};
