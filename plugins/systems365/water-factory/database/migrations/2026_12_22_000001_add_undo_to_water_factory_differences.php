<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan 13 (GF-9 follow-up): a wrong decision on a difference can be undone.
 * Undoing posts the mirror of the decision's entry and the opposite count,
 * then opens the difference again. These columns keep who undid the last
 * decision, when, why and the entry that took it back; the decision columns
 * are cleared so the next decision starts clean.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('water_factory_differences', function (Blueprint $table) {
            $table->foreignId('undone_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('undone_at')->nullable();
            $table->text('undo_reason')->nullable();
            $table->unsignedBigInteger('undo_move_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('water_factory_differences', function (Blueprint $table) {
            $table->dropConstrainedForeignId('undone_by_id');
            $table->dropColumn(['undone_at', 'undo_reason', 'undo_move_id']);
        });
    }
};
