<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phones that may later receive alerts (mobile plan MA-A3, 2026-12-19).
     * Only a registry: nothing is sent yet.
     *
     * Every foreign key cascades on purpose. A phone stops being reachable
     * the moment its sign-in token is gone, whoever removed it: sign out, a
     * deactivated account or the API tokens page.
     */
    public function up(): void
    {
        Schema::create('security_user_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('access_token_id')->nullable()->constrained('personal_access_tokens')->cascadeOnDelete();
            $table->string('platform', 10);
            // The address itself is encrypted; the hash is what is unique.
            $table->char('token_hash', 64)->unique();
            $table->text('token');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_user_devices');
    }
};
