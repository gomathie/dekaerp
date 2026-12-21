<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan 13 GF-3: materials the office hands out per shift and takes back,
 * the bag check written when the bags come back, and the differences list.
 *
 * Issue and return rows are replay-safe per company and submission key, one
 * row per product of that call. A bag check is never edited; a correction is
 * a new row that points to the one it replaces. A difference stays open until
 * a manager decides it (GF-9).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('water_factory_shifts', function (Blueprint $table) {
            $table->decimal('packaging_waste', 16, 4)->default(0);
        });

        foreach (['water_factory_material_issues', 'water_factory_material_returns'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('shift_id')->constrained('water_factory_shifts')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products_products')->restrictOnDelete();
                $table->foreignId('lot_id')->nullable()->constrained('inventories_lots')->nullOnDelete();
                $table->decimal('quantity', 16, 4);
                $table->foreignId('operation_id')->nullable()->constrained('inventories_operations')->nullOnDelete();
                $table->foreignId('recorded_by_id')->nullable()->constrained('users')->nullOnDelete();

                if ($name === 'water_factory_material_issues') {
                    $table->foreignId('received_by_id')->nullable()->constrained('users')->nullOnDelete();
                }

                $table->string('submission_key');
                $table->timestamps();

                $table->unique(['company_id', 'submission_key', 'product_id', 'lot_id']);
                $table->index(['shift_id', 'product_id']);
            });
        }

        Schema::create('water_factory_bag_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('shift_id')->constrained('water_factory_shifts')->cascadeOnDelete();
            $table->decimal('issued', 16, 4);
            $table->decimal('finished', 16, 4);
            $table->decimal('waste', 16, 4);
            $table->decimal('expected_return', 16, 4);
            $table->decimal('actual_return', 16, 4);
            $table->decimal('variance', 16, 4);
            $table->foreignId('replaces_id')->nullable()->constrained('water_factory_bag_checks')->nullOnDelete();
            $table->foreignId('checked_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['shift_id', 'id']);
        });

        Schema::create('water_factory_differences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('kind');
            $table->string('source_type');
            $table->unsignedBigInteger('source_id');
            $table->foreignId('shift_id')->nullable()->constrained('water_factory_shifts')->nullOnDelete();
            $table->decimal('quantity', 16, 4)->nullable();
            $table->decimal('amount', 15, 4)->nullable();
            $table->foreignId('currency_id')->nullable()->constrained('currencies')->nullOnDelete();
            $table->string('state')->default('open');
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->foreignId('charged_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('account_move_id')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'state']);
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_factory_differences');
        Schema::dropIfExists('water_factory_bag_checks');
        Schema::dropIfExists('water_factory_material_returns');
        Schema::dropIfExists('water_factory_material_issues');

        Schema::table('water_factory_shifts', function (Blueprint $table) {
            $table->dropColumn('packaging_waste');
        });
    }
};
