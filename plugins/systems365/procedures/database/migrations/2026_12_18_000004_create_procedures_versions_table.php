<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Published versions of a procedure (plan 14 Task 4, D-SOP-4).
 *
 * Each publish writes one immutable row: a JSON snapshot of the header,
 * steps, tags, product ids and photo paths. Restore copies a snapshot into
 * the draft and never edits a version. The row carries its procedure's
 * company (InheritsParentCompany on the model), like every Procedures row.
 *
 * unique(procedure_id, number) is the backstop for a double publish: the
 * Publisher numbers under a row lock, and if two publishes ever got past it
 * the second insert is refused instead of making two versions 1.
 *
 * procedure_id has no ON DELETE action (NO ACTION, checked at the end of the
 * statement): a procedure with versions is archived, never hard-deleted
 * (D-SOP-14), so deleting one directly fails, while deleting a whole company
 * still cascades through both foreign keys in one statement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procedures_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('procedure_id')->constrained('procedures_procedures');
            $table->unsignedInteger('number');
            $table->jsonb('snapshot');
            $table->foreignId('published_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at');
            $table->text('note')->nullable();
            // D-SOP-9 (Task 8): reads of earlier versions stop counting.
            $table->boolean('asks_reread')->default(false);
            $table->timestamps();

            $table->unique(['procedure_id', 'number']);
            $table->index(['company_id']);
            $table->index(['published_by_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procedures_versions');
    }
};
