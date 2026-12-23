<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Letters and their templates (HiTrace, user 2026-12-22: letterheads and
 * official documents typed in DEKA, for Company Admins and roles given the
 * right). One table: a template is a row with is_template and no number.
 *
 * The number is unique per company (LTR-260001 restarts each year, and two
 * companies both have LTR-260001), so the key is (company_id, number).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('support_letters')) {
            return;
        }

        Schema::create('support_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->boolean('is_template')->default(false);
            $table->string('type', 32)->comment('letter, confirmation, agreement, waybill');
            $table->string('number', 64)->nullable()->comment('Letters only, e.g. LTR-260001');
            $table->string('subject')->comment('Template name for a template');
            $table->string('recipient_name')->nullable();
            $table->text('recipient_address')->nullable();
            $table->date('letter_date')->nullable();
            $table->text('body')->nullable()->comment('Plain text; printed escaped with line breaks');
            $table->foreignId('template_id')->nullable()->constrained('support_letters')->nullOnDelete();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'number']);
            $table->index(['company_id', 'is_template']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_letters');
    }
};
