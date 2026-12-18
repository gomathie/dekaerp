<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotency keys of expenses recorded through the API (mobile app,
 * 2026-12-18). A phone on a weak network resends the same expense; the key
 * makes the second request return the first expense instead of booking the
 * money twice. Unique per company, as the key is chosen by the client.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices_expense_api_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 255);
            $table->char('request_hash', 64);
            $table->foreignId('expense_id')->nullable()->constrained('accounts_expenses')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'idempotency_key'], 'invoices_expense_api_requests_key_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices_expense_api_requests');
    }
};
