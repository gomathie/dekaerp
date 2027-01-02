# Codebase cleanup: remove dead code without changing behaviour

Status: planned, last in line (owner, 2026-12-29: "review the dead code clean
up skill and let's add to our plans as the last in line"). Nothing is built
or removed until the owner approves the candidate list (C2).

## Goal

A smaller DEKA that behaves exactly as before, with numbers that prove it:
unused files, classes, views, translations, styles, scripts, composer and npm
packages, leftover upstream starter files, and stale branches and worktrees.
Benefit: less for agents to read (fewer credits), less for an attacker to
probe, faster CI and installs. Not a refactor: nothing is renamed or
restructured (see "Do not retrofit" under resource layout in AGENTS.md).

## Method

The shared skill `dead-code-cleanup` (`~/.claude/skills/dead-code-cleanup`):
baseline first, prove each candidate unused, remove one category at a time,
re-scan, verify, before/after numbers from its `snapshot.mjs`. Its rule
overrides everything here: **when in doubt, keep it and say why.**

## What the generic skill misses in DEKA (review, 2026-12-29)

A class with no `use` or `new` anywhere is often still live here. Before a
candidate counts as unused, check each of these:

1. **Discovered by folder.** Filament resources, pages, clusters and widgets
   (`discoverResources/Pages/Widgets`), Livewire components, console commands
   in `app/Console/Commands`, policies by naming convention, model observers
   and listeners registered in providers.
2. **Named by string.** Blade views (`support::pdfs.document`), translation
   keys built at runtime (`__($lang.'.letters.'.$key)`), route names,
   `config()` class lists (plugin-manager entitlements, Shield config,
   `phpunit.xml` suites), `app()` and `resolve()` with a string, schema
   registries (`CompanySchemaRegistry` slots).
3. **Stored in the database.** Class names in morph columns, settings and
   Shield permissions (a permission name is derived from the class; deleting
   a resource or page orphans `<affix>_<plugin>_<model>` rows and the
   `page_<plugin>_<page>` permission roles hold). Check production read-only
   with a query before removing any such class; the rename migration of
   2026-12-06 lists the columns that store class names.
4. **Listed for deployment.** Migrations named in a plugin's
   `hasMigrations([...])`: never delete a migration that has run in
   production, even if it looks obsolete. Seeders called by install commands.
5. **Aliases kept on purpose.** `support/src/legacy-namespace.php` maps stray
   `Webkul\X` names; remove it only after a full release with no hit
   (protected decision, rebrand). `Webkul\NativephpRemote` is a vendor
   namespace and stays.
6. **Upstream parity.** Files we inherited from AureusERP but do not use make
   porting upstream fixes easier when kept as they are. Deleting an upstream
   file is allowed only when the plugin is not installed anywhere and not
   planned (CRM and Payroll are planned; keep them).
7. **Pinned code.** Anything with a why comment, a pinned test or a protected
   decision in AGENTS.md is not dead because it looks unused; read all three
   first.
8. **Generated or vendored.** `vendor/`, `node_modules/`, `public/build`,
   published Filament assets, `resources/dist`, `.scribe/endpoints` (the API
   reference reads it at runtime): excluded from scan and numbers.

## Steps

| Step | What | Output |
| --- | --- | --- |
| C1 | Baseline: snapshot (`--exclude vendor/ --exclude node_modules/ --exclude public/`), the full test suites one at a time on their own databases (an exception to the relevant-tests rule: the owner asked for this plan), `npm run build`, Pint, `composer audit --locked` | `before.json`, suite results recorded in this plan |
| C2 | Find candidates per category, each proven against the eight checks above; production read-only queries for stored class names | a candidate table here: remove / keep (reason) / ask. **Owner approves before C3** |
| C3 | Remove, one category per commit: files, then classes and methods, then views and translations, then styles, then packages; re-scan after each | small commits on a `chore/cleanup` branch |
| C4 | Verify: the same suites as C1, build, Pint; snapshot compare; a browser pass over the main pages (Overview, an invoice, a stock transfer, Procedures, Fleet) | before/after table |
| C5 | Repository hygiene: merged branches and stale worktrees removed, test databases dropped (cleanup rule), `.gitignore` gaps | list in the report |
| C6 | Record: change-log entry, a CHANGELOG line only if users could notice; ship with the monthly release, never as a hotfix | released |

## Rules

- Ship with a monthly release, not a hotfix: no user benefit is urgent here.
- One category per commit, so any single removal reverts cleanly.
- Never delete a run migration, a permission row or a stored class name;
  orphaned permission rows are cleaned only by a reviewed migration of their
  own, after the owner agrees.
- A suite that fails in C1 is recorded, not fixed here, and must not get worse.
