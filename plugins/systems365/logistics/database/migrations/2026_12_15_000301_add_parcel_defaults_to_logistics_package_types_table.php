<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Parcel templates (WP-20, G7 and O8): a package type carries the size and
 * weight of one package, so a cargo line fills from it, and the most one
 * package may weigh, so a heavier line is flagged. All optional: existing
 * types keep working as plain names.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logistics_package_types', function (Blueprint $table) {
            $table->decimal('length_cm', 10, 2)->nullable()->after('code');
            $table->decimal('width_cm', 10, 2)->nullable()->after('length_cm');
            $table->decimal('height_cm', 10, 2)->nullable()->after('width_cm');
            $table->decimal('weight_kg', 12, 3)->nullable()->after('height_cm');
            $table->decimal('max_weight_kg', 12, 3)->nullable()->after('weight_kg');
        });
    }

    public function down(): void
    {
        Schema::table('logistics_package_types', function (Blueprint $table) {
            $table->dropColumn(['length_cm', 'width_cm', 'height_cm', 'weight_kg', 'max_weight_kg']);
        });
    }
};
