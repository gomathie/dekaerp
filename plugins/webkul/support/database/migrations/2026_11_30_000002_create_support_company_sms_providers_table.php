<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** D16: a company's SMS provider uses vendor-neutral encrypted options. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_company_sms_providers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
            $table->string('provider', 40);
            // API keys and provider credentials are encrypted by the model cast.
            $table->text('options');
            $table->boolean('is_active')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('last_failed_at')->nullable();
            // Store only a safe code, never the provider's response or credentials.
            $table->string('last_failure', 100)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_company_sms_providers');
    }
};
