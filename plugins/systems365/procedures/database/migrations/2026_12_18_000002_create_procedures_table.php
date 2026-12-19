<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Procedures, their steps, tags and linked products (plan 12 Task 2,
 * D-SOP-3, D-SOP-5, D-SOP-6).
 *
 * Every row carries its company. A procedure takes its folder's company and
 * a step its procedure's (InheritsParentCompany on the models), and
 * ProcedureWriter sets both itself. Tags are unique per company, so two
 * companies with the same tag name keep two tags (HiTrace and TRACE365 work
 * in the same trade and must never share one).
 *
 * The columns read by later tasks live here so those tasks need no second
 * migration of this table: state and published_at (Task 4 publish),
 * search_text (Task 6, filled by the publisher), checked_at and
 * check_every_days (Task 7 checks).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procedures_procedures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            // Restrict: deleting a folder must never take its procedures (and
            // their history) with it; move or archive them first.
            $table->foreignId('folder_id')->constrained('procedures_folders')->restrictOnDelete();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->string('difficulty', 16)->default('easy');
            $table->unsignedInteger('minutes')->nullable();
            $table->text('tools')->nullable();
            $table->text('safety_note')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('check_every_days')->default(90);
            $table->timestamp('checked_at')->nullable();
            $table->string('state', 16)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->text('search_text')->nullable();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'state']);
            $table->index(['folder_id']);
            $table->index(['owner_id']);
            $table->index(['creator_id']);
        });

        Schema::create('procedures_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('procedure_id')->constrained('procedures_procedures')->cascadeOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->string('title');
            $table->text('body')->nullable();
            // Plain text shown with a Copy button (D-SOP-3); stored exactly as
            // typed, leading spaces included.
            $table->text('command')->nullable();
            $table->timestamps();

            $table->index(['procedure_id', 'sort']);
            $table->index(['company_id']);
        });

        Schema::create('procedures_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();

        });

        // Per company, like product and contact tags; never a global unique.
        // Without regard to case (review 2026-12-17): ProcedureWriter matches
        // tags on lower(name), so a case-sensitive key let "Hilux" and "hilux"
        // become two tags, and two editors adding one at once raced to a 500.
        // An expression index needs PostgreSQL (production and tests); other
        // drivers keep the plain per-company key.
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX procedures_tags_company_lower_name_unique ON procedures_tags (company_id, lower(name))');
        } else {
            Schema::table('procedures_tags', function (Blueprint $table) {
                $table->unique(['company_id', 'name']);
            });
        }

        Schema::create('procedures_procedure_tag', function (Blueprint $table) {
            $table->foreignId('procedure_id')->constrained('procedures_procedures')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('procedures_tags')->cascadeOnDelete();

            $table->primary(['procedure_id', 'tag_id']);
            $table->index(['tag_id']);
        });

        Schema::create('procedures_procedure_product', function (Blueprint $table) {
            $table->foreignId('procedure_id')->constrained('procedures_procedures')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products_products')->cascadeOnDelete();

            $table->primary(['procedure_id', 'product_id']);
            $table->index(['product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procedures_procedure_product');
        Schema::dropIfExists('procedures_procedure_tag');
        // Dropping the table drops its unique index (expression or plain).
        Schema::dropIfExists('procedures_tags');
        Schema::dropIfExists('procedures_steps');
        Schema::dropIfExists('procedures_procedures');
    }
};
