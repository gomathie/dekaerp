<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fuel and service log (Logistics plan WP-15 and §6b O2), with the odometer
 * reading each entry carries (O3).
 *
 * expense_id and trip_id point at Logistics tables and have no foreign key:
 * Fleet is sold on its own, and a Fleet-only company has neither table.
 * Logistics fills expense_id when it books the entry as an expense.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_fuel_entries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->foreignId('vehicle_id')
                ->constrained('logistics_vehicles')
                ->cascadeOnDelete();

            $table->foreignId('driver_id')
                ->nullable()
                ->constrained('logistics_drivers')
                ->nullOnDelete();

            $table->unsignedBigInteger('trip_id')->nullable();

            $table->timestamp('filled_at');
            $table->string('fuel_type')->default('diesel');
            $table->decimal('litres', 10, 2);
            $table->decimal('amount', 15, 4);
            $table->foreignId('currency_id')
                ->nullable()
                ->constrained('currencies')
                ->restrictOnDelete();
            $table->decimal('odometer', 10, 1)->nullable();
            $table->string('station')->nullable();
            $table->string('receipt_path')->nullable();
            $table->text('notes')->nullable();

            $table->unsignedBigInteger('expense_id')->nullable();

            $table->foreignId('creator_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['vehicle_id', 'filled_at']);
            $table->index(['company_id', 'filled_at']);
            $table->index('trip_id');
        });

        Schema::create('logistics_service_entries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->foreignId('vehicle_id')
                ->constrained('logistics_vehicles')
                ->cascadeOnDelete();

            // The garage or workshop (a contact of the company).
            $table->foreignId('vendor_id')
                ->nullable()
                ->constrained('partners_partners')
                ->nullOnDelete();

            $table->date('serviced_at');
            $table->string('description');
            $table->decimal('amount', 15, 4);
            $table->foreignId('currency_id')
                ->nullable()
                ->constrained('currencies')
                ->restrictOnDelete();
            $table->decimal('odometer', 10, 1)->nullable();
            $table->string('receipt_path')->nullable();
            $table->text('notes')->nullable();

            $table->unsignedBigInteger('expense_id')->nullable();

            $table->foreignId('creator_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['vehicle_id', 'serviced_at']);
            $table->index(['company_id', 'serviced_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_service_entries');
        Schema::dropIfExists('logistics_fuel_entries');
    }
};
