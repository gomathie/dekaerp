<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What our own tools built for an answer, shown above the text:
        // figure cards, steps linked to the person's own menu, tables and
        // charts (ToolContext::blocks()). Never written by the model. Null
        // on every earlier answer: nothing is drawn.
        Schema::table('assistant_messages', function (Blueprint $table) {
            $table->json('blocks')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assistant_messages', function (Blueprint $table) {
            $table->dropColumn('blocks');
        });
    }
};
