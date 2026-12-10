<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per company. Not a Spatie settings group: that repository
        // falls back to the default company's values, which would switch the
        // assistant (and the sending of its figures) on for every company.
        Schema::create('assistant_company_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();

            $table->boolean('is_enabled')->default(false)->index();
            $table->timestamp('enabled_at')->nullable();
            $table->foreignId('enabled_by_id')->nullable()->constrained('users')->nullOnDelete();

            // The company's agreement to send its own figures to the AI
            // provider (AQ4). Who agreed and when is kept, never only a flag.
            $table->boolean('data_tools_enabled')->default(false);
            $table->timestamp('data_tools_agreed_at')->nullable();
            $table->foreignId('data_tools_agreed_by_id')->nullable()->constrained('users')->nullOnDelete();

            // Null: the platform default (config assistant.default_monthly_tokens).
            $table->unsignedBigInteger('monthly_token_budget')->nullable();

            $table->timestamps();
        });

        // One row: the platform kill switch (plan §4). Read on every question.
        Schema::create('assistant_platform_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_paused')->default(false);
            $table->timestamp('paused_at')->nullable();
            $table->foreignId('paused_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('assistant_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();

            $table->index(['company_id', 'user_id']);
        });

        Schema::create('assistant_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('assistant_conversations')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 16);
            $table->text('content');
            $table->json('sources')->nullable();
            $table->string('provider', 32)->nullable();
            $table->string('model', 100)->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->string('error_code', 64)->nullable();
            $table->boolean('helpful')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_messages');
        Schema::dropIfExists('assistant_conversations');
        Schema::dropIfExists('assistant_platform_settings');
        Schema::dropIfExists('assistant_company_settings');
    }
};
