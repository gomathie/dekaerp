<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Field notes (plan 14 Task 7, D-SOP-8): what a person learnt in the field
 * about one step of a procedure, for its editors to fold into the steps.
 *
 * Each note carries its procedure's company (InheritsParentCompany on the
 * model, never the session's). The step is optional and set null when the
 * draft drops that step, so a note survives an edit. The photo is only a
 * path in the shape ProcedureFiles writes on the private company disk.
 * Only FieldNotes writes a row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procedures_field_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('procedure_id')->constrained('procedures_procedures')->cascadeOnDelete();
            $table->foreignId('step_id')->nullable()->constrained('procedures_steps')->nullOnDelete();
            $table->text('body');
            $table->string('photo_path')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('state', 16)->default('open');
            $table->foreignId('handled_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'state']);
            $table->index(['procedure_id', 'state']);
            $table->index(['step_id']);
            $table->index(['author_id']);
            $table->index(['handled_by_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procedures_field_notes');
    }
};
