<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Step photos and procedure attachments (plan 14 Task 3, D-SOP-3, D-SOP-10).
 *
 * Each row carries its company, taken from its parent (InheritsParentCompany
 * on the models). Only the path is stored, in the exact shape
 * ProcedureFiles writes (a random name in our own folder, with our own
 * extension); the models refuse any other path. Deleting a row never
 * deletes the file: a published version (Task 4) may still show it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procedures_step_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('step_id')->constrained('procedures_steps')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->string('path');
            $table->string('caption')->nullable();
            $table->timestamps();

            $table->index(['step_id', 'sort']);
            $table->index(['company_id']);
        });

        Schema::create('procedures_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('procedure_id')->constrained('procedures_procedures')->cascadeOnDelete();
            $table->string('path');
            // The uploader's name, shown and used (sanitised) as the download
            // name only; never a path on disk.
            $table->string('original_name');
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('uploaded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['procedure_id']);
            $table->index(['company_id']);
            $table->index(['uploaded_by_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procedures_attachments');
        Schema::dropIfExists('procedures_step_photos');
    }
};
