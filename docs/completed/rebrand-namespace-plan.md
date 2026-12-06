# Rebrand: Webkul → 365 Systems — Plan

**Completed 2026-12-06: option B shipped in v1.19.0** (§4a, R1-R5). Moved
from `docs/planned/` the same day.

Status: **plan written 2026-11-13 (user: "change anything Webkul to
365Systems to maintain ownership of our app"); all four recommendations
accepted by the user the same day (section 6). Licence notice fixed 2026-11-13;
Option A (visible brand) queued after accounting A2b; B after the Logistics
merge.** *Update 2026-11-13: option A is done - the last visible leftovers
(welcome translations, API docs title, plugin-manager description) were fixed;
only the README logo images and package names remain, which belong to B or
need new artwork. B waits only on the restructure branch.*

---

## 1. What "Webkul" is in this repo today (measured 2026-11-13)

| Where | Size | Example |
| --- | --- | --- |
| PHP namespace | ~16,200 occurrences in ~3,700 files | `Webkul\Account\Models\Move` |
| Folder | every plugin | `plugins/webkul/<plugin>/` |
| Composer packages / autoload | one `composer.json` per plugin, merged by `wikimedia/composer-merge-plugin` | `"webkul/accounts"`, `"Webkul\\Account\\": "src/"` |
| Strings that hold class names | seeders, Shield config, discovery paths | `'Webkul\\Logistics\\Database\\Seeders\\DatabaseSeeder'` |
| **Database rows that hold class names** | no morph map is used, so every polymorphic column stores the full class | `chatter_messages.messageable_type`, `causer_type`, custom fields, table views, notifications, media, activity, queued job payloads |
| Docs, README, CHANGELOG | many | "Webkul" in prose |
| Upstream | AureusERP is Webkul's product | merges/cherry-picks from upstream |

## 2. Two things to know first

**A PHP namespace cannot start with a digit.** `365Systems\Account\...` is a
syntax error. The namespace needs a name that starts with a letter:
`Systems365`, `ThreeSixtyFive`, `S365`, or the product name `Deka`. The
folder, Composer vendor and every visible text can still say **365 Systems**
(`plugins/365systems/`, `"365systems/accounts"`), because those are not PHP
identifiers.

**The MIT licence requires keeping the original copyright notice.** The
`LICENSE` file's line was changed from "Webkul Software" to "365 Integrated
Systems" (commit 29c0e7e80). MIT lets you rename, fork, sell and relicense
your own changes, but its one condition is that the original notice stays
in copies of the software. The safe form is both lines:

    Copyright (c) 2010-2025 Webkul Software (original AureusERP)
    Copyright (c) 2025-2026 365 Integrated Systems (DEKA ERP modifications)

Ownership of DEKA comes from your own additions (Logistics, platform
billing, SaaS administration, the fork's changes) and your brand, not from
removing Webkul's line. Removing it is the one thing that could weaken the
position this plan is meant to strengthen. This is not legal advice: a
lawyer should confirm the wording before investors see it.

## 3. Options

| | What changes | Effort | Risk |
| --- | --- | --- | --- |
| **A. Visible brand only** (recommended first) | Every name a user, client or investor sees: UI, emails, PDFs, API docs, README, landing page, Composer `description`/`authors`, package names in docs. Code namespace stays | 1 day | Very low; no data or code paths change |
| **B. Full namespace and folders** | A + `Webkul\` → `Systems365\` (or chosen name), `plugins/webkul` → `plugins/365systems`, every `composer.json`, plus a **data migration** of every stored class name | 4–6 days, then a frozen-branch merge | High: one missed stored class name breaks records silently (chatter history, custom fields, views, queued jobs); upstream patches no longer apply as patches |
| C. Morph map first, then B | Register `Relation::enforceMorphMap()` with short aliases (`'account.move'`), migrate stored types to aliases once, then rename freely later | +1 day before B | Lowest-risk route to B; future renames never touch data again |

## 4. Recommended path

1. **Now — Option A** (visible brand, licence notice fixed as in §2).
2. **Later, after Logistics merges and the restructure branch lands** —
   C then B in one dedicated branch, when nothing else is in flight:
   - C1: add a morph map for every model stored polymorphically; migration
     rewrites `*_type` columns from class names to aliases; tests that old
     records still load.
   - B1: rename with a scripted, reviewed codemod (namespace + `use` lines +
     string class names), not by hand; regenerate autoload; move folders.
   - B2: drain queues before deploy (job payloads hold class names); clear
     caches (`optimize:clear`, Filament component cache, route cache).
   - B3: full suite on every testsuite, one per database; smoke in
     production-like data copy before release.
3. Upstream: after B, AureusERP fixes are ported by hand (already the rule:
   never merge upstream wholesale). Record this in
   `docs/upstream-fix-adoption-plan.md`.

## 4a. Execution, started 2026-12-05 (v1.19.0 begins here)

User, 2026-12-05: "Start the rebrand namespace to completion, step by step
and be pushing; the start of the rebrand namespace should be the beginning
of the new release." Recommendations decided as below; the user was away.

**Production inventory (read-only, 2026-12-05).** Stored `Webkul\` class
names exist only in these columns:

| Column | Rows | Classes |
| --- | --- | --- |
| `chatter_messages.messageable_type` | ~1,630 | 20 models (Move, Payment, Operation, Partner, User, ...) |
| `chatter_messages.causer_type` | 633 | User |
| `chatter_followers.followable_type` | 561 | 12 models |
| `sequences.scope_type` | 92 | Journal, OperationType |
| `notifications.notifiable_type` | 7 | User |
| `model_has_roles.model_type` | 1 | User |
| `table_view_favorites.filterable_type` | 1 | a Filament page class (not a model) |
| `sales_zoho_import_records.record_type` | 500 | Move, Payment, Partner, Product, Account, Tax, Order |
| `notifications.type` | 7 | ChatterDatabaseNotification |
| `exports.exporter` | 1 | SalesByProductExporter |

*Corrected the same day:* the first pass listed seven columns. A second,
case-insensitive scan of every text and JSON column in the public schema
found the last three. `sales_zoho_import_records.record_type` is the one
that matters: the Zoho import's skip of known ids reads it, so leaving it
behind would make HiTrace's records look new. `sales_zoho_import_runs.message`
(2 rows) mentions a class in old error text and stays as written.
None in `notifications.data`, `settings.payload`, `jobs`/`failed_jobs`,
`chatter_messages.properties`, `failed_import_rows`, `custom_fields`,
`table_views`, `personal_access_tokens`, `model_has_permissions`.
Sessions are not stored in the database.

**Decision RB-D7 (recommendation, 2026-12-05): skip C, do B with one
rewrite migration.** C (a morph map) was recommended before this
inventory. It does not remove B's data step (the favorites row stores a
page class, which no morph map covers) and it changes the write path of
every polymorphic relation. With ten small columns, one migration that
rewrites `Webkul\` to `Systems365\` in the same release is simpler and
fully reversible (`down()` rewrites back). A fallback autoloader aliases
any `Webkul\X` still asked for (a cached or queued value) to
`Systems365\X`, so a straggler loads instead of failing. *Supersedes the
C step of RB-D1; the user may restore it.*

**Steps** (each its own commit; only a green full run reaches production):

| # | Step | Ships to production |
| --- | --- | --- |
| R1 | This inventory and decision (docs) | yes, with v1.19.0 |
| R2 | Rename script (namespaces, `use` lines, quoted class strings, `plugins/webkul` paths, composer autoload and package names), run on branch `feature/rebrand-namespace` | no, branch only |
| R3 | Rewrite migration for the ten columns + fallback autoloader + guard test that no `Webkul\` string remains in code or those columns | no, branch only |
| R4 | Full suite, one suite at a time per database; fix fallout | no |
| R5 | Deploy in a quiet hour: drain queue, `optimize:clear`, migrate; read-only check that no `Webkul\` remains in the ten columns; Sentry watch | yes (v1.19.x) |

Why not straight to production: the plan itself (§4 B3) requires every
suite green and a smoke run first, and one missed class name breaks
records silently.

**Decision RB-D8 (2026-12-05): the folder is `plugins/systems365`, not
`plugins/365systems`.** §2 assumed a folder name is not a PHP identifier.
It is for the tests: Pest builds each test file's class namespace from its
path (`P\Plugins\365systems\...`), and a segment that starts with a digit
is a parse error, so every test in the repository failed to load. The
folder now matches the namespace. Composer package names stay
`365systems/<plugin>` (never a PHP identifier).

**R2/R3 as run (branch `feature/rebrand-namespace`, 2026-12-05):**
- Rename script: `Webkul` directly before a backslash, in every escaping,
  became `Systems365` (21,866 hits); `plugins/webkul` became the new folder
  (605 + 607 paths); 31 plugin package names. 4,559 files. Prose "Webkul",
  `LICENSE`, `CHANGELOG.md` and the lock files were left alone. Two comments
  naming the namespace segment were edited by hand. This plan was restored
  from develop afterwards: the script had rewritten its own description of
  the old name.
- Docs that cite upstream AureusERP paths now show the new folder; upstream
  itself still uses `plugins/webkul/`.
- R3: support migration `2026_12_06_000001_rename_webkul_class_names`
  (the ten columns plus `model_has_permissions.model_type` and
  `imports.importer`, which hold class names but had none in production),
  `support/src/legacy-namespace.php` (autoload `files`), and
  `support/tests/Feature/Rebrand/NamespaceRebrandTest.php`, which fails on
  any old name left in code.

**R4 as run (2026-12-06):** every suite on the branch, one database per
lane. One real regression: `Webkul\NativephpRemote` belongs to the
`aureuserp/nativephp-remote` package in vendor, and renaming our imports of
it broke the barcode screen. Fixed by keeping the vendor name, with the
guard test and migration excluding it. Every other failure was compared
with develop (same test, own database) and found identical there or
passing when run alone (shared-folder lanes). Details and counts in
`docs/change-log.md`, 2026-12-06.

**R5:** shipped as v1.19.0 (see the change log for the production check).

## 5. Not doing

Rewriting git history, removing Webkul from commit authorship, or deleting
the original licence notice.

## 6. Decisions needed (user)

| ID | Question | Recommendation |
| --- | --- | --- |
| RB-D1 | Visible brand now, namespace later (A, then C+B)? | **Accepted (user, 2026-11-13)** |
| RB-D2 | Namespace name (must start with a letter) | **Accepted: `Systems365`** |
| RB-D3 | Licence notice: keep Webkul's line and add yours? | **Accepted**; done in `LICENSE` 2026-11-13; lawyer to confirm |
| RB-D4 | When to run B | **Accepted:** after the Logistics merge and the restructure branch, in a quiet week. *Note 2026-11-13: the Logistics condition is met - Logistics is on `develop` and in production (releases go develop → production; `main` lags and has none of it). B now waits only on the restructure branch.* |
| RB-D5 | Names (user, 2026-11-13) | Company: **365 Systems** (not "365 Integrated Systems"). App: **DEKA Central** (was "DEKA ERP"). Applied to `LICENSE`, every plugin `composer.json` author, the root description, the web-app name and title, the in-app guide and the remaining translations. Production's `APP_NAME` is an environment variable: set it to `DEKA Central` in Laravel Cloud (done by the user, 2026-11-13) |
| RB-D6 | Domains (user, 2026-11-13) | **`dekaerp.com` and its subdomains (`cloud.dekaerp.com`, …) stay as they are for now; they change later.** Do not rename URLs, mail addresses, `APP_URL` or links to them in this sweep |
