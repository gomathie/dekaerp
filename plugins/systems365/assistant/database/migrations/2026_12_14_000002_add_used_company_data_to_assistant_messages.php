<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Whether a figure tool (overdue invoices, late transfers, purchases
        // to receive) ran for this answer. Null on every earlier answer means
        // "not known", which is treated as yes: an answer that may hold one
        // company's figures never becomes a saved answer for everyone.
        Schema::table('assistant_messages', function (Blueprint $table) {
            $table->boolean('used_company_data')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assistant_messages', function (Blueprint $table) {
            $table->dropColumn('used_company_data');
        });
    }
};
