# Running the test suite

The host cannot run this project: PHP here is 8.3.2 while `vendor/` requires
`>= 8.4.1`, so every `php artisan` call dies at Composer's platform check
before Laravel boots. Tests run in the project's own Sail container instead.

## The commands

```bash
# 1. Start the test database (Sail's init script creates aureuserp_testing)
docker compose up -d pgsql

# 2. Run the test files relevant to your change - the normal case
docker compose run --rm --no-deps laravel.test php artisan test --compact path/to/Test.php path/to/OtherTest.php

# 3. A whole suite - only when the user asks, or to regenerate a snapshot fixture
docker compose run --rm --no-deps laravel.test php artisan test --testsuite=AccountFeature
```

Rule (user, 2026-12-29): run only the tests relevant to the change (the
changed and new test files, plus pinned tests the change touches). When they
pass, testing is finished: no full suite and no other suites "to be safe". A
failure is fixed and only the failing files run again. Let each run exit by
itself; killing the client with `timeout` leaves the container running.

`phpunit.xml` pins the connection to the `pgsql` service and database
`aureuserp_testing`, and blanks `DB_URL`/`DATABASE_URL` so `migrate:fresh`
cannot reach a managed database. Never override the host, credentials or the
blanked URLs.

`phpunit.xml` also pins `SENTRY_LARAVEL_DSN` to an empty string with
`force="true"` so test-triggered exceptions and transactions never reach
Sentry, even when the developer's shell or `.env` has a real DSN. Do not add a
DSN here: that reopens test-run noise in the production Sentry project. The
guard is `plugins/systems365/support/tests/Feature/Observability/SentryTestEnvironmentTest.php`.

**Give each work package its own database (superseded 2026-10-22).** This
section used to say one shared `aureuserp_testing` and serial runs only. That
is still true *per database*, but the enforced practice now is one database per
work package, created once and reused:

```bash
docker compose exec -T pgsql psql -U sail -d postgres \
  -c "CREATE DATABASE aureuserp_testing_wp<N> OWNER sail;"
docker compose run --rm --no-deps -e DB_DATABASE=aureuserp_testing_wp<N> \
  laravel.test php artisan test --testsuite=SUITE
```

`phpunit.xml` sets `DB_DATABASE` without `force="true"`, so a real environment
variable wins and no shared file has to change. Forgetting `-e DB_DATABASE=...`
silently lands you on `aureuserp_testing`, so treat that as a collision trap
rather than as the default. List the names in use with:

```bash
docker compose exec -T pgsql psql -U sail -d postgres -tAc \
  "SELECT datname FROM pg_database WHERE datname LIKE 'aureuserp%'"
```

**Two `migrate:fresh` runs on one database interleave**, producing errors that
look like broken code - "relation X does not exist" on a table the migration
just created, or "relation Y already exists". Waiting for the other container
to exit is not enough; a new run can start on top of yours mid-suite.

## Two things that will bite

**1. Root-owned files block overwrites.** The bind mount presents host files as
`root`-owned inside the container, while Sail's entrypoint drops to `sail`
(uid 1000) regardless of `docker compose run -u root`. A *new* file is fine -
the directories are world-writable - but an **existing** file cannot be
overwritten by `file_put_contents`. The one that matters is `storage/installed`,
the install marker the test bootstrap rewrites. If a run fails with:

```
file_put_contents(/var/www/html/storage/installed): Failed to open stream: Permission denied
```

delete it (`rm storage/installed`) and let the container recreate it as its
own user. It is gitignored and regenerated on every run. `chmod` from Git Bash
does **not** work here - NTFS ignores it.

The same applies to `vendor/pestphp/pest/.temp/test-results`; deleting it
clears the warning.

**2. An interrupted run poisons the database.** The bootstrap installs into
`aureuserp_testing`; if it dies partway, the next run hits
`relation "..." already exists` and every test fails for a reason that has
nothing to do with the code. Reset before re-running:

```bash
docker exec dekaerp-pgsql-1 psql -U sail -d postgres \
  -c "SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname='aureuserp_testing' AND pid <> pg_backend_pid();"
docker exec dekaerp-pgsql-1 psql -U sail -d postgres -c "DROP DATABASE aureuserp_testing;"
docker exec dekaerp-pgsql-1 psql -U sail -d postgres -c "CREATE DATABASE aureuserp_testing OWNER sail;"
```

*Since 2026-12-06* `tests/TestCase.php` empties the test database itself
before the first application of each run (local PostgreSQL databases whose
name contains `_testing` only), so a reused or interrupted database usually
needs no manual reset. Before this, a database left by another suite made
plugins boot whose tables `migrate:fresh` then removed, and tests failed with
`Undefined table` (for example `accounts_company_settings`). Keep the manual
reset for a run that is still connected or a database you cannot drop.

## Speed

Each test re-runs `migrate:fresh` and the installer, so a six-test file takes
around 6-7 minutes. Budget accordingly and run the suite you need rather than
everything, unless you have the time for a full pass.

Measured on Windows + Docker Desktop (bind-mounted repo), 2026-11-13:
AccountFeature, 558 tests, took 8,554 s (2 h 22 min). A two-file focused run
takes about 10 minutes, almost all of it the one-off install at the start.
Use a second test database (see AGENTS.md) to run another suite meanwhile.

**Why it is this slow (measured 2026-11-13).** One application boot in the
dev container takes about 125 s, and it is disk, not code: the boot process
sits in `p9_client_rpc` (Docker Desktop's Windows-to-Linux file share), not
on the CPU. By stage: autoload 5 s, registering providers 9 s, booting
providers 104 s, of which 81 s is the first build of the Filament admin panel
(it loads every plugin's classes). Ruled out: Xdebug (`XDEBUG_MODE=off`
gives the same 125 s), the database (a query takes 0 s), and Filament
discovery (`filament:cache-components` changed nothing; it was cleared
again). The local site at `http://localhost/admin` therefore takes 75-85 s
per request. Fixes are machine-level and the developer's call: keep the repo
inside the WSL file system (`\\wsl$\...`) instead of `C:\Users\...`, exclude
the folder from Windows Defender real-time scanning, or restart Docker
Desktop / `wsl --shutdown` if it was fast before.

**Run from a Docker volume for a full pass (2026-12-20).** Copied into a named
volume (`git archive <commit> | docker run -i ... tar -x` beside an existing
`vendor` and `.env`), the disk is no longer the limit, the processor is. Then
Xdebug does matter: pass `-e XDEBUG_MODE=off` and `-d pcov.enabled=0`. One
file took 3 minutes instead of more than 10. Give every parallel run its own
volume and its own database; eight at once used about 85% of 16 cores.
