<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Training tracks and reads (plan 14 Task 8, D-SOP-9).
 *
 * A track is an ordered list of a company's published procedures, assigned
 * to roles and/or people of that company. Items, assignees and reads carry
 * their parent's company (InheritsParentCompany), never the session's.
 * Only Procedure\Services\Training writes these rows.
 *
 * A read is stored against the version the person read, once per version
 * (unique user, procedure, version): confirming twice, or a double click,
 * adds nothing. "Ask everyone to read it again" on a later version makes
 * earlier reads stop counting without deleting them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procedures_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'name']);
            $table->index(['creator_id']);
        });

        Schema::create('procedures_track_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('track_id')->constrained('procedures_tracks')->cascadeOnDelete();
            $table->foreignId('procedure_id')->constrained('procedures_procedures')->cascadeOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['track_id', 'procedure_id']);
            $table->index(['procedure_id']);
            $table->index(['company_id']);
        });

        Schema::create('procedures_track_assignees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('track_id')->constrained('procedures_tracks')->cascadeOnDelete();
            $table->foreignId('role_id')->nullable()->constrained('roles')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['track_id', 'role_id']);
            $table->unique(['track_id', 'user_id']);
            $table->index(['role_id']);
            $table->index(['user_id']);
            $table->index(['company_id']);
        });

        // Exactly one of role or person per row: a row with neither would
        // assign nobody, with both it could not say which one it means.
        DB::statement('ALTER TABLE procedures_track_assignees ADD CONSTRAINT procedures_track_assignees_one_target CHECK ((role_id IS NULL) <> (user_id IS NULL))');

        Schema::create('procedures_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('procedure_id')->constrained('procedures_procedures')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->timestamp('read_at');
            $table->timestamps();

            $table->unique(['user_id', 'procedure_id', 'version_number']);
            $table->index(['company_id', 'procedure_id']);
            $table->index(['procedure_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procedures_reads');
        Schema::dropIfExists('procedures_track_assignees');
        Schema::dropIfExists('procedures_track_items');
        Schema::dropIfExists('procedures_tracks');
    }
};
