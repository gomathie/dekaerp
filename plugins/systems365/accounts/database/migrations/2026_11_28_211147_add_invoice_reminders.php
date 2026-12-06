<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts_company_settings', function (Blueprint $table): void {
            // Opt-in flags must not inherit the default company's mail choices.
            $table->boolean('invoice_reminders_enabled')->default(false);
            $table->unsignedSmallInteger('invoice_reminder_days')->default(7);
            $table->foreignId('invoice_reminder_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('invoice_reminders_started_at')->nullable();
        });

        Schema::create('accounts_invoice_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('move_id')->constrained('accounts_account_moves')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 16);
            $table->date('due_date');
            $table->date('scheduled_on');
            $table->string('deduplication_key', 100);
            $table->string('status', 16)->default('pending')->index();
            $table->timestamp('attempted_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamps();
            // Concurrent schedulers and repeated clicks must share one delivery.
            $table->unique(['company_id', 'deduplication_key'], 'invoice_reminder_delivery_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts_invoice_reminders');
        Schema::table('accounts_company_settings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('invoice_reminder_user_id');
            $table->dropColumn(['invoice_reminders_enabled', 'invoice_reminder_days', 'invoice_reminders_started_at']);
        });
    }
};
