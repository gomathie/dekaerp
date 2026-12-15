<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WP-16: customer tracking links. Only a SHA-256 hash of the token is
 * stored; the token itself travels only in the URL fragment the customer
 * receives, so it never reaches a request line or an access log (§0b).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_tracking_links', function (Blueprint $table) {
            $table->id();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->unsignedInteger('opened_count')->default(0);
            $table->timestamp('last_opened_at')->nullable();

            $table->foreignId('shipment_id')
                ->constrained('logistics_shipments')
                ->cascadeOnDelete();

            $table->foreignId('created_by_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_tracking_links');
    }
};
