<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sending a company's confirmed work to its other accounting system
     * (docs/planned/10-zoho-books-sync-plan.md; Zoho Books is the first).
     *
     * `sales_books_connections`: one row per company. The provider is a
     * column and everything provider-specific (tokens, data centre) sits in
     * an encrypted options bag, so a second provider needs no new column
     * (standing rule: never name a column after one vendor).
     *
     * `sales_books_sync_items`: the outbox. One row per company and record,
     * so several changes to a record before it is sent collapse into one
     * send, and a queue that delivers twice finds nothing left to do.
     */
    public function up(): void
    {
        Schema::create('sales_books_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
            $table->string('provider', 40);
            $table->text('options')->nullable();
            $table->string('organization_id', 64)->nullable();
            $table->string('organization_name')->nullable();
            $table->string('status', 20)->default('pending');
            $table->date('starts_on')->nullable();
            $table->foreignId('connected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paused_until')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('sales_books_sync_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('kind', 20);
            $table->unsignedBigInteger('record_id');
            $table->string('action', 10)->default('push');
            $table->string('status', 10)->default('waiting');
            $table->string('label')->nullable();
            $table->string('remote_state', 20)->nullable();
            $table->unsignedInteger('version')->default(0);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('reason', 500)->nullable();
            $table->timestamp('next_try_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'kind', 'record_id']);
            $table->index(['company_id', 'status', 'next_try_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_books_sync_items');
        Schema::dropIfExists('sales_books_connections');
    }
};
