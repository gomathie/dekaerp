<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per GPS sync run (Fleet plan T1/T5, D21: "each run is recorded with
 * counts and any error, without secrets"). Only a reason code and a safe
 * message are stored, never the platform's answer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fleet_telematics_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            // fleet (vehicles) or positions.
            $table->string('kind', 20);
            $table->string('provider', 30);
            // running, done or failed.
            $table->string('status', 20)->default('running');
            $table->json('counts')->nullable();
            $table->string('error_reason', 40)->nullable();
            $table->string('error_message', 255)->nullable();
            $table->foreignId('started_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'kind', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fleet_telematics_runs');
    }
};
