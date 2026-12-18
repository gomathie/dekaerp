<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The database backstop for immutable procedure versions (plan 14 Task 4,
 * D-SOP-4; reviews of 666b2165c and 1a1f2f848). The Version model's hooks
 * refuse updates and deletes, but a query-builder write skips model events;
 * these triggers refuse it too.
 *
 * Allowed only when the database itself makes the change, inside a foreign
 * key's own trigger (pg_trigger_depth() 2 or more there, exactly 1 for a
 * statement sent directly; checked against PostgreSQL 17 on 2026-12-18):
 * - an UPDATE that only clears published_by_id: the users foreign key is
 *   ON DELETE SET NULL, so deleting a user must still work. The same UPDATE
 *   sent directly is refused;
 * - a DELETE fired by the company foreign-key cascade. A direct DELETE is
 *   refused.
 * TRUNCATE is always refused (a statement trigger; row triggers never see it).
 *
 * A new column on procedures_versions must be added to both rows of the
 * UPDATE comparison below, or a change to it would pass as "only
 * published_by_id cleared" during a cascade.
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
                    IF pg_trigger_depth() > 1
                        AND NEW.published_by_id IS NULL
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

                IF TG_OP = 'DELETE' AND pg_trigger_depth() > 1 THEN
                    RETURN OLD;
                END IF;

                RAISE EXCEPTION 'Procedure versions are immutable.';
            END;
            $$ LANGUAGE plpgsql
            SQL);
        DB::unprepared('CREATE TRIGGER procedures_versions_immutable BEFORE UPDATE OR DELETE ON procedures_versions FOR EACH ROW EXECUTE FUNCTION procedures_versions_are_immutable()');
        DB::unprepared('CREATE TRIGGER procedures_versions_no_truncate BEFORE TRUNCATE ON procedures_versions FOR EACH STATEMENT EXECUTE FUNCTION procedures_versions_are_immutable()');
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS procedures_versions_no_truncate ON procedures_versions');
        DB::unprepared('DROP TRIGGER IF EXISTS procedures_versions_immutable ON procedures_versions');
        DB::unprepared('DROP FUNCTION IF EXISTS procedures_versions_are_immutable()');
    }
};
