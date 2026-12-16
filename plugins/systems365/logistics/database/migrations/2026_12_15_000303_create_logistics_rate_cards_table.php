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
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_rate_cards');
    }
};
