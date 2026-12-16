<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One closeout per trip. A second submit with the same key returns the
 * stored row and posts nothing again (plan 13 WF-8).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_factory_closeouts', function (Blueprint $table): void {
            $table->id();
            $table->string('state', 16)->default('open');
            $table->string('submission_key', 64);
            $table->decimal('cash_collected', 16, 4)->default(0);
            $table->decimal('momo_verified', 16, 4)->default(0);
            $table->decimal('momo_pending', 16, 4)->default(0);
            $table->decimal('credit', 16, 4)->default(0);
            $table->decimal('counted_cash', 16, 4)->default(0);
            $table->decimal('shortage', 16, 4)->default(0);
            $table->json('collection_payment_ids')->nullable();
            $table->foreignId('trip_id')->constrained('logistics_trips')->cascadeOnDelete();
            $table->foreignId('handover_id')->nullable()->constrained('accounts_cash_handovers')->nullOnDelete();
            $table->foreignId('closed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'trip_id']);
            $table->unique(['company_id', 'submission_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_factory_closeouts');
    }
};
