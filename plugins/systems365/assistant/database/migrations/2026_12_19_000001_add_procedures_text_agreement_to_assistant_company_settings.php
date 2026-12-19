<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The company's agreement to send the text of its published
        // procedures to the AI provider. Not data_tools_enabled: that one
        // promises "counts and totals, never names or notes", and companies
        // agreed to it before procedures existed. Off for everyone.
        Schema::table('assistant_company_settings', function (Blueprint $table) {
            $table->boolean('procedures_text_enabled')->default(false);
            $table->timestamp('procedures_text_agreed_at')->nullable();
            $table->foreignId('procedures_text_agreed_by_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assistant_company_settings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('procedures_text_agreed_by_id');
            $table->dropColumn(['procedures_text_enabled', 'procedures_text_agreed_at']);
        });
    }
};
