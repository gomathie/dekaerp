<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Delivery collections (plan 13 WF-8). Pending Mobile Money stays a draft
 * payment, so it does not reduce the receivable until a cashier verifies it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts_account_payments', function (Blueprint $table): void {
            $table->string('verification_state', 16)->nullable();
            $table->foreignId('verified_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('idempotency_key', 64)->nullable();
            $table->foreignId('pending_move_id')->nullable()->constrained('accounts_account_moves')->nullOnDelete();
        });

        DB::statement('CREATE UNIQUE INDEX accounts_payments_company_idempotency ON accounts_account_payments (company_id, idempotency_key) WHERE idempotency_key IS NOT NULL');
        // A verified reference is used once per company. A cancelled row is
        // left out: verifying cancels the pending draft, which keeps its
        // reference beside the posted payment (review 2026-12-17).
        DB::statement("CREATE UNIQUE INDEX accounts_payments_company_verified_momo ON accounts_account_payments (company_id, memo) WHERE verification_state = 'verified' AND memo IS NOT NULL AND state <> 'canceled'");

        Schema::create('accounts_cash_handovers', function (Blueprint $table): void {
            $table->id();
            $table->decimal('expected_cash', 16, 4);
            $table->decimal('counted_cash', 16, 4);
            $table->decimal('difference', 16, 4);
            $table->string('idempotency_key', 64);
            // Accounts can be installed without Fleet, so the driver and trip
            // ids are stored without foreign keys. The handover service checks
            // the company.
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('trip_id')->nullable();
            $table->foreignId('from_journal_id')->constrained('accounts_journals')->restrictOnDelete();
            $table->foreignId('to_journal_id')->constrained('accounts_journals')->restrictOnDelete();
            $table->foreignId('transfer_move_id')->nullable()->constrained('accounts_account_moves')->nullOnDelete();
            $table->foreignId('shortage_move_id')->nullable()->constrained('accounts_account_moves')->nullOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts_cash_handovers');

        DB::statement('DROP INDEX IF EXISTS accounts_payments_company_verified_momo');
        DB::statement('DROP INDEX IF EXISTS accounts_payments_company_idempotency');

        Schema::table('accounts_account_payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pending_move_id');
            $table->dropConstrainedForeignId('verified_by_id');
            $table->dropColumn(['verification_state', 'verified_at', 'idempotency_key']);
        });
    }
};
