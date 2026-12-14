<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Figure cards our own tools counted for an answer (overdue invoices,
        // late transfers, purchases to receive), shown above the text. Null on
        // every earlier answer: no cards.
        Schema::table('assistant_messages', function (Blueprint $table) {
            $table->json('figures')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assistant_messages', function (Blueprint $table) {
            $table->dropColumn('figures');
        });
    }
};
