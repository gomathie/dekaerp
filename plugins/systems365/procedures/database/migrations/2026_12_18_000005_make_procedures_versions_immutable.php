<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The database backstop for immutable procedure versions (plan 14 Task 4,
 * D-SOP-4; review of 666b2165c). The Version model's hooks refuse updates
 * and deletes, but a query-builder write skips model events; this trigger
 * refuses it too.
 *
 * Allowed, because the database itself makes them:
 * - an UPDATE that only clears published_by_id: the users foreign key is
 *   ON DELETE SET NULL, so deleting a user must still work;
 * - a DELETE fired by a foreign-key cascade (a company deleted). A cascade
 *   runs inside the foreign key's own trigger, so pg_trigger_depth() is 2
 *   or more there, and exactly 1 for a DELETE sent directly (checked
 *   against PostgreSQL 17 on 2026-12-18). A direct DELETE is refused.
 *
 * PostgreSQL only (production and tests); other drivers rely on the model.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        // migrate:fresh drops tables without running down(), so a function left
        // by an earlier suite makes the next CREATE FUNCTION fail for every test.
        DB::unprepared('DROP FUNCTION IF EXISTS procedures_versions_are_immutable() CASCADE');
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION procedures_versions_are_immutable() RETURNS trigger AS $$
            BEGIN
                IF TG_OP = 'UPDATE' THEN
                    IF NEW.published_by_id IS NULL
                        AND (NEW.id, NEW.company_id, NEW.procedure_id, NEW.number, NEW.snapshot,
                             NEW.published_at, NEW.note, NEW.asks_reread, NEW.created_at, NEW.updated_at)
                        IS NOT DISTINCT FROM
                            (OLD.id, OLD.company_id, OLD.procedure_id, OLD.number, OLD.snapshot,
                             OLD.published_at, OLD.note, OLD.asks_reread, OLD.created_at, OLD.updated_at)
                    THEN
                        RETURN NEW;
                    END IF;

                    RAISE EXCEPTION 'Procedure versions are immutable.';
                END IF;

                IF pg_trigger_depth() > 1 THEN
                    RETURN OLD;
                END IF;

                RAISE EXCEPTION 'Procedure versions are immutable.';
            END;
            $$ LANGUAGE plpgsql
            SQL);
        DB::unprepared('CREATE TRIGGER procedures_versions_immutable BEFORE UPDATE OR DELETE ON procedures_versions FOR EACH ROW EXECUTE FUNCTION procedures_versions_are_immutable()');
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS procedures_versions_immutable ON procedures_versions');
        DB::unprepared('DROP FUNCTION IF EXISTS procedures_versions_are_immutable()');
    }
};
