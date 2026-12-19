<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotency keys of API writes (mobile app, 2026-12-19). A phone on a weak
 * network resends the same write; the key makes the second request answer
 * with the first record instead of writing twice. One table for every
 * endpoint, read and written only by Support\Services\IdempotentWrites.
 * Unique per company and scope, as the key is chosen by the client.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_api_idempotency_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('scope', 64);
            $table->string('idempotency_key', 255);
            $table->char('request_hash', 64);
            // No foreign key: the record belongs to whichever plugin owns the scope.
            $table->unsignedBigInteger('result_id')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'scope', 'idempotency_key'], 'support_api_idempotency_keys_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_api_idempotency_keys');
    }
};
