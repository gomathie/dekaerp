<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * IZ-8 (invoice parity plan, Zoho's "Share Invoice Link"): a link that opens one invoice
 * without signing in, for customers reached on WhatsApp rather than email.
 *
 * Only a SHA-256 hash of the token is stored: the link is a credential, and a
 * database read (backup, support query, leak) must not hand out working
 * links. A link is never deleted, only revoked, so who made it and how often
 * it was opened stay on record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts_invoice_share_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('move_id')->constrained('accounts_account_moves')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('revoked_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('opened_count')->default(0);
            $table->timestamp('last_opened_at')->nullable();
            $table->timestamps();

            $table->index(['move_id', 'revoked_at', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts_invoice_share_links');
    }
};
