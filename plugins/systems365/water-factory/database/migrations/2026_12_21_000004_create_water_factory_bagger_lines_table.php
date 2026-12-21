<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan 13 GF-4: the shift's bagger register, one line per bagger and shift.
 *
 * finished = assigned - unused returned, stored so reports and pay read one
 * number. Exchanged spoiled bags are information only: the shift's waste
 * count is the one used, so a spoiled bag is never counted twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_factory_bagger_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('shift_id')->constrained('water_factory_shifts')->cascadeOnDelete();
            $table->foreignId('bagger_id')->constrained('water_factory_baggers')->restrictOnDelete();
            $table->unsignedInteger('assigned');
            $table->unsignedInteger('unused_returned')->default(0);
            $table->unsignedInteger('finished');
            $table->unsignedInteger('exchanged')->nullable();
            $table->foreignId('recorded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['shift_id', 'bagger_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_factory_bagger_lines');
    }
};
