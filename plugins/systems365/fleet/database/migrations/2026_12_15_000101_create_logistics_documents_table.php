<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Vehicle and driver documents (Logistics plan WP-14, built in Fleet after
 * F0): insurance, roadworthiness, permits, licences, medicals, and fleet
 * contracts (O1: a document with a recurring amount).
 *
 * Two foreign keys instead of the spec's morph pair: a real key per parent
 * keeps the delete cascade and the company check in the database, and no
 * class name is stored (the 2026-12-06 rebrand had to rewrite every stored
 * class name). Exactly one of the two is set (check constraint).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_documents', function (Blueprint $table) {
            $table->id();

            // Always the vehicle's or the driver's company (Document's saving
            // hook), never the session's.
            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->foreignId('vehicle_id')
                ->nullable()
                ->constrained('logistics_vehicles')
                ->cascadeOnDelete();

            $table->foreignId('driver_id')
                ->nullable()
                ->constrained('logistics_drivers')
                ->cascadeOnDelete();

            $table->string('type');
            $table->string('number')->nullable();
            $table->date('issued_at')->nullable();
            // Null: the paper does not expire, so it never warns or blocks.
            $table->date('expires_at')->nullable();
            $table->string('file_path')->nullable();
            $table->text('notes')->nullable();

            // O1 fleet contract. Null amount: not a contract.
            $table->decimal('recurring_amount', 15, 4)->nullable();
            $table->string('period')->nullable();
            $table->foreignId('currency_id')
                ->nullable()
                ->constrained('currencies')
                ->restrictOnDelete();
            // The first contract period not yet posted as an expense.
            $table->date('next_post_at')->nullable();

            $table->foreignId('creator_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'expires_at']);
            $table->index(['vehicle_id', 'type']);
            $table->index(['driver_id', 'type']);
            $table->index(['company_id', 'next_post_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE logistics_documents ADD CONSTRAINT logistics_documents_one_subject CHECK ((vehicle_id IS NULL) <> (driver_id IS NULL))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_documents');
    }
};
