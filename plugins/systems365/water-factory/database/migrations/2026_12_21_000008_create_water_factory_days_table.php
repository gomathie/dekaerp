<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan 13 GF-8: the factory day. One row per company and date, written when
 * the day is closed with the floor count. Closing books nothing to stock
 * (production was booked by each shift, loads by each delivery); the count
 * is the next day's opening and a gap goes on the differences list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_factory_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->date('business_date');
            $table->foreignId('product_id')->nullable()->constrained('products_products')->nullOnDelete();
            $table->string('state')->default('closed');
            $table->decimal('opening', 16, 4)->default(0);
            $table->decimal('produced', 16, 4)->default(0);
            $table->decimal('loaded_gate', 16, 4)->default(0);
            $table->decimal('loaded_trucks', 16, 4)->default(0);
            $table->decimal('expected', 16, 4)->default(0);
            $table->decimal('floor_count', 16, 4);
            $table->decimal('variance', 16, 4)->default(0);
            $table->foreignId('difference_id')->nullable()->constrained('water_factory_differences')->nullOnDelete();
            $table->foreignId('closed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'business_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_factory_days');
    }
};
