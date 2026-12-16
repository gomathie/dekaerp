<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stop quantities for a loaded delivery (plan 13 WF-7), van stock locations
 * without touching Fleet files (A-WF-14), and duplicate-safe driver
 * submissions (WF-12).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_trip_loads', function (Blueprint $table): void {
            $table->id();
            $table->string('submission_key', 64);
            $table->timestamp('loaded_at')->nullable();
            $table->foreignId('trip_id')->constrained('logistics_trips')->cascadeOnDelete();
            $table->foreignId('loaded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'submission_key']);
            $table->unique(['company_id', 'trip_id']);
        });

        Schema::create('logistics_stop_lines', function (Blueprint $table): void {
            $table->id();
            $table->decimal('loaded_qty', 16, 4);
            $table->decimal('delivered_qty', 16, 4)->default(0);
            $table->decimal('short_qty', 16, 4)->default(0);
            $table->decimal('damaged_qty', 16, 4)->default(0);
            $table->decimal('returned_qty', 16, 4)->default(0);
            $table->foreignId('stop_id')->constrained('logistics_stops')->cascadeOnDelete();
            $table->foreignId('shipment_id')->constrained('logistics_shipments')->cascadeOnDelete();
            $table->foreignId('trip_id')->nullable()->constrained('logistics_trips')->nullOnDelete();
            // Inventories is optional for Logistics, so these ids are stored
            // without foreign keys. The loading service checks the company.
            $table->unsignedBigInteger('operation_id');
            $table->unsignedBigInteger('move_id');
            $table->unsignedBigInteger('move_line_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('lot_id')->nullable();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['stop_id', 'operation_id']);
        });

        Schema::create('logistics_vehicle_locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('logistics_vehicles')->cascadeOnDelete();
            $table->unsignedBigInteger('location_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'vehicle_id']);
        });

        Schema::create('logistics_van_sale_links', function (Blueprint $table): void {
            $table->id();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('trip_id')->constrained('logistics_trips')->cascadeOnDelete();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('logistics_offline_submissions', function (Blueprint $table): void {
            $table->id();
            $table->string('client_id', 64);
            $table->string('kind', 32);
            $table->string('payload_hash', 64);
            $table->json('result')->nullable();
            $table->string('state', 16)->default('accepted');
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_offline_submissions');
        Schema::dropIfExists('logistics_van_sale_links');
        Schema::dropIfExists('logistics_vehicle_locations');
        Schema::dropIfExists('logistics_stop_lines');
        Schema::dropIfExists('logistics_trip_loads');
    }
};
