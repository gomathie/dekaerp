<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who last confirmed a procedure still correct (plan 12 Task 7 review,
 * coordinator decision 2026-12-18): the read page says "Checked by X on
 * <date>". Set only by ProcedureChecks::markChecked(), never fillable.
 * Null for procedures checked before this column existed and when that
 * user is deleted; the date stays.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procedures_procedures', function (Blueprint $table) {
            $table->foreignId('checked_by_id')->nullable()->after('checked_at')->constrained('users')->nullOnDelete();
            $table->index(['checked_by_id']);
        });
    }

    public function down(): void
    {
        Schema::table('procedures_procedures', function (Blueprint $table) {
            $table->dropForeign(['checked_by_id']);
            $table->dropIndex(['checked_by_id']);
            $table->dropColumn('checked_by_id');
        });
    }
};
