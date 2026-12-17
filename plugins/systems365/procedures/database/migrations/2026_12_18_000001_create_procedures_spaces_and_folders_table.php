<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spaces and their nested folders (plan 14, D-SOP-2: Space > Folder >
 * Procedure). Both are company rows; a folder always carries its space's
 * company (InheritsParentCompany on the model).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procedures_spaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('icon')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['company_id', 'sort']);
        });

        Schema::create('procedures_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('space_id')->constrained('procedures_spaces')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('procedures_folders')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['company_id']);
            $table->index(['space_id', 'parent_id', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procedures_folders');
        Schema::dropIfExists('procedures_spaces');
    }
};
