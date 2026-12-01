# Runbook: move the production database from Supabase to Laravel Cloud Postgres

**Status (2026-12-01): ready, not scheduled.** The egress that prompted it
stopped once cache and sessions left the database (22 November). The
recommendation is to stay on Supabase and move the organization to the Pro
plan before 13 December (Free-plan quota restriction notice). Use this
runbook if the move is wanted later, for speed or to keep app and database
in one place.

Drafted 2026-11-30 (user). Goal: the app and its database in one place, no
Supabase egress, lower query latency. Database at decision time: 32 MB,
309 tables, PostgreSQL 17.6, five functions in `public` (the platform-billing
immutability triggers among them).

**Never paste a connection string or password into a chat, a commit or this
file.** Put it in a local file outside the repository (see step 0) and pass
the file to the commands. The repository is public.

---

## 0. Before you start (once)

1. **Supabase connection string (source).** Supabase → DEKA project
   (`sorkcuosrpicvvnwoxrr`) → Connect → **Session pooler** (port 5432) or the
   direct connection. Copy the URI with the password filled in.
2. **Laravel Cloud database (target).** Laravel Cloud → DEKA → production
   environment → Resources → Database → **Create** a Postgres database:
   - PostgreSQL **17**, same region as the app cluster;
   - **hibernation off** (production must not sleep; the first request after
     a sleep is slow);
   - attach it to the production environment **without** making it the app's
     database yet (do not let Cloud overwrite `DB_*` before step 3).
   Copy its connection URI.
3. Put both URIs in a local file **outside the repository**, for example
   `%USERPROFILE%\deka-db-move.env`:
   ```
   SRC_URL=postgresql://...supabase...
   DST_URL=postgresql://...laravel cloud...
   ```

## 1. Rehearsal (no downtime, no change to production)

Proves the copy is complete before anyone depends on it.

1. **Dump Supabase** (read-only; schema `public` only, no owners or grants,
   because Supabase's roles do not exist on the target):
   ```bash
   docker run --rm --env-file %USERPROFILE%\deka-db-move.env -v "%CD%:/out" postgres:17 \
     sh -c 'pg_dump "$SRC_URL" --schema=public --no-owner --no-privileges --format=custom --file=/out/deka.dump'
   ```
2. **Restore into a throwaway local Postgres 17** and into the **Laravel Cloud
   database**:
   ```bash
   docker run --rm --env-file %USERPROFILE%\deka-db-move.env -v "%CD%:/out" postgres:17 \
     sh -c 'psql "$DST_URL" -c "create extension if not exists \"uuid-ossp\"; create extension if not exists pgcrypto;" \
            && pg_restore --no-owner --no-privileges --exit-on-error --dbname="$DST_URL" /out/deka.dump'
   ```
   `--exit-on-error`: a restore that stops halfway must fail loudly, not
   leave a half-copied database that looks fine.
3. **Compare** (the agent runs this): exact row counts for every table on
   both sides, every sequence's current value, the five `public` functions and
   their triggers, and the `migrations` table's last batch. Any difference
   stops the move.
4. **Run the app against the copy** (a Laravel Cloud preview environment, or
   locally with `DB_URL` pointing at the copy): sign in, open Dashboard,
   Invoices, Settings › Users, the HiTrace Zoho comparison page. Run the
   HiTrace compare and expect the same 212 of 217 rows as on 2026-11-30.
5. **Delete `deka.dump`** when done: it is a full copy of client data.

## 2. The move (about 15 to 20 minutes, in a quiet hour)

1. Announce the window to TRACE365 and HiTrace.
2. Maintenance mode: Laravel Cloud → environment → Commands →
   `php artisan down --retry=60` (or the maintenance toggle). From here no
   one writes to Supabase.
3. Repeat step 1.1 and 1.2 (fresh dump, restore into an **emptied** Cloud
   database: drop and recreate it first, or restore with `--clean
   --if-exists`), then step 1.3. Every count must match.
4. Point the app at the new database: in the production environment's
   variables, set `DB_URL` (or `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
   `DB_USERNAME`, `DB_PASSWORD`) to the Laravel Cloud database, keep
   `DB_CONNECTION=pgsql`. Remove any Supabase-only setting (for example a
   pooler `?pgbouncer=true` flag or `DB_SSLMODE` the new host does not need).
5. **Redeploy.** The deploy runs `migrate` and `erp:sync-permissions`; both
   must report nothing to do (the copy already has every migration).
6. `php artisan up`.
7. Check: sign in, the same pages as step 1.4, a new draft invoice saved and
   deleted again, Sentry clean for 15 minutes.

## 3. Rollback

Supabase is left exactly as it was at step 2.2, untouched, for at least a
week. To go back: put the old `DB_*` values back and redeploy. Anything
written to the new database after the move would be lost by a rollback, so
decide within the first hour if at all possible.

## 4. Afterwards

- After a week without problems: export a final Supabase backup, store it
  outside the repository, then pause the Supabase project (do not delete it
  until the backup is checked).
- Update `AGENTS.md` (Database line, "Supabase Postgres (production)"),
  `docs/supabase-database.md` (mark superseded) and `docs/handover-actions.md`.
- Agents lose the Supabase read-only access they use for production checks.
  Give them a read-only role on the new database, or accept that production
  data checks go through the app.
- Supabase egress stops; the billing period that already includes it does
  not change.

## Record

| Step | Date | Result |
| --- | --- | --- |
| Rehearsal | | |
| Move | | |
| Supabase paused | | |
