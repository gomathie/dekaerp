<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rebrand R3 (docs/planned/02-rebrand-namespace-plan.md §4a, RB-D7): the code
 * moved from the Webkul\ namespace to Systems365\, and no morph map is used,
 * so these columns store full class names. Left behind, chatter history,
 * followers, sequences, notifications, roles, favourites, exports and the
 * Zoho import's known-id records would point at classes that no longer exist
 * (the fallback alias in support's legacy-namespace.php only softens that).
 * The list is the production inventory of 2026-12-05 (every text and JSON
 * column scanned). Query-builder updates: no model events, so the read-only
 * company guard is not involved and no tenant row is otherwise changed.
 */
return new class extends Migration
{
    /**
     * @var list<array{0: string, 1: string}>
     */
    private const COLUMNS = [
        ['chatter_messages', 'messageable_type'],
        ['chatter_messages', 'causer_type'],
        ['chatter_followers', 'followable_type'],
        ['sequences', 'scope_type'],
        ['notifications', 'notifiable_type'],
        ['notifications', 'type'],
        ['model_has_roles', 'model_type'],
        ['model_has_permissions', 'model_type'],
        ['table_view_favorites', 'filterable_type'],
        ['sales_zoho_import_records', 'record_type'],
        ['exports', 'exporter'],
        ['imports', 'importer'],
    ];

    public function up(): void
    {
        $this->rewrite('Webkul\\', 'Systems365\\');
    }

    public function down(): void
    {
        $this->rewrite('Systems365\\', 'Webkul\\');
    }

    /**
     * The aureuserp/nativephp-remote package in vendor keeps its own
     * Webkul\NativephpRemote namespace: a stored name of one of its classes
     * is still correct and must not be rewritten.
     */
    private const VENDOR_PREFIX = 'Webkul\\NativephpRemote\\';

    private function rewrite(string $from, string $to): void
    {
        $length = strlen($from);

        foreach (self::COLUMNS as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            DB::table($table)
                ->whereRaw('LEFT('.$column.', ?) = ?', [$length, $from])
                ->whereRaw('LEFT('.$column.', ?) <> ?', [strlen(self::VENDOR_PREFIX), self::VENDOR_PREFIX])
                ->update([$column => DB::raw('CONCAT('.DB::getPdo()->quote($to).', SUBSTRING('.$column.', '.($length + 1).'))')]);
        }
    }
};
