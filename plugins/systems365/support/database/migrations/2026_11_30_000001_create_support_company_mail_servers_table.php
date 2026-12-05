<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A company's own outgoing mail server (D16, user 2026-11-11 and 2026-11-30).
 * One row per company; no row, or an inactive one, means the application's
 * mailer. Only `CompanyMailer` reads or writes it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_company_mail_servers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
            $table->boolean('is_active')->default(false);
            $table->string('host');
            $table->unsignedInteger('port')->default(587);
            $table->string('encryption', 8)->nullable();
            $table->string('username')->nullable();
            // Encrypted with APP_KEY by the model cast, never shown back.
            $table->text('password')->nullable();
            $table->string('from_address');
            $table->string('from_name')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('last_failed_at')->nullable();
            // A safe code only: transport errors can carry server replies.
            $table->string('last_failure', 100)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_company_mail_servers');
    }
};
