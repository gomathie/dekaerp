<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rate cards (WP-19, G6, D19, O6): standard prices per company, by service
 * type, destination zone and a weight, volume or flat band, with validity
 * dates and an optional free-over threshold. No customer-specific cards
 * (D19). They price Logistics charges only; sales prices stay with
 * Products' PriceResolver (D1).
 *
 * company_id is required on every table: a card is always one company's,
 * never shared (CompanyScope would show a shared card to every client).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_rate_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // O6 destination conditions. All empty = everywhere.
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->string('zip_prefixes', 500)->nullable();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('logistics_rate_cards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('basis', 16)->default('weight');
            // Null: any service type. A card for the shipment's own type wins.
            $table->foreignId('service_type_id')->nullable()->constrained('logistics_service_types')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products_products')->nullOnDelete();
            $table->foreignId('currency_id')->constrained('currencies')->restrictOnDelete();
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->decimal('free_over_amount', 15, 4)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
        });

        Schema::create('logistics_rate_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rate_card_id')->constrained('logistics_rate_cards')->cascadeOnDelete();
            // Restrict: deleting a zone must not turn its prices into prices
            // for everywhere (a line with no zone matches every destination).
            $table->foreignId('rate_zone_id')->nullable()->constrained('logistics_rate_zones')->restrictOnDelete();
            $table->decimal('min_measure', 12, 3)->default(0);
            $table->decimal('max_measure', 12, 3)->nullable();
            $table->decimal('fixed_price', 15, 4)->default(0);
            $table->decimal('unit_price', 15, 4)->default(0);
            $table->unsignedInteger('sort')->default(0);
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_rate_lines');
        Schema::dropIfExists('logistics_rate_cards');
        Schema::dropIfExists('logistics_rate_zones');
    }
};
