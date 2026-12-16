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
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_rate_zones');
    }
};
