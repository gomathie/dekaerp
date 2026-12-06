<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * UF-003 (2026-12-01): the column defaulted to "km", while the form, the
     * API and DistanceUnit only know "kilometer" and "meter", so every stored
     * unit was one the form could not show. Production held only "km" (10
     * rows, none with a distance; read-only audit 2026-12-01), which means
     * kilometer, so it is renamed and the default follows. Any other value
     * ("miles" from the old factory) is left alone: mapping it would change
     * the distance's meaning.
     *
     * ALTER ... SET DEFAULT, not ->change(): see AGENTS.md (PostgreSQL).
     */
    public function up(): void
    {
        if (! Schema::hasTable('employees_employees')) {
            return;
        }

        DB::table('employees_employees')
            ->where('distance_home_work_unit', 'km')
            ->update(['distance_home_work_unit' => 'kilometer']);

        DB::statement("ALTER TABLE employees_employees ALTER COLUMN distance_home_work_unit SET DEFAULT 'kilometer'");
    }

    /**
     * "km" and "kilometer" mean the same unit, so going back loses nothing.
     */
    public function down(): void
    {
        if (! Schema::hasTable('employees_employees')) {
            return;
        }

        DB::statement("ALTER TABLE employees_employees ALTER COLUMN distance_home_work_unit SET DEFAULT 'km'");

        DB::table('employees_employees')
            ->where('distance_home_work_unit', 'kilometer')
            ->update(['distance_home_work_unit' => 'km']);
    }
};
