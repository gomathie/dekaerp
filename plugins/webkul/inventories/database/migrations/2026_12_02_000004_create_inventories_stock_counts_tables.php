<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock counts (I5, user decisions 2026-12-02, docs/planned/04-inventory-plan.md
 * I5-D1 to I5-D3).
 *
 * - inventories_stock_counts: a numbered count of one location and its
 *   sub-locations, with a counter, a state and who applied it. Kept after
 *   it is applied: it is the history auditors read.
 * - inventories_stock_count_lines: what stock said when the count started
 *   (expected) and what was counted. Each line takes its count's company.
 * - products_products: the product's ABC class (worked out from sales, or
 *   set by a manager) and when it was last counted, for cycle counts.
 * - inventories_company_settings: count frequency per class, per company
 *   (never CompanyAwareSettingsRepository: its default-company fallback
 *   would give every company one company's choice).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventories_stock_counts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('state', 16)->default('draft')->comment('draft, in_progress, submitted, applied, cancelled');
            $table->string('kind', 16)->default('manual')->comment('manual or cycle');
            $table->foreignId('location_id')->constrained('inventories_locations')->restrictOnDelete();
            $table->foreignId('counter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('scheduled_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'name']);
            $table->index(['company_id', 'state']);
        });

        Schema::create('inventories_stock_count_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_count_id')->constrained('inventories_stock_counts')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products_products')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('inventories_locations')->restrictOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('inventories_lots')->nullOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('inventories_packages')->nullOnDelete();
            $table->decimal('expected_quantity', 15, 4)->default(0);
            $table->decimal('counted_quantity', 15, 4)->nullable();
            $table->decimal('applied_difference', 15, 4)->nullable();
            $table->timestamp('counted_at')->nullable();
            $table->foreignId('counted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['stock_count_id', 'product_id']);
        });

        Schema::table('products_products', function (Blueprint $table) {
            $table->string('abc_class', 1)->nullable()->comment('A, B or C, for cycle counts');
            $table->boolean('abc_class_manual')->default(false)->comment('set by a manager; not recomputed');
            $table->timestamp('last_counted_at')->nullable();
        });

        Schema::table('inventories_company_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('count_days_a')->default(30);
            $table->unsignedSmallInteger('count_days_b')->default(90);
            $table->unsignedSmallInteger('count_days_c')->default(365);
            $table->timestamp('abc_classified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inventories_company_settings', function (Blueprint $table) {
            $table->dropColumn(['count_days_a', 'count_days_b', 'count_days_c', 'abc_classified_at']);
        });

        Schema::table('products_products', function (Blueprint $table) {
            $table->dropColumn(['abc_class', 'abc_class_manual', 'last_counted_at']);
        });

        Schema::dropIfExists('inventories_stock_count_lines');
        Schema::dropIfExists('inventories_stock_counts');
    }
};
