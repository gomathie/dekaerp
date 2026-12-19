<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * UF-044n (upstream #1865): the journal seeder stored colours as the numbers
 * "11" and "0". The journal edit form's colour picker accepts only #rrggbb,
 * so every journal copied from those rows could not be saved again.
 *
 * Clears any colour that is not #rrggbb, by query: a journal with no colour
 * is valid and simply shows none. Checked in PHP rather than with a database
 * regular expression so the same file runs on PostgreSQL and MySQL. No user
 * acts during a migration and only this display column changes, so the
 * read-only company guard is not involved.
 */
return new class extends Migration
{
    public function up(): void
    {
        $invalidIds = DB::table('accounts_journals')
            ->whereNotNull('color')
            ->pluck('color', 'id')
            ->reject(fn (mixed $color): bool => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $color) === 1)
            ->keys();

        foreach ($invalidIds->chunk(500) as $chunk) {
            DB::table('accounts_journals')->whereIn('id', $chunk->all())->update(['color' => null]);
        }
    }

    /**
     * The old values were never valid colours; there is nothing to restore.
     */
    public function down(): void {}
};
