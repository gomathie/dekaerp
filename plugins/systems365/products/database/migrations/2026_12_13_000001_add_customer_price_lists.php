<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plan 09 PL-1 (UF-010, approved 2026-12-11): customer price lists.
 *
 * - Price lists get a kind (a percentage of every product's sale price, or a
 *   fixed price per product) and soft deletes for archiving.
 * - Per-product prices are rows of `products_price_rule_items` pointing at a
 *   price list. Upstream's rows point at `products_price_rules` and demand a
 *   product and a category; a list price needs neither a rule nor a
 *   category, so those three columns become nullable.
 * - `products_partner_price_lists` holds one list per customer per company
 *   (PL-D6): contacts can be shared across companies, and a list belongs to
 *   one company, so a column on the contact cannot hold it.
 *
 * Production had no price list, rule or rule item on 2026-12-11. Each step
 * still refuses rather than guesses when rows exist that it would break.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products_product_price_lists', function (Blueprint $table) {
            $table->string('kind')->default('per_item')->after('name');
            $table->decimal('percentage', 8, 4)->nullable()->after('kind');
            $table->softDeletes();
        });

        Schema::table('products_price_rule_items', function (Blueprint $table) {
            $table->foreignId('price_list_id')
                ->nullable()
                ->after('id')
                ->constrained('products_product_price_lists')
                ->cascadeOnDelete();

            $table->index(['price_list_id', 'product_id']);
        });

        foreach (['product_id', 'category_id', 'price_rule_id'] as $column) {
            DB::statement("ALTER TABLE products_price_rule_items ALTER COLUMN {$column} DROP NOT NULL");
        }

        Schema::create('products_partner_price_lists', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained('partners_partners')->cascadeOnDelete();
            $table->foreignId('price_list_id')->constrained('products_product_price_lists')->cascadeOnDelete();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->unique(['company_id', 'partner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products_partner_price_lists');

        $listRows = DB::table('products_price_rule_items')->whereNotNull('price_list_id')->count();

        if ($listRows > 0) {
            throw new RuntimeException("Refusing to roll back: {$listRows} price list rows would lose their list. Export or delete them first.");
        }

        foreach (['product_id', 'category_id', 'price_rule_id'] as $column) {
            $missing = DB::table('products_price_rule_items')->whereNull($column)->count();

            if ($missing > 0) {
                throw new RuntimeException("Refusing to roll back: {$missing} price rule items have no {$column}.");
            }

            DB::statement("ALTER TABLE products_price_rule_items ALTER COLUMN {$column} SET NOT NULL");
        }

        Schema::table('products_price_rule_items', function (Blueprint $table) {
            $table->dropIndex(['price_list_id', 'product_id']);
            $table->dropConstrainedForeignId('price_list_id');
        });

        Schema::table('products_product_price_lists', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['kind', 'percentage']);
        });
    }
};
