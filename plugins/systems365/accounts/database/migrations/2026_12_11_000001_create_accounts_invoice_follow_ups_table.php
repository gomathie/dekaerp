<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * IZ-5 (invoice parity plan, Zoho's Reminders menu): per invoice, whether automatic
 * reminders are stopped, and when the customer said they would pay. A table
 * of its own, keyed by the invoice, so no column is added to moves and the
 * API's move payloads cannot set these.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts_invoice_follow_ups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            // One row per invoice: a second row would give two answers.
            $table->foreignId('move_id')->unique()->constrained('accounts_account_moves')->cascadeOnDelete();
            $table->boolean('reminders_stopped')->default(false);
            $table->date('expected_payment_date')->nullable();
            $table->string('expected_payment_note', 255)->nullable();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'reminders_stopped']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts_invoice_follow_ups');
    }
};
