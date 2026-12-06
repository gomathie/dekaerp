<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per company, off by default. Not a Spatie settings group:
        // that repository falls back to the default company's values, which
        // would switch messaging on for every company at once.
        Schema::create('customer_messages_company_settings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->unique()
                ->constrained('companies')
                ->cascadeOnDelete();

            $table->boolean('is_enabled')->default(false)->index();
            $table->timestamp('enabled_at')->nullable();
            $table->timestamp('disabled_at')->nullable();

            $table->foreignId('enabled_by_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Added to every SMS, e.g. how to stop messages. SMS sent through
            // a sender ID cannot receive a "STOP" reply.
            $table->string('sms_footer', 120)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_messages_company_settings');
    }
};
