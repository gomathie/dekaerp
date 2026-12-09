<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Systems365\Support\Services\SequenceFormatUpgrade;

/**
 * The 2026_12_07_000001 upgrade recognised only SO-, PO-, MO- and SP- as the
 * software's own order counters. Installations made before commit
 * dcc6b2d9dc still had SO/ and PO/, and production's shared counters were
 * exactly those, so every company's orders stayed SO/00019 after v1.20.0.
 * SequenceFormatUpgrade now accepts both separators; this runs it again.
 * Sequences already moved no longer match, so only those rows change. A
 * read-only company is skipped and marked pending, as before.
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
