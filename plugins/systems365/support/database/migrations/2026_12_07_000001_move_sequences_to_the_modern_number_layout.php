<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Systems365\Support\Services\SequenceFormatUpgrade;

/**
 * Owner decision, 2026-12-07: document numbers become INV-260412 (letters,
 * two-digit year, counter) for every company. New sequences get that layout
 * from the code; this moves the sequences companies already have. Every
 * rule, including which sequences count as customised and are left alone,
 * is in SequenceFormatUpgrade. A read-only company is skipped and logged,
 * and can be done later with convertCompany(). Safe to run again.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sequences')) {
            return;
        }

        app(SequenceFormatUpgrade::class)->run();
    }

    public function down(): void
    {
        // Numbers in the new layout may already be on documents; putting
        // the old layout back would not bring those back.
    }
};
