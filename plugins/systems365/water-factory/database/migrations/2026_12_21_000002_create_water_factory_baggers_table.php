<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan 13 GF-2: the factory's baggers (D-GF-2). People the admin adds and
 * removes; they need no login, the operator records for them. Removing one
 * is a soft delete, so the register lines that name them keep their name.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_factory_baggers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 50)->nullable();
            $table->string('pay_basis', 20)->default('fixed');
            $table->decimal('rate_per_bag', 15, 4)->nullable();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_factory_baggers');
    }
};
