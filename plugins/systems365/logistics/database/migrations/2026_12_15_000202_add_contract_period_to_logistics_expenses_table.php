<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fleet contracts posted as expenses (Logistics plan §6b O1).
 *
 * ContractPoster writes one expense per contract document and period. The
 * unique key is what makes that true when the daily run overlaps itself or
 * is retried: the insert of a second expense for the same period fails, and
 * the poster reads that as already posted. Ordinary expenses leave both
 * columns null, which the unique key ignores.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logistics_expenses', function (Blueprint $table) {
            $table->foreignId('document_id')
                ->nullable()
                ->constrained('logistics_documents')
                ->nullOnDelete();

            $table->date('contract_period_start')->nullable();

            $table->unique(['document_id', 'contract_period_start'], 'logistics_expenses_contract_period_unique');
        });
    }

    public function down(): void
    {
        Schema::table('logistics_expenses', function (Blueprint $table) {
            $table->dropUnique('logistics_expenses_contract_period_unique');
            $table->dropConstrainedForeignId('document_id');
            $table->dropColumn('contract_period_start');
        });
    }
};
