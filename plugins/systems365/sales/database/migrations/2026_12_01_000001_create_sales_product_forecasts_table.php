<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The company's own sales forecast per product and month (TRACE365 sales
     * sheet, user 2026-12-01: "add a field to type our own forecast"). Shown
     * on Sales by product beside the three-month average. One figure per
     * company, product and month, so saving again replaces it.
     */
    public function up(): void
    {
        Schema::create('sales_product_forecasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products_products')->cascadeOnDelete();
            $table->date('month');
            $table->decimal('quantity', 15, 4);
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'product_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_product_forecasts');
    }
};
