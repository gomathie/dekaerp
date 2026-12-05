<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_messages_recipients', function (Blueprint $table) {
            $table->id();

            $table->foreignId('message_id')
                ->constrained('customer_messages_messages')
                ->cascadeOnDelete();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->cascadeOnDelete();

            $table->foreignId('partner_id')
                ->nullable()
                ->constrained('partners_partners')
                ->nullOnDelete();

            $table->string('channel');
            $table->string('address')->nullable();

            // pending, sent, failed or skipped
            $table->string('status')->default('pending')->index();

            // Why a row was skipped or failed, as a code. Never a provider
            // response: those can quote credentials or the message.
            $table->string('reason')->nullable();

            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            // A queue may deliver a step twice; each customer gets each
            // channel once.
            $table->unique(['message_id', 'partner_id', 'channel']);
            $table->index(['partner_id', 'company_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_messages_recipients');
    }
};
