# Upstream Fix Adoption Plan

> **Status:** Active decision register and implementation plan  
> **Scope:** Whole DEKA ERP application, not Logistics alone  
> **Initial review:** 2026-09-18  
> **Local baseline:** `feature/logistics` at `e0ce9f6a8467`  
> **Common v1.5 baseline:** `8409fde`  
> **Upstream reviewed:** `aureus/master` at `36744b597` *(superseded: latest
> review 2026-11-30, `master` at `d1d5cbf43`; see the Upstream
> Review Log. No open finding: UF-029 fixed in v1.17.13, UF-030 fixed in v1.17.6, UF-031 in v1.17.9)*  
> **Package A implemented:** 2026-09-20; focused local verification complete, first remote CI run pending
> **Next review due:** 2026-10-27, or earlier when a trigger below occurs

## Purpose

This document records which post-v1.5 upstream test fixes and closely related
changes DEKA ERP already has, which gaps should be implemented locally, which
new features may be beneficial, and which upstream changes should not be
copied.

This is not a blanket cherry-pick list. DEKA ERP is a production, multi-company
fork with its own security boundaries, PostgreSQL deployment, tenant storage,
and product direction. Every upstream change must be adapted to the local code
and verified against those constraints.

The initial audit compared the local branch with
[`aureuserp/aureuserp`](https://github.com/aureuserp/aureuserp), including the
[v1.6.0 release](https://github.com/aureuserp/aureuserp/releases/tag/v1.6.0),
the commits explicitly labelled as failing-test fixes, their prerequisite
feature commits, and the corresponding local implementations and tests.

## Audit Boundary

The common v1.5 commit has 92 local-only commits and 215 upstream-only commits
after it. The initial pass traced all 14 upstream commits explicitly titled as
fixing a failing test or failing tests, then included adjacent coverage commits
and prerequisite features where a test fix could not be evaluated alone.

This is a complete register for that test-fix stream, not a claim of full
feature parity across all 215 upstream-only commits. Future reviews use the
recorded SHA to inspect new deltas, while large product features receive their
own comparison before adoption.

The local working tree already contained unrelated Security, plugin-manager,
seeder, helper, and change-log edits during this audit. They were treated as
concurrent work and were neither modified nor used as proof that their pending
behavior is verified.

## Decision Vocabulary

| Decision | Meaning |
|---|---|
| **Required** | A correctness, data-integrity, security, or verification gap that DEKA ERP should close. |
| **Recommended** | Valuable regression protection or UX correctness with limited product risk. |
| **Optional feature** | Useful new behavior, but it needs its own product decision and implementation package. |
| **Already present** | The runtime fix is already in DEKA ERP; tests may still be missing. |
| **Reject** | The upstream approach is weaker or unsafe for this fork. |
| **Defer** | Do not implement until its prerequisite or product decision exists. |

## Executive Recommendation

Implement this work in the following order:

1. **P0: Repair the verification baseline.** Align Composer, CI, and deployment
   on PHP 8.4.1 or newer and PostgreSQL 17 so a clean runner can install the
   current lockfile and exercise the deployed database generation.
2. **P0: Repair employee factories and add an Employee test suite.** The local
   plugin currently has no registered suite and several factories can write
   invalid columns, enum values, or foreign keys.
3. **P1: Add missing accounting regression coverage.** The company-currency and
   payment-register runtime fixes already exist locally but are not protected by
   the upstream regression tests.
4. **P1: Correct authenticated locale persistence and harden Website E2E
   assertions.** These are small, user-visible or test-trust improvements.
5. **P2: Improve translation-reference checking and CI artifacts.** These are
   quality improvements after the primary runners are reliable.
6. **Separate product initiatives:** installer localization, sales price lists,
   translatable Website content, and employee resume attachments. These should
   not be mixed into the test-fix work.

Do not start a broad upstream merge. Port one reviewed work package at a time,
run its focused suites, then run the affected regression suites.

## Findings Register

### UF-001 - CI Runtime and Lockfile Contract

**Decision:** Required, P0  
**Local state:** Implemented locally on 2026-09-20; first remote CI run pending
*Updated 2026-12-11 (user: "Close UF-001, fix CI"):* GitHub runs the workflows
on every push; they install the lockfile on PHP 8.4 and reach the tests, so
this finding's goal is met and it is **closed**. Every run is still red: the
audit step fails on the advisories in UF-042, the MySQL lane fails in the
installer (DEKA runs on PostgreSQL only), and the PostgreSQL Pest lane fails
within a minute (its log needs repository admin rights to read). Follow-up,
after UF-042: remove the MySQL lane and make the PostgreSQL lane green.
*Updated 2026-12-11 (agent):* root cause of the PostgreSQL lane: it never
overrode `phpunit.xml`'s Sail settings (host `pgsql`, user `sail`,
database `aureuserp_testing`), so the tests could not connect. Rewritten
`pest_tests.yml`: MySQL lane removed, one job per suite (suites must not
share a database), the service database named and credentialed as
`phpunit.xml` expects, the unused `erp:install` step dropped. Still
**for the user** (the permission check refused both as weakening a check):
the translations job fails only at `composer audit --locked`, on the four
dev-only advisories (proposal: `--no-dev`, production never installs them);
Playwright fails installing browsers on every push (proposal: manual runs
only until UF-007's local run is green). `translations:check` itself
passes locally.
*Decided 2026-12-12 (user: "yes, make both CI changes"):* the translations
job audits with `--no-dev` (passes locally: no advisories), and Playwright
runs on `workflow_dispatch` only. Both carry a why-comment in the workflow.
Put Playwright back on push once UF-007's run is green.

Before Package A, the repository declared PHP `^8.3` in `composer.json`, and
the Pest, Playwright, and translation workflows provisioned PHP 8.3. The
committed `composer.lock` already contained at least these packages requiring
PHP `>=8.4.1`:

| Package | Locked version | PHP requirement |
|---|---:|---:|
| `symfony/filesystem` | `v8.1.5` | `>=8.4.1` |
| `symfony/options-resolver` | `v8.1.0` | `>=8.4.1` |
| `symfony/psr-http-message-bridge` | `v8.1.0` | `>=8.4.1` |

Local Sail and the production image used PHP 8.4, while local and production
PostgreSQL used version 17. The Pest and Playwright workflows still used
PostgreSQL 16. This was a deterministic configuration incompatibility; it is
not a claim that a specific remote Actions run was observed failing.

**Why DEKA ERP needs it:** A CI job that cannot install the committed lockfile
cannot validate any later test fix. Testing a different PostgreSQL major than
production also leaves avoidable compatibility uncertainty.

**Benefits:** Reproducible installs, trustworthy required checks, earlier
dependency failures, and closer production parity.

**Expected files:**

- `composer.json`
- `composer.lock` (lock metadata only, unless dependency resolution requires a
  reviewed update)
- `.github/workflows/pest_tests.yml`
- `.github/workflows/playwright_tests.yml`
- `.github/workflows/translations_check.yml`

**Implementation:**

1. Change the application PHP contract to `^8.4.1` after confirming every
   deployment target supplies at least that patch level.
2. Provision PHP 8.4 in all workflows.
3. Make PostgreSQL 17 the deployment-parity database lane. Retain MySQL as a
   compatibility lane only if DEKA ERP still intends to support it.
4. Refresh lock metadata with the approved Composer runtime; do not perform an
   unrelated dependency upgrade.
5. Verify a clean `composer install`, translation check, focused Pest suites,
   and Playwright bootstrap.

**Acceptance:** A clean CI runner installs the lockfile without platform
ignores, and the PostgreSQL 17 lanes reach and execute their test commands.

**Implementation record (2026-09-19 to 2026-09-20):**

- Raised the root PHP contract from `^8.3` to `^8.4.1`, provisioned PHP 8.4
  in all three workflows, and aligned the Pest and Playwright PostgreSQL lanes
  with PostgreSQL 17.
- Added `composer audit --locked --no-interaction` to the push/pull-request
  translation workflow so a vulnerable committed lockfile fails CI once,
  rather than once per database or browser shard.
- A lock refresh exposed four advisories in three direct dependencies. Applied
  only the patched releases: all twelve Filament split packages from 5.7.3 to
  5.7.6, Livewire from 4.3.3 to 4.3.4, and Laravel Excel from 3.1.69 to
  3.1.70. The root constraints now preserve those minimum patched versions.
- The addressed advisories are Filament MFA code replay
  ([CVE-2026-84306](https://github.com/advisories/GHSA-r3j6-gpjw-qfjr)),
  Filament password-validity disclosure
  ([CVE-2026-84307](https://github.com/advisories/GHSA-xwpv-pqxp-5v36)),
  Livewire DOM XSS
  ([CVE-2026-81887](https://github.com/advisories/GHSA-g3hc-697w-wm82)),
  and Laravel Excel export path traversal outside the configured disk
  ([CVE-2026-84374](https://github.com/advisories/GHSA-c7r6-vx3h-w5g2)).
- Rejected dry runs that would have refreshed 50-74 unrelated packages.
  The committed lock delta is limited to the 14 package patches above plus a
  metadata-only canonical repository URL change for the same locked Guava icon
  picker release.
- Composer's `filament:upgrade` hook republished five tracked frontend assets.
  Each public file hashes exactly to its installed Filament or Website package
  source. The three local Filament Blade overrides were re-diffed against
  5.7.6; none of their upstream source views changed from 5.7.3.
- The first full Pest run exposed an existing order-dependent authorization
  bug: plugin installation and fresh-install defaults selected `Role::first()`,
  which now resolves to the protected `Multi-Company Admin` role. Both paths
  now select the configured `Admin` role by name and guard. An idempotent
  Security migration restores the protected role's exact eight-permission
  baseline and repairs an affected global default role setting.

**Local verification so far:**

- `composer validate --no-check-publish` passed, with only the existing exact
  `filament-shield` constraint warning.
- A clean `composer install --no-interaction --prefer-dist
  --optimize-autoloader` completed under Sail PHP 8.4.23, including package
  discovery and Filament asset publication.
- `composer audit --locked --no-interaction` reports no advisories.
- Symfony YAML parsed all four workflow files successfully under PHP 8.4.
- The Playwright lock installed with no npm advisories, and
  `playwright test --list` discovered all 220 Chromium tests in 19 files.
- `translations:check --details` executed fully: 93 of 108 locale sets pass.
  The 15 failures are existing key/structure drift in Accounts (fr), Employees
  (fr), Logistics (all four non-English locales), Products (fr), Security (all
  four), and Support (all four). They are not caused by this dependency patch
  and remain tracked under the translation work package.
- The initial full serial PostgreSQL Pest run completed with 2 failures, 2,422
  passes, and 6,783 assertions in 38,339.61 seconds. Both failures were
  investigated: the role-ordering defect above and a user fixture that skipped
  its normal partner-creation event.
- After the fixes, the focused Security suite passed all 41 tests and 121
  assertions in 410.53 seconds. It covers fresh ERP installation, the repair
  migration, Filament user promotion, exact protected-role permissions, and a
  real `contacts:install` permission refresh.
- The 10-hour full serial suite was not repeated after the focused repairs.
  Remote GitHub Actions and the Playwright matrix remain the final
  whole-application acceptance signal.

### UF-002 - Employee Factories and Missing Test Suite

**Decision:** Required, P0  
**Local state:** **Fixed 2026-10-22**

> SetLocale now applies the precedence query language, session language,
> authenticated user preference, then application fallback. Valid explicit
> query choices persist in the session without changing the user's profile
> language; invalid query and session values are ignored. The focused locale
> coverage passed: 21 tests, 35 assertions, including profile update
> compatibility.

DEKA ERP has no `plugins/systems365/employees/tests` directory and no
`EmployeeFeature` suite in `phpunit.xml`. The local employee factories contain
schema-level defects, including:

- `EmployeeFactory::parent_id` and `coach_id` use user IDs even though both
  foreign keys reference `employees_employees`.
- `employee_properties` is emitted even though the table has no such column.
- `distance_home_work_unit` emits `km` or `miles`, while `DistanceUnit` accepts
  `kilometer` or `meter`.
- `gender` calls `randomElement()` without choices.
- `employee_type` emits labels even though the model relation expects an
  `EmploymentType` ID.
- Several sibling factories use renamed/nonexistent fields such as `sequence`,
  `durations_days`, `status`, `user_id`, `open_date`, `start_date`, or `notes`.

Relevant upstream work:

- [`c1d95ca20`](https://github.com/aureuserp/aureuserp/commit/c1d95ca2096c8d56209e3f039a602960517cbb2c)
  aligns employee-related factories with their schemas.
- [`723b66496`](https://github.com/aureuserp/aureuserp/commit/723b66496)
  fixes invalid Employee values and adds factory tests.
- [`d60355fbd`](https://github.com/aureuserp/aureuserp/commit/d60355fbda235ec13c546e4b50300e3b02c2897e)
  adds the Employee suite, helpers, and resume-model coverage.
- [PR #1532](https://github.com/aureuserp/aureuserp/pull/1532) is the upstream
  EmployeeFactory fix set.

**Why DEKA ERP needs it:** Broken factories conceal real model and database
failures and prevent reliable HR, Logistics-driver, API, and authorization
tests. The absence of a suite means regressions can remain invisible while the
overall suite appears healthy.

**Benefits:** Trustworthy fixtures, PostgreSQL foreign-key coverage, an explicit
Employee regression gate, and reusable test setup for Logistics and HR work.

**Expected files:**

- The existing factories under `plugins/systems365/employees/database/factories/`
- `plugins/systems365/employees/tests/Feature/Models/EmployeeFactoryTest.php`
- `plugins/systems365/employees/tests/Feature/Models/EmployeeResumeTest.php`
- `plugins/systems365/employees/tests/Helpers/EmployeeHelper.php`
- `phpunit.xml`

**Implementation:**

1. Compare every upstream factory edit with the current local migration and
   model. Port field fixes, not files wholesale.
2. Keep recursive manager relationships nullable by default; provide explicit
   factory states when a parent or coach is required.
3. Use actual enum values and model IDs. Add multi-company assertions beyond
   upstream where a related factory can cross a tenant boundary.
4. Register `EmployeeFeature` and add basic creation/relationship tests.
5. Add resume-model coverage that does not require the deferred attachment
   feature.
6. Run Employee, Support, Security, and Logistics suites because those packages
   share users, companies, and employee/driver concepts.

**Do not port yet:** `ResumeAttachmentUploadTest`,
`EmployeeResumeAttachmentTest`, or attachment factory behavior. DEKA ERP has
deliberately deferred that feature pending tenant-S3 authorization design.

**Acceptance:** Every non-attachment employee factory can persist on
PostgreSQL, all generated enum and foreign-key values are valid, and the new
suite is registered and green.

### UF-003 - Employee Distance Unit Data Contract

**Decision:** Required investigation; implement based on production data, P0  
**Local state:** *Superseded 2026-12-01:* "Open, and not fixed upstream". Fixed
locally. Read-only production audit (2026-12-01): `km` only, 10 rows, none with
a distance; plain `varchar`, no check constraint. Employees migration
`2026_12_01_000001_normalize_employee_distance_unit` renames `km` to
`kilometer` and sets the default to `kilometer` (`ALTER ... SET DEFAULT`);
other values such as `miles` are left as they are. The factory uses
`DistanceUnit` values, and the form's fixed "km" suffix is gone (the unit is
chosen beside the field). Test: employees `DistanceUnitMigrationTest`. Still
not fixed upstream.

The original employee migration defaults `distance_home_work_unit` to `km`, but
the application enum exposes `kilometer` and `meter`. Upstream corrected its
factory but retained the historical migration default, so copying upstream is
not sufficient for DEKA ERP.

**Why DEKA ERP needs it:** Fresh defaults and UI values currently disagree.
Changing only the factory leaves live records and future database defaults
inconsistent.

**Benefits:** Stable filtering, validation, API output, and future distance
calculation without silently changing units.

**Implementation:**

1. Run a read-only production audit of distinct unit values and counts before
   writing a migration.
2. If only `km` exists, normalize it to `kilometer` and change the default in a
   forward migration.
3. If `miles` exists, do not map it to `meter`. Choose explicitly between
   supporting a mile enum value or converting both unit and numeric distance
   values transactionally.
4. Preserve nullable records and provide a reversible `down()` strategy that
   does not corrupt numeric meaning.
5. Add tests for existing data, fresh defaults, API serialization, and form
   options.

**Acceptance:** The database default, stored values, enum, forms, factories,
and API agree, with production data accounted for before deployment.

### UF-004 - Company Currency Guard Coverage

**Decision:** Required regression coverage, P1  
**Local state:** **Fixed 2026-10-22**

> Added plugins/systems365/accounts/tests/Feature/Workflows/CompanyCurrencyGuardTest.php
> with coverage for permitted changes, blocked changes after journal entries,
> preserved currencies, validation field errors, unrelated edits, parent/branch
> hierarchies, and unrelated-company isolation. AccountHelper::company() now
> orders by ID so hierarchy tests consistently select the seeded baseline
> company. The existing CompanyObserver required no runtime change. The
> focused test passed: 8 tests, 8 assertions.

The local `CompanyObserver` matches the upstream guard that blocks a company
currency change after accounting entries exist. The final upstream coverage is
spread across [`99ba06883`](https://github.com/aureuserp/aureuserp/commit/99ba06883),
[`4a0bd1b69`](https://github.com/aureuserp/aureuserp/commit/4a0bd1b69), and
[`8262061d9`](https://github.com/aureuserp/aureuserp/commit/8262061d9).

The local `AccountHelper::company()` still uses unordered `firstOrFail()`, so
tests can select a different seeded company when IDs vary.

**Why DEKA ERP needs it:** Company currency is an accounting invariant. A
regression could make historical journal entries inconsistent, especially
across parent/branch companies.

**Benefits:** Data-integrity protection, deterministic tests, and explicit
coverage of hierarchy boundaries.

**Implementation:** Order the helper by ID and adapt the final upstream tests
for: changing before entries, blocking after entries, preserving the original
currency, validation error key, editing unrelated fields, parent-to-branch and
branch-to-parent behavior, and isolation from unrelated companies.

**Expected files:**

- `plugins/systems365/accounts/tests/Helpers/AccountHelper.php`
- `plugins/systems365/accounts/tests/Feature/Workflows/CompanyCurrencyGuardTest.php`

**Acceptance:** The focused test passes in both hierarchy directions and no
test relies on an unspecified first-row order.

### UF-005 - Payment Register Bank Account Coverage

**Decision:** Recommended, P1  
**Local state:** **Fixed 2026-10-22**

> Added the five final payment-register bank-account scenarios in
> plugins/systems365/accounts/tests/Feature/Workflows/PaymentRegisterBankAccountTest.php:
> inbound journal account selection and empty-journal behavior, outbound vendor
> account selection, inbound batch-account resolution, and bill-preferred bank
> account resolution. The earlier upstream cross-company bank-account case was
> not ported because this fork's BankAccount schema has no company_id contract.
> The focused test passed: 5 tests, 11 assertions.

The local Pay/PaymentRegister behavior contains the root fix documented in
`docs/change-log.md`, but it lacks the final upstream tests from
[`c5f2d3017`](https://github.com/aureuserp/aureuserp/commit/c5f2d30171a5b7e719288d78833fb06d81c15dfe)
and [`4a464e118`](https://github.com/aureuserp/aureuserp/commit/4a464e118).

**Why DEKA ERP needs it:** Payment destination selection is financially
sensitive. A blank or wrong bank account can misdirect an otherwise valid
payment workflow.

**Benefits:** Protection for inbound journal accounts, missing-bank behavior,
outbound vendor accounts, batch account resolution, and preferred bill bank
selection.

**Implementation:** Port the final five scenarios and adapt setup to local
company scoping. Do not restore an earlier upstream cross-company BankAccount
test because the current BankAccount model has no `company_id` contract.

**Expected file:**
`plugins/systems365/accounts/tests/Feature/Workflows/PaymentRegisterBankAccountTest.php`

### UF-006 - Authenticated Locale Persistence

**Decision:** Recommended product fix, P1  
**Local state:** **Fixed 2026-10-22**

> SetLocale now applies query language, session language, authenticated user
> preference, then application fallback. Valid explicit query choices persist
> in the session without changing the user's profile language; invalid query
> and session values are ignored. Focused locale coverage passed 21 tests and
> 35 assertions, including profile update compatibility.

The topbar locale switcher sends `?lang=...`. For authenticated users, the local
`SetLocale` middleware applies that language only for the current request, then
clears the session locale. The next navigation falls back to the profile
language. Upstream commit
[`4bb04940a`](https://github.com/aureuserp/aureuserp/commit/4bb04940a)
uses query language, then session language, then user preference, and persists
an explicit query choice in the session. The related assertions were updated in
[`153c40ce9`](https://github.com/aureuserp/aureuserp/commit/153c40ce9).

**Why DEKA ERP needs it:** This is a real UX defect, not merely a test change.
The visible language selector currently appears to work and then silently
reverts.

**Benefits:** Predictable navigation for all supported languages without
silently modifying the user's saved profile preference.

**Implementation:** Adapt the upstream precedence and add tests for guest,
authenticated, invalid-query, persisted-session, profile fallback, and profile
update behavior. Preserve the current profile page behavior that updates both
the stored preference and session. Explicitly accept that a language chosen
before login continues after login; this is the most coherent interpretation
of an explicit user choice.

**Expected files:**

- `app/Http/Middleware/SetLocale.php`
- `tests/Feature/Locale/SetLocaleMiddlewareTest.php`

### UF-007 - Website Publish/Draft E2E Assertions

**Decision:** Recommended test hardening, P1  
**Local state:** **Implemented 2026-10-22; browser execution pending**
*Decided 2026-12-11 (user):* run the 18 targeted Playwright tests once
locally against the Sail app, record the result, then close.

> Website page and blog publish/draft helpers now assert the edit URL and
> required action visibility before clicking. Playwright discovery passed and
> found all 18 targeted tests. A browser run was not executed because the
> configured local application at 127.0.0.1:8000 was unavailable.

The local Website page object conditionally skips publish and draft actions
when their buttons are not visible. That can turn a broken route, missing
action, or permission regression into a passing test. Upstream commit
[`6fb89b844`](https://github.com/aureuserp/aureuserp/commit/6fb89b844)
makes the edit URL and action visibility explicit assertions.

**Why DEKA ERP needs it:** A test that omits the action under test is a false
green.

**Benefits:** Better diagnostics and real coverage of public visibility state
transitions.

**Expected file:** `tests/e2e-pw/pages/06_websiteManagement.ts`

**Acceptance:** Targeted Website page/blog publish and draft specs fail when the
action is unavailable and pass through the real state transition.

### UF-008 - Translation Key Reference Audit

**Decision:** Recommended local improvement, P2  
**Local state:** **Scanner delivered; all 84 broken references fixed 2026-10-22 — `translations:check --references` now reports 29/29 passing**

> **Fixed 2026-10-22.** The 84 invalid references are all resolved and the
> scanner reports `29 check(s), Passed: 29, Failed: 0`. Two distinct classes, and
> the class decided the fix:
>
> - **Missing file or key — created.** `accounts::enums/display-type.*` (18 refs,
>   no `resources/lang/en/enums/display-type.php` at all);
>   `accounts::system.tax-formula.*` (9, keys absent from `system.php`);
>   `support::enums/company-status.*`; the three `manufacturing::models/work-center-*`
>   files; plus scalar keys in support `company.php`/`bank.php`, employees
>   `employee.php`, chatter `activity-action.php`, accounting
>   `journal-entry.php`, partners `industry.php`/`tag.php`, projects
>   `view-task.php`, time-off filters and recruitments `job-position.php` /
>   `edit-applicant.php`.
> - **Wrong path — the reference was fixed, the lang files were left alone.**
>   `accounting`'s vendor bank-account relation manager pointed at a
>   `bank-account-relation-manager.php` that only exists under `accounts::`;
>   `purchases`' ViewOrder pointed at `inventories::…/view-order.php` when the
>   purchases plugin has its own copy; `inventories`' PackageResource referenced
>   `receipt…delete.notification.title` when the file has `success`/`error`;
>   `recruitments`' CandidateResource omitted `actions.` from
>   `table.actions.empty-state-actions`; `fields` referenced kebab-case
>   `textarea.helper-text`/`hint-color`/`hint-icon` where the file uses
>   camelCase; `purchases` Requisition asked for `starts-at` where the key is
>   `starts_at`; `chatter`'s `ChatterPanel` asked for a phantom `chatter::app.*`
>   file.
> - **Two keys were typos, not absences.** `fields`
>   `datetime.first-fay-of-week` → `first-day-of-week` (5 locales);
>   `inventories` `edit-product…error.available-quantity` had a never-referenced
>   `qty-not-zero` sibling already translated in all five locales, so the
>   reference was pointed at it instead of duplicating the string.
>
> Every new key exists in `en`, `ar`, `es`, `fr` and `pt_BR` with identical
> structure; every lang file this fix touched is parity-clean. Two touched
> plugins still fail the locale-parity check for reasons that predate it and are
> unrelated to these keys (support and employees — see the drift note below).
> Wording for keys upstream also had was taken from upstream rather than
> invented.
>
> **Separate pre-existing drift, not part of this fix:** support
> `filament/pages/help.php` is 147 lines in EN and 71 in each locale (the Help
> page feature expanded EN without updating translations) and French
> `currency.php` carries two extra `bulk-actions.delete.notification.error.*`
> keys, so `translations:check --plugin=support` fails on those two files.
> Employees French `employee.php` and `relation-manager/resume.php` carry
> resume-attachment keys that English does not. Nothing to do with the reference
> scanner, which ignores all of them.

> **Already present.** The scanner is a `--references` mode on the existing
> command, not a second command:
> `plugins/systems365/plugin-manager/src/Console/Commands/FindMissingTranslations.php`
> — `processTranslationReferences()` :134, `findInvalidTranslationReferences()`
> :228, `validateTranslationReference()` :259. It resolves `__()`, `trans()`,
> `trans_choice()` and `@lang` literals, skips dynamic keys (`$`, `{`, `}`), and
> checks the flattened key against the plugin's canonical EN file. Command tests:
> `plugins/systems365/plugin-manager/tests/Feature/TranslationReferenceCommandTest.php`,
> run by the `PluginManagerFeature` suite (registered in `phpunit.xml`).
>
> **Extended 2026-10-22.** Root-scope references (`__('admin.key')`, no `::`)
> were skipped outright; they now resolve against `lang/en` and are reported
> when the key is missing. A missing root *file* stays silent on purpose:
> `auth`, `validation`, `pagination` and `passwords` are translated inside the
> framework, so reporting them would be a false positive. Three tests pin the
> new behaviour. CI runs `translations:check --details`
> (`translations_check.yml:44`), which is the locale-parity mode and is
> unaffected by this change.
>
> **The audit result is the real finding.** `translations:check --references
> --details` reports 13 of 29 groups failing, **84 invalid references**:
> accounts 27, support 14, employees 7, purchases 6, recruitments 6, time-off 5,
> fields 4, inventories 4, manufacturing 4, accounting 2, partners 2, projects 2,
> chatter 1. Spot-checked as genuine, not scanner noise:
> `accounts::enums/display-type.*` has no
> `plugins/systems365/accounts/resources/lang/en/enums/display-type.php` at all;
> `chatter::app.*` has no `resources/lang/en/app.php`; the
> `fields::...settings.textarea.helper-text` key exists at a different depth.
> Upstream `33ed6ac32` fixed ~48 of these across accounts, employees, fields and
> support, and that commit is **not** ported here.
>
> **Deliberately not fixed now.** Each fix means adding or moving keys in five
> locales per plugin, and this project checks translation source structure line
> by line (numeric keys must stay quoted or a translation looks like a structure
> change). That is its own change with its own full run, at P2 — see the change
> log entry for 2026-10-22, which carries the per-plugin work list.

The local `translations:check` command compares each locale with canonical
English. It cannot detect a key that is missing from English too, or a literal
`__()` key in PHP that points to the wrong file/path. Upstream commit
[`33ed6ac32`](https://github.com/aureuserp/aureuserp/commit/33ed6ac32)
fixed roughly 48 references found by such a scan, but did not add a reusable
scanner to the repository.

**Why DEKA ERP needs it:** Locale parity can be green while users still see raw
translation keys.

**Benefits:** Prevents broken labels across Support, Accounts, Employees,
Fields, Logistics, and future plugins; turns a one-off upstream audit into a
repeatable local quality gate.

**Implementation:** First compare each of the upstream key corrections against
local code. Then extend the existing command, preferably behind a
`--references` option initially, to validate statically resolvable literal
translation calls against English files. Dynamic keys must be explicitly
ignored or allowlisted to avoid false positives. Add command tests before
making it a required CI gate.

### UF-009 - Installer Country and Currency Resolution

**Decision:** Optional feature with practical value, P2  
**Local state:** **Not implemented; investigated 2026-10-22 — recommendation below, installer not modified**  
**Decided 2026-12-01 (user):** build the recommendation below: `--country`
and `--currency`, resolution `--currency` → the country's currency →
`Currency::resolveDefault()` → today's default, prompt only on a real
terminal, non-zero exit on an unknown code. **Built the same day:**
`InstallERP::configureLocalisation()` / `resolveLocalisation()`; the chosen
currency is activated and becomes the first company's currency and
`default_currency_id`; with neither option nothing changes. Tests: plugin-manager
`InstallLocalisationTest` (4); a real `erp:install --country=GH` on a test
database gave the company GH and GHS, `--country=ZZ` exited 1. Usage in
`docker/production/README.md`.

> **Real here.** `plugins/systems365/plugin-manager/src/Console/Commands/InstallERP.php:30`
> declares `--force`, `--admin-name`, `--admin-email`, `--admin-password` and
> nothing else. There is no `configureLocalisation()`, no `--country`, no
> `--currency`; the default currency is whatever `Currency::active()->first()`
> returns when the `default_currency_id` setting is written
> (`InstallERP.php:422`). The plumbing upstream relies on is already local:
> `Currency::findByCode()` :41 and `Currency::resolveDefault()` :50 in
> `plugins/systems365/support/src/Models/Currency.php`.
>
> **What the two commits contain.** `98b870ad7` adds `--country`, a
> `configureLocalisation()` step after seeding that writes the first company's
> `country_id`/`currency_id`, and feeds the resolved currency into
> `default_currency_id`; it also touches `CompanySeeder`, `CompanyForm` and adds
> `DefaultCurrencyResolutionTest`. `fa033899f` adds `--currency` plus a
> `canPrompt()` guard built on `stream_isatty(STDIN)` — its commit message is
> "Fixed failing test", which is the warning that matters.
>
> **Why it is not a drop-in.** `erp:install --force` bootstraps every test run
> (`plugins/systems365/support/tests/Helpers/TestBootstrapHelper.php:248`), both CI
> workflows (`pest_tests.yml:85`, `playwright_tests.yml:168`) and the production
> image (`docker/production/README.md:234`, which passes `--no-interaction`). A
> prompt that fires without the `isInteractive()`/`stream_isatty()` guard hangs
> a bootstrap instead of failing it.
>
> **Recommendation.** Take the pair as one change: `--country` and `--currency`
> options; resolution order `--currency` → the country's currency →
> `Currency::resolveDefault()` → today's seeded default; prompt only when
> `canPrompt()`; non-zero exit on an unknown code. Test matrix: known country,
> known currency, both (currency wins), unknown country, unknown currency, and
> a non-interactive install with neither option keeping current behaviour. Then
> re-run the install path in `PluginManagerFeature`, the CI bootstrap step and a
> `docker/production` build before calling it done.
> **Nothing of that was exercised here — the installer was left untouched.**

Upstream's failing-test commit
[`fa033899f`](https://github.com/aureuserp/aureuserp/commit/fa033899f)
only makes sense with the preceding installer feature beginning at
[`98b870ad7`](https://github.com/aureuserp/aureuserp/commit/98b870ad7).
Follow-up commits also refactor the behavior and add an environment mismatch
warning. The local installer currently seeds the first/default currency and has
no `--country` or `--currency` options.

**Why it may be worth implementing:** New installations should not quietly
start with the wrong company country or accounting currency.

**Benefits:** Correct regional defaults, deterministic noninteractive installs,
and fewer post-install accounting corrections.

**Risks:** Installer changes affect destructive reinstall paths, CI bootstrap,
company seed assumptions, and currency settings. Existing production data does
not benefit automatically.

**Recommendation:** Review the complete upstream issue/commit chain as one
feature. Add explicit `--country` and `--currency` options, safe no-TTY
fallbacks, known/unknown-code tests, and deployment documentation. Do not
cherry-pick `fa033899f` alone.

### UF-010 - Sales Order Price Lists

**Decision:** Optional feature, high business value, separate initiative  
**Local state:** Product PriceList CRUD and company isolation exist. Sales
order, invoice, quotation, contact assignment, API and guide are built on
`feature/water-factory` (plan 09 PL-1..PL-8, uncommitted).  
**Decided 2026-12-01 (user):** plan, then build. A design document first
(production data inventory, per-company rules, confirmed orders never
repriced, currency behaviour, rehearsed migrations), approved by the user
before any code.
**Decided 2026-12-11 (user):** write the design document now, alongside
invoice parity plan IZ-8.
**Approved 2026-12-11 (user):** `docs/completed/sales-price-lists-plan.md`,
all answers as recommended. Build after UF-042.

[PR #1568](https://github.com/aureuserp/aureuserp/pull/1568) adds a substantial
price-list engine and Sales integration. Its merge changes 84 files with more
than 4,000 added lines, including data migrations, a resolver service, API
contracts, partner defaults, quotation behavior, currency synchronization, and
tests. The final test-fix commit is
[`def1834ce`](https://github.com/aureuserp/aureuserp/commit/def1834ce).

**Why it may be worth implementing:** Customer-specific, quantity, category,
and contract pricing can reduce manual quotation errors and make pricing policy
consistent. Automatic currency synchronization is especially useful for
multi-currency customers.

**Benefits:** Central pricing rules, reusable API behavior, fewer manual price
overrides, and auditable customer pricing.

**Risks:** This changes financial behavior and migrates existing price-rule
data. It must define repricing behavior, historical-order immutability,
multi-company access, currency changes, API compatibility, and interaction with
DEKA ERP's unified product-resource direction.

**Recommendation:** Do not cherry-pick the final test fix or the full PR into
the current branch. Create a dedicated design and rollout package with:

1. Current production price-rule and price-list data inventory.
2. Tenant-scope and historical-pricing decisions.
3. Rehearsed forward and rollback migrations on a production-shaped copy.
4. A local resolver contract and currency behavior.
5. Quotation/order UI and API integration.
6. Unit, workflow, API, authorization, and multi-company tests.

### UF-011 - Translatable Website and Blog Content

**Decision:** Optional feature, defer  
**Local state:** Intentionally not backported

Upstream's translatable Website/Blog work introduces package/provider changes,
JSON-backed translated fields, locale-aware search, Filament translatable
drivers, and PostgreSQL-specific migration corrections. The failing-test
commits [`153c40ce9`](https://github.com/aureuserp/aureuserp/commit/153c40ce9),
[`b6769d06d`](https://github.com/aureuserp/aureuserp/commit/b6769d06d),
[`2b3e90ce5`](https://github.com/aureuserp/aureuserp/commit/2b3e90ce5), and
[`4e5fbd305`](https://github.com/aureuserp/aureuserp/commit/4e5fbd305)
are follow-up fixes, not standalone patches.

**Potential benefit:** Localized public pages and blog content matching DEKA
ERP's supported admin languages.

**Risks:** Production text-to-JSON conversion, new dependencies, locale
fallback/search semantics, rollback complexity, and possible overlap with the
separate marketing site.

**Recommendation:** Keep deferred until localized public content is a product
requirement. If approved, treat the complete feature and all four test-fix
commits as one migration project with backups and rehearsal.

### UF-012 - Employee Resume Attachments

**Decision:** Optional feature, defer  
**Local state:** **Deferral confirmed 2026-10-22 — no attachment path exists and nothing depends on one**

> **Confirmed absent.** `employees_employee_resumes`
> (`plugins/systems365/employees/database/migrations/2024_12_16_070029_create_employees_employee_resumes_table.php`)
> is a structured record — title, resume type, duration, display type,
> description — with no file, path, disk, size or MIME column. The employees
> plugin contains no `FileUpload`, `Storage::` or attachment code at all, and
> `EmployeeResumeRelation` / `ManageResume` are text-only forms and tables.
>
> **Nothing depends on it.** No migration, model, policy, translation tree or
> test references a resume file; the `employees::...resume.*` keys describe the
> structured record.
>
> **Why the deferral still holds.** The upload widget is the small part. The work
> is tenant-S3 disk choice, MIME and size validation, cross-company authorization
> on download, retention and deletion. This fork already has the pieces to reuse
> instead of inventing — Logistics' `DeliveryProofsRelationManager` tenant-S3
> path and Chatter attachments — and a known trap to remember: `phpunit.xml` does
> not set `FILESYSTEM_PUBLIC_DRIVER`, so `tenant-s3` branches never execute in
> tests (already recorded in the change log for Logistics). Reviewed as its own
> security-reviewed feature, not as part of a register pass.

Upstream commit
[`3bfe42832`](https://github.com/aureuserp/aureuserp/commit/3bfe42832)
fixes a ManageResume test around a feature that includes resume attachments.
Porting its route fallback or attachment tests alone would add no local value.

**Potential benefit:** Central HR document storage attached to employee resume
records.

**Risks:** Tenant-S3 paths, MIME and size validation, malware handling,
cross-company authorization, signed-download access, retention, and deletion.

**Recommendation:** Keep attachments as a separate security-reviewed feature.
A non-attachment ManageResume smoke test may be added during UF-002.

### UF-013 - Playwright JSON Results

**Decision:** Optional CI improvement, P2  
**Local state:** HTML/blob reporting already exists

Upstream commit
[`ebbfd5da0`](https://github.com/aureuserp/aureuserp/commit/ebbfd5da0529040607cc840fab89a508811838a6)
adds JSON output for easier machine processing.

**Benefit:** Trend analysis and automated extraction of failed specs without
opening an HTML report.

**Recommendation:** Add after UF-001 and only if a consumer for the JSON artifact
is identified. Existing human-readable reports remain sufficient meanwhile.

### UF-014 - Committed `.env.pgtest`

**Decision:** Reject  
**Upstream reference:**
[`9e6bb3486`](https://github.com/aureuserp/aureuserp/commit/9e6bb3486)

DEKA ERP already blanks `DB_URL` and `DATABASE_URL` in `phpunit.xml` and pins a
throwaway Docker PostgreSQL database. A committed environment file with static
credentials and an application key would duplicate configuration and weaken the
existing managed-database safeguard.

**Benefit of rejecting it:** One authoritative test configuration and lower
risk of running `migrate:fresh` against a managed database.

### UF-015 - `APP_DEBUG=true` in Test Environment

**Decision:** Reject as unnecessary  
**Upstream reference:**
[`512ee6221`](https://github.com/aureuserp/aureuserp/commit/512ee6221959ed3c220ccb35b74f79c68c4728d5)

Tests should assert behavior without depending on debug exception rendering.
Enable debug only for a targeted diagnosis, not as a prerequisite for passing
tests.

### UF-016 - Documentation Drift

**Decision:** Required maintenance, P1  
**Local state:** **Reconciled 2026-10-22 — the four known statements; drift is now a standing rule, not a one-off**

> Reconciled on 2026-10-22, marking superseded claims rather than deleting them:
>
> - `AGENTS.md` — the generated Laravel Boost block still lists Laravel 11 /
>   Filament 4 / Livewire 3 / PHP 8.3.21. A dated banner now sits above it
>   pointing at the lockfile and the project-memory line
>   (`AGENTS.md:301`): Laravel 13.21.1, Filament 5.7.6, Shield 4.2.0,
>   Livewire 4.3.4, Pest 4.7.5, PHPUnit 12.5.30, PHP >= 8.4.1 (verified against
>   `composer.lock` and `composer.json` this session).
> - `docs/handover-actions.md` §5 — "Filament 5.7.6 needs a composer update" is
>   marked DONE (it is locked); the restructure totals are corrected to the
>   post-removal 68 safe / 49 review; "remaining suites: most of AccountFeature,
>   plus project and product" is marked SUPERSEDED, pointing at the
>   2026-09-29 all-thirteen-suites table in `docs/change-log.md` (AccountFeature
>   526, ProjectFeature 86, ProductFeature 250, zero failures).
> - `docs/completed/restructure-backlog.md` — already carried the 2026-10-21 removal note
>   and the Package A PHP 8.4 statement; the four dead entries are now marked
>   `REMOVED 2026-10-21, moot` inline so nobody adopts a resource that no longer
>   exists.
> - `docs/running-tests.md` — said one shared `aureuserp_testing` and serial runs
>   only. Now documents the per-work-package database and the `-e DB_DATABASE`
>   override, and keeps the interleaving warning scoped to one database.
> - `docs/completed/landing-page-brief.md` — "Website and blog pages managed from the same
>   admin" was false: the Blogs plugin and the CMS pages were removed on
>   2026-10-21 and `plugins/systems365/website` has no admin resources. Replaced with
>   the customer-portal line, with the correction dated inline.
>
> Checked and left alone because they are still true: `planned/../completed/unified-product-resource-plan.md`
> ("Contacts/Website partner screens" — the website plugin contributes its portal
> actions and column to the partner resource through `PartnerSchemaRegistry`),
> and the historical Website references in `docs/change-log.md` and
> `docs/upstream-fix-adoption-plan.md`, which record what happened rather than
> what is.
>
> Also corrected while checking: `docs/completed/logistics-plan.md` listed `website` as one
> of three plugins that subclass `PartnerResource` to add a customer tab. It no
> longer does — since the CMS removal it contributes only registry entries
> (`plugins/systems365/website/src/PortalContributions.php`). The argument that table
> supports still holds.

The audit found status drift between project documents. For example,
`docs/handover-actions.md` still describes remaining optional suites while
`docs/change-log.md` records all ten suites passing on 2026-09-04, and
`docs/completed/restructure-backlog.md` still describes the PHP 8.4 runtime as unavailable
even though Sail is now the documented test path. `AGENTS.md` also contains an
auto-generated Laravel Boost version block that is older than the explicit
DEKA ERP project-memory versions.

**Why DEKA ERP needs it:** Agents make unsafe or duplicated decisions when plan,
handover, and runtime documents disagree.

**Benefits:** Faster onboarding, fewer repeated investigations, and a reliable
handoff between agents.

**Implementation:** During each work package, update the owning plan and any
status document whose statement became false. Do not rewrite historical
records; mark them superseded and link to the current source of truth.

---

*The following UF entries (UF-017 through UF-024) were identified during the
v1.6.0 release review on 2026-10-20. They were not captured in the initial
audit because the initial pass focused on failing-test commits rather than
the full feature and fix set. Upstream commit SHAs must be confirmed during
implementation by searching the aureuserp/aureuserp master history.*

### UF-017 - XSS in Chatter Change Summaries

**Decision:** Required, P0 — security  
**Upstream reference:** v1.6.0 release note: "[Security] Escaped HTML entities
in chatter change summaries to prevent XSS." Issue/commit TBD.  
**Local state:** **Not applicable — investigated 2026-10-22, this fork was
never exposed.** Guarded by a regression test rather than a code change; see
below.

### UF-017 investigation, 2026-10-22

Every chatter rendering surface was traced. None of them puts user-controlled
text into unescaped HTML:

| Surface | How it renders | Verdict |
|---|---|---|
| `old_value`, `new_value`, field name in change summaries | `{{ }}` | Escaped |
| Step `$icon` | hardcoded `match()` over static SVG path data, keyed on `$change['type']` | No user input reaches it |
| Activity bodies | translation strings with `getModelTitle()` interpolated; all 37 implementations return a literal or a `match()` over an enum, never a model attribute | No user text reaches them |
| Message `body` and `subject` | `sanitizeHtml()`, or Filament's `RichContentRenderer` for rich-editor documents | Sanitised; the renderer is the legitimate rich text the upstream note warns against breaking |

Because there is nothing to fix, the risk is that someone reintroduces it. A
test asserting "Blade escapes `{{ }}`" would be tautological, so
`plugins/systems365/chatter/tests/Feature/ChatterEscapingTest.php` pins the
decision instead:

1. Every `{!! !!}` in a chatter view must match an allowlisted sink
   (`sanitizeHtml()`, `ChatterMentions::render(`, `$icon`). A new unescaped
   sink fails until it is justified and added.
2. The three change-summary expressions are asserted to still use `{{ }}`, so
   switching one to `{!! !!}` fails with a message saying why it matters.
3. No `getModelTitle()` may `return $this->someAttribute;`, which is the one
   way user text could reach the unescaped activity-body sink.

Verified against 12 chatter views and 37 `getModelTitle()` implementations
across 324 model files. A `ChatterFeature` suite was added to `phpunit.xml`;
the plugin had tests nowhere before, so anything written here would never have
run.

Upstream escaped HTML entities written into chatter change-summary strings.
Unescaped user-controlled content rendered as HTML in the activity log can
allow stored XSS against any user who views a record's chatter.

**Why DEKA ERP needs it:** DEKA ERP uses the chatter on shipments, trips,
expenses, invoices, and most entity types. An unescaped string is a stored
XSS vector for every tenant.

**Benefits:** Eliminates a stored-XSS surface in one of the most-visited
parts of the UI.

**Implementation:**

1. Find the upstream commit, identify the exact escaping change, and
   determine which chatter helper or observer is the entry point.
2. Check local `ChatterCleanupService` and any chatter-writing path in
   `Systems365\Chatter` for the same unescaped write.
3. Apply the equivalent escaping. Do not break Markdown or rich-text that is
   legitimately rendered.
4. Add a test that injects an HTML payload via a model update and asserts the
   rendered chatter entry is escaped.

**Acceptance:** A `<script>` or `<img onerror>` payload in a tracked field
value appears in the chatter as literal text, not as executable HTML.

### UF-018 - Payment State Not Updating After Invoice is Paid

> **Already handled — confirmed 2026-10-22.** `Move::computePaymentState()`
> (`Models/Move.php:675`) derives `payment_state` from the reconciliation
> matchings and `amount_residual`, and it is called after a payment is
> registered (`Services/PaymentRegistrar.php:342`) as well as from the move's
> own recompute path (`Move.php:510`). Paying an invoice therefore advances
> the state. `BLOCKED` is deliberately preserved rather than reset to
> `NOT_PAID`.
>
> **A warning for whoever audits this next.** A grep for writes to
> `payment_state` using array-key patterns (`'payment_state' =>`) finds only
> factories and API resources, which makes it look as though nothing in
> application code ever sets it - a false positive that reads like a P1
> financial bug. The real assignments are object-property writes
> (`$this->payment_state = ...`) inside `computePaymentState()`. Search for
> the method, not the column.
>
> The regression is now pinned by `InvoiceTest.php`: it pays an invoice through
> the normal registrar and asserts both `state === posted` and
> `payment_state === paid`, plus a zero residual. The focused test passed on
> `aureuserp_testing_uf18` (1 test, 3 assertions).

**Decision:** Required, P1 — financial correctness  
**Upstream reference:** v1.6.0 issue #1478. Commit TBD.  
**Local state:** **Covered 2026-10-22**

Upstream fixed a defect where paying an invoice did not advance its state
field, leaving paid invoices still showing as "open" or "draft".

**Why DEKA ERP needs it:** Payment state drives invoice filtering, aging
reports, and the Logistics invoicing screen. A stale state can re-queue
already-paid shipment invoices for billing.

**Benefits:** Correct invoice lifecycle state for every payment path.

**Implementation:**

1. Find the upstream commit and the state-machine path it repairs.
2. Check local `Account\Models\Move` state transitions and the payment
   registration flow for the same defect.
3. If already fixed locally (it may be part of the v1.5 backport), add a
   regression test that pays an invoice and asserts `state === 'posted'` +
   `payment_state === 'paid'`.

### UF-019 - Livewire max_nesting_depth 10 → 30

> **Already implemented — confirmed 2026-10-22.** `config/livewire.php:295`
> already sets `'max_nesting_depth' => 30` inside the `payload` block. The
> key is real in the installed Livewire 4.3.4 and is read as
> `livewire.payload.max_nesting_depth` by
> `HandleComponents::updateProperty()`, so the published value takes effect.
> Nothing to do. The "Local state" line below was stale.
>
> Two details worth keeping: the key is nested under `payload`, not top level,
> so setting a top-level `max_nesting_depth` would silently do nothing; and
> the guard is `if ($maxDepth !== null && ...)`, so a published config that
> omits the key disables the limit entirely rather than falling back to 10.

**Decision:** Required, P1 — reliability  
**Upstream reference:** v1.6.0 release note. Config location is
`livewire.payload.max_nesting_depth`.  
**Local state:** Already implemented — confirmed 2026-10-22 (see the note
above; this line previously still read "Open — not investigated" after the
investigation, which is the staleness this register keeps producing).

Upstream increased Livewire's `max_nesting_depth` from 10 to 30 to fix
crashes in deeply nested repeater components.

**Why DEKA ERP needs it:** Logistics stops, trip forms, and shipment line
repeaters are multi-level. Any user who adds enough nested components will
hit the current limit silently (Livewire renders an error without a useful
message).

**Benefits:** Prevents cryptic repeater failures on complex forms without
architectural changes.

**Implementation:**

1. Find the upstream config change (likely `config/livewire.php` or a
   `Livewire::configure()` call in a service provider).
2. Apply the same change locally. Check whether DEKA ERP already publishes
   a `config/livewire.php`; if not, publish it first.
3. Add a smoke test or note in manual QA that a five-stop trip with line items
   renders without a nesting error.

### UF-020 - Saved Filter Views Throw LogicException

**Decision:** Required, P1 — UX correctness  
**Upstream reference:** v1.6.0 issue #1490. Commit TBD.  
**Local state:** **Fixed 2026-10-22**

> `SavedView::getModel()` now honours Filament's `?string` model contract in
> `plugins/systems365/table-views/src/Filament/Components/SavedView.php:20-29`,
> while `HasTableViews.php:464` passes the saved record through
> `getRecord()`. The previous implementation returned a `TableView` object
> from a `?string` method while rendering the edit action, which made saved
> views fail during hydration. `SavedViewTest.php` pins the contract: 1 test,
> 2 assertions passed.

Saved Filter Views across list resources threw a `LogicException`. This
makes any saved filter unusable for the session.

**Why DEKA ERP needs it:** Power users and operations staff rely on saved
filters to segment shipments, expenses, and trips by company, driver, or
state. A runtime crash blocks those workflows.

**Benefits:** Reliable filter state across every list resource.

**Implementation:**

1. Find the upstream fix and the exception trigger (likely a null state or
   missing key during filter hydration).
2. Reproduce locally if possible (create a saved filter, navigate away, return).
3. Port the minimal fix. Do not restructure the filter pipeline.
4. Add a test that saves and reloads a filter without throwing.

### UF-021 - FK Violation on partners_partners.parent_id Editing an Employee

**Decision:** Required, P1 — data integrity  
**Upstream reference:** v1.6.0 issue #1491. Commit TBD.  
**Local state:** **Fixed 2026-10-22**

> `plugins/systems365/employees/database/migrations/2024_12_12_063353_create_employees_employees_table.php:101`
> constrains `parent_id` to `employees_employees.id`, and
> `plugins/systems365/employees/src/Models/Employee.php:169-172` defines the same
> employee-to-employee relation. `EmployeeFactory.php:43-44` was instead
> assigning user IDs; its defaults now use `null`, while an explicit manager
> uses an employee ID. The complete `FactoryTest.php` passed: 6 tests,
> 10 assertions.

Editing an employee could trigger a foreign key violation on
`partners_partners.parent_id`. The defect likely arises from the Employee
observer or partner-sync code writing a User ID into a column that expects a
Partner ID.

**Why DEKA ERP needs it:** Saving an employee with a manager selection
currently risks a FK constraint error that aborts the save silently or with
a 500.

**Benefits:** Reliable employee editing across all HR workflows.

**Implementation:**

1. Trace the upstream commit to identify which column receives the wrong ID type.
2. Check local `Employee` model, its observer, and any
   `partner_id` / `parent_id` assignment path.
3. Apply the fix and add a factory test that creates an employee with a manager
   and persists without a FK error.

### UF-022 - Currency Conversion Not Working in RFQ / Purchase Order

**Decision:** Required, P1 — financial correctness  
**Upstream reference:** v1.6.0 issue #1497, commit `a1b4679eb`.
**Local state:** **Fixed 2026-10-22**

Currency conversion was not applied when creating or editing an RFQ or
Purchase Order in a currency different from the company's base currency.

**Why DEKA ERP needs it:** DEKA ERP companies can operate in multiple
currencies. Incorrect conversion produces wrong committed costs and payable
amounts.

**Benefits:** Correct multi-currency RFQ and PO line totals.

**Implementation:**

1. Find the upstream fix and identify the conversion call that was missing
   or bypassed.
2. Check local `Purchase\Models\Order` / `OrderLine` and the currency-rate
   resolution path.
3. Port the fix and add a test that creates a PO in a non-base currency and
   asserts converted totals.

> The upstream form fix is applied in the monolithic local `OrderResource`:
> vendor prices and product fallback prices are converted into the selected
> order currency, and changing the order currency refreshes existing lines.
> The local `OrderCalculator` now persists the company-to-order conversion
> rate before calculating `total_cc_amount`. `OrderCurrencyConversionTest.php`
> covers company fallback, vendor prices, vendor filtering, UOM conversion,
> and the exact converted totals; it passed with 8 tests and 8 assertions on
> `aureuserp_testing_uf22`.

### UF-023 - Exception Deleting an Active Currency

**Decision:** Recommended, P2  
**Upstream reference:** v1.6.0 issue #1514. Commit TBD.  
**Local state:** **Fixed 2026-10-22**

> Individual currency delete actions already caught `QueryException` in
> `plugins/systems365/support/src/Filament/Resources/CurrencyResource.php:272-295`
> and the edit/view pages. The remaining unhandled path was the default bulk
> delete action at `CurrencyResource.php:300`; it now catches the same database
> failure and sends the existing user-facing error notification. The
> `CurrencyDeleteTest.php` bulk-action regression passed: 1 test, 7 assertions.

Deleting a currency that is still marked active (or still in use) threw an
unhandled exception instead of returning a validation error.

**Why DEKA ERP needs it:** An admin who tries to remove a redundant currency
currently gets a 500. The correct behavior is a user-facing error.

**Benefits:** Graceful error handling for an infrequent but legitimate
administrative action.

**Implementation:** Locate the upstream guard, apply it locally, and add a
test that attempts deletion of an active currency and asserts the error
message.

### UF-024 - Product Name Replaced by Variant ID After Creating Variants

**Decision:** Recommended, P2  
**Upstream reference:** v1.6.0 issue #1187. Commit TBD.  
**Local state:** **Already handled — confirmed 2026-10-22**

> `Product::generateVariants()` at
> `plugins/systems365/products/src/Models/Product.php:194-282` derives each
> variant name from `$this->name` and only writes variant records; it never
> assigns a variant ID to the parent name. `ProductVariantNameTest.php` ran
> generation twice and passed: 1 test, 2 assertions. No product code change
> was necessary.

After creating product variants, the product name field was overwritten with
the variant's internal ID.

**Why DEKA ERP needs it:** Affects the Products plugin used by Logistics
service products and any catalog item with variants.

**Benefits:** Correct product display names in all downstream resources.

**Implementation:** Find the upstream fix, check local `Product` attribute
write path, port the fix, and add a test that creates a variant and asserts
the parent product name is unchanged.

### UF-025 - Cross-company writes through a body company_id (security)

**Decision:** Adopted, P0 (user, 2026-11-16)  
**Upstream reference:** v1.7.0, PR #1575, commits `9ffd2a765`, `0b9cdc96b`
("company ID tenant isolation"; `WithinAllowedCompanies` rule,
`BelongsToCompany::assertCompanyAllowed()`, `CrossCompanyException`).  
**Local state:** **Fixed in hotfix v1.11.3 (2026-11-16), adapted, not copied**

> Our `BelongsToCompany` only filled a missing company, and API requests only
> checked that a body `company_id` exists. A user of company A could create a
> record stamped with company B, or move one there. Adapted as
> `CompanyContext::mayWriteTo()` (one rule), called from `BelongsToCompany`
> on creating and on a company_id change. Differences from upstream: staff in
> "all companies" use `seesAllCompanies()`; no acting user (jobs, console)
> passes; a company created in the request passes (`markProvisioned()`, so
> onboarding's observers work before the creator is a member). The upstream
> request rule was not added: every API write reaches the model guard, which
> answers 422. Test: support `Tenancy/CrossCompanyWriteTest`.

### UF-026 - Column sorting ignored on invoice, bill, payment and purchase lists

**Decision:** Adopted, P2 (2026-11-19)  
**Upstream reference:** issue #1671, commit `3b0ee0bf0`  
**Local state:** **Fixed in hotfix v1.12.5 (2026-11-19)**

> Seven resources ordered by id inside `getEloquentQuery()`, ahead of any
> column sort, so clicking a header changed nothing. Moved to
> `->defaultSort('id', 'desc')` on the table: accounts invoices, bills,
> payments, credit notes, refunds; purchases orders and agreements (our
> resources are monolithic, so applied by hand). Test: accounts
> `InvoiceResourceTest` "lists newest invoices first and still follows a
> column sort".

### UF-027 - Unfinished Replenishment page reachable by direct URL

**Decision:** Adopted, P3 (2026-11-19)  
**Upstream reference:** commit `bb50e2bbc`  
**Local state:** **Fixed in hotfix v1.12.5 (2026-11-19)**

> Hidden from navigation but still opened, and errored, by URL.
> `ManageReplenishment::mount()` answers 404 as upstream does. Finishing it
> belongs to the Inventory plan (`docs/completed/inventory-plan.md`).

### UF-028 - Contacts Bills tab lists every journal document of the contact

**Decision:** Adopt, P2 (2026-11-22), as hotfix v1.16.1  
**Upstream reference:** commit `dd55acdc3` (and `e53bbd756`, `4af5f31bc`)  
**Local state:** **Fixed in v1.16.1 (2026-11-22)** - `vendorBills` scoped to
`in_invoice`/`in_refund` (`PurchaseServiceProvider`); new `customerInvoices`
relation and Invoices tab (`InvoiceServiceProvider`, invoices
`CustomerResource\Pages\ManageInvoices` plus subclasses on Sales,
Accounting and Contacts). Test: purchases `ContactScreenPurchaseTabsTest`.
Child contacts are not folded into the parent's tab (the Bills tab does not
fold them either); revisit only if asked.

> Upstream fixed its partner Invoices/Bills tabs: invoice permission and a
> move-type scope. We have no partner Invoices tab, but our Bills tab
> (`purchases` `VendorResource\Pages\ManageBills`, reused on Contacts) reads
> `vendorBills`, registered in `PurchaseServiceProvider` as every `Move` of
> the partner with no `move_type` filter. Customer invoices and entries of
> that contact appear under "Bills", to anyone allowed to see bills. Fix:
> scope the relation to `in_invoice` / `in_refund`, with a test.
>
> **Also adopted (user, 2026-11-22):** a partner **Invoices** tab, as upstream
> added, built like our Bills tab: customer invoices and credit notes of the
> contact and its child contacts, gated by the invoice permission and the
> Invoices module, on Contacts and Accounting -> Customers. The customer screen
> had Bills and Purchases but no invoices.

### UF-029 - Document numbering (Sequence) screen has no policy (security)

**Decision:** Adopt, P1 (user, 2026-11-25: "Company Admin and up" may manage numbering)  
**Upstream reference:** open PR #1693 "Add authorization policy for Sequence resource" (not merged)  
**Local state:** **Fixed 2026-11-26 in hotfix v1.17.13** (commit `d72d6d4a7`;
*superseded:* "pending release"). `support` `Policies\SequencePolicy` (auto-discovered): installation
staff (Super Admin; Multi-Company Admin only in assigned companies), or a
member of the sequence's company whose role grants `<affix>_support_sequence`
there (Company Admin gets view/create/update/delete in its baseline,
`CompanyAdminRoleProvisioner::BASE_PERMISSIONS`; `erp:sync-permissions` adds
them to the existing role through `grantMissingBasePermissions()`, adding
only). Membership is checked first, because a global role counts in every
company. A shared sequence (no company) is created, changed or deleted only by
staff; bulk delete is staff only and checks each row. The create action
re-checks the submitted company (`createIn`). Shield now generates six
permissions for the resource (`support` `filament-shield.php`). Test: support
`Filament/SequencePolicyTest`. *Superseded description below:* **Open,
present locally.** `support`
`Filament\Resources\SequenceResource` (Settings group) has no policy and no
`can*()` override, and `support/src/Policies` has no `SequencePolicy`.
Filament allows every action on a resource with no policy, so any signed-in
panel user can list, edit, reset or delete document number sequences of
their company, and the shared ones (`company_id` null, which `CompanyScope`
shows to everyone and `SequenceService::next()` creates when a company has
none). Editing a shared counter changes numbering for every company that
uses it. Fix: a policy using DEKA's Shield names
(`<affix>_support_sequence`), refusal to edit a shared sequence except by
installation staff, and a test that an ordinary user is refused.

### UF-030 - A posted journal item's account changes when its product's account changes

**Decision:** Adopt, P1 (user, 2026-11-25), accounting integrity  
**Upstream reference:** open PR #1697 "Keep the account of a posted product line when the product account changes" (not merged)  
**Local state:** **Fixed 2026-11-25 in hotfix v1.17.6** (commit `2f6bbf2bb`):
upstream's guard in `MoveLine::computeAccountId()`, keyed on the stored
`parent_state` plus the move's state so the posting save still takes the
current product account. Test: accounts `Workflows/PostedLineAccountTest`.
*Superseded description below:* **Open, present locally.** `Account\Models\MoveLine::computeAccountId()`
runs on every save (see AGENTS.md, MoveLine note) and has no guard for a
posted entry. A posted line is saved again by later work, for example
reconciliation when the invoice is paid; if the product's income or expense
account was changed in between, the posted line silently moves to the new
account. The lock date only refuses this inside a locked period. Fix
(upstream's, four lines): return early when the line exists, has an account
and its move is posted; test: change a product's account, pay the old
invoice, the posted line keeps its account.

### UF-031 - Chatter followers crash on an archived (deleted) contact

**Decision:** Proposed P2 (2026-11-25)  
**Upstream reference:** open PR #1703 (not merged)  
**Local state:** **Fixed 2026-11-25 in hotfix v1.17.9** (commit `d782ae079`,
chatter 1.9.1). `Follower::partner()` and `ChatterPanel::removeFollower()`
now include soft-deleted partners, the list shows "(deleted)", and
`ChatterNotificationService` skips deleted contacts (it was also mailing
them, a local finding beyond the upstream PR). Test: chatter
`DeletedFollowerTest`. *Superseded:* "Open, present locally."

### UF-032 - Open upstream fixes to watch (not adopted)

**Decision:** Watch (2026-11-25)  
**Local state:** not checked in depth. PR #1658 (purchase line amounts at
currency precision; overlaps UF-022, which we fixed our own way), PR #1654
(guard return quantities and returns of returns; Inventory is being changed
by another developer, pass it on), PR #1655 (strict model writes, broad
refactor), issue #1684 (editing a work order crashes on a missing name),
issue #1698 (task creation needs a stage), issue #1705 (employee form
fields). Re-check when they are merged upstream.

### UF-033 - Accounting setup reports the real result (upstream #1680)

**Decision:** Partly adopted (2026-11-30)  
**Local state:** our `AccountingSetupService::setUp()` already runs in one
transaction and copies tax distribution lines (`accounts_tax_partition_lines`),
but returns only true/false. A production check on 2026-11-30 found TRACE365
(company 2) with two "15 %" taxes (ids 5, 6) from 2026-08-26, before the copy
existed, with no distribution lines: an invoice using them would show the tax
and book it to no account. Neither was on a posted document. Repaired on
production with the user's approval: the standard four lines each, on
TRACE365's own Tax Received (73) and Tax Paid (61) accounts, inserted only if
none existed; afterwards every company has zero non-group taxes without lines
(group taxes carry none by design; their children post). Remaining (P2):
upstream's result enum and row lock. The check command exists since 2026-12-01:
`php artisan accounts:check-tax-lines`.

### UF-034 - Purchase and transfer workflows outside the panel (upstream #1653)

**Decision:** Adopted (2026-12-01): 7817d3c83 and 3f77955df, names escaped.  
**Superseded local state (2026-11-30):** same defect here. `ReceiptPlanner` (line ~148),
`BackorderCreator` and `TransferWorkflow` build panel URLs for chatter with
`Resource::getUrl()`. Without panel routes (console, import, queued job) the
lookup throws and the confirmation, backorder or return fails. Adopt the
fallback: link when the route exists, plain escaped name otherwise. Upstream
also records the acting user on confirm/approve/receive/bill; check against
our `GoodsReceiver` when adopting.

### UF-035 - Reversal values per move, atomic payment reset (upstream #1644)

**Decision:** Partly adopted (2026-12-01): reversal values per move (with a
company check on the API journal, which the fix would otherwise have opened),
atomic payment registration and reset. Not adopted: the `computeAccountId()`
default-branch change and the `JournalPoster` refactor.  
**Superseded local state (2026-11-30):** not checked line by line. Upstream's new `JournalPoster`
refactor does not fit this fork as is. Its separable fixes: reversal date and
reference applied per move when reversing several (273e2580b); payment reset
to draft and unreconcile in one transaction (09ff49204, 9c30a6ec8). The same
commit's `computeAccountId()` change (keep an existing account on lines
without a display type) overlaps the AGENTS.md MoveLine trap.

### UF-036 - Panel customization hooks, optional migration registration (upstream #1666, #1691)

**Decision:** Not adopted (2026-11-30): developer tooling with no user
benefit here. #1697 merged the same day is UF-030, fixed in v1.17.6.

### UF-037 - Back-dated entry restarts the journal numbering (upstream #1796, PR #1801)

**Priority:** P0 before 2027-01-01. **Local state (2026-12-05, read in code):**
present. `Sequence::consumeNumber()` keeps one counter and one `period_key`
per journal; every journal counter in production resets yearly (37 rows).
An entry dated in another year resets the counter to 1, so in January 2027
a late 2026 invoice takes INV/2026/00001 again and the next 2027 invoice
takes INV/2027/00001 again. No unique key stops it. Production had no
duplicate names on 2026-12-05 (read-only query). **Decision:** fix as a
hotfix before year end: when the counter switches period, start from the
highest number already used in that journal and year (upstream's
`period_initial`), plus a same-name check before a number is handed out.
**Fixed 2026-12-05 (v1.18.46, hotfix):** `sequences.period_numbers` (json)
keeps the next number of every period other than the current one; only a
newer period becomes current. A number is never handed out at or below the
highest the journal's documents already use under the period's prefix
(`SequenceService::highestUsedReader()`), which covers years the counters
never saw and a next number lowered by hand. Test: accounts
`Workflows/InvoiceSequenceTest` (three UF-037 cases).

### UF-038 - Paid or in-process payments can be deleted (upstream #1794)

**Priority:** P1. **Local state (2026-12-05):** present. `PaymentPolicy::delete()`
checks only the permission and the payment pages, table and bulk action
show Delete in every state. The journal entry and its reconciliation stay
(`origin_payment_id` is null-on-delete), so the invoice stays paid with no
payment record. **Decision:** allow deleting draft payments only, in the
policy (one rule) and the API.
**Fixed 2026-12-05 (v1.18.47, hotfix):** `Payment::isDeletable()` (draft
only) in the three payment policies, the Delete buttons, the bulk delete
and a `deleting` hook (a Super Admin skips policies). There is no payment
API. Test: accounts `Workflows/PaymentDeleteTest`.

### UF-039 - Posted manual journal entries can be deleted (upstream #1726)

**Priority:** P1. **Local state (2026-12-05):** invoices, bills and refunds
already hide Delete when posted (screens, bulk and API). Manual journal
entries (`JournalEntryResource`) do not: Delete is hidden only for expense
entries, and `Move`'s deleting hook refuses only a locked month.
**Decision:** refuse deleting any posted move in `Move`'s deleting hook,
so no path can do it; reset to draft first.
**Fixed 2026-12-05 (v1.18.47, hotfix):** `Move::isDeletable()` in the
deleting hook (after the period-lock check) and on the journal entry
Delete buttons and bulk delete. Test: accounts
`Workflows/PostedEntryDeleteTest`.

### UF-040 - Validate on a transfer needs no edit right (upstream #1789, #1776)

**Priority:** P1 (security). **Local state (2026-12-05):** present.
`ValidateAction` is on the receipt, delivery, internal and dropship view
pages and is hidden only by state, so a view-only user can ship or receive
goods. The barcode Livewire screens check no permission before validating.
**Decision:** require the operation's update permission in the action and
in the barcode screens, and in the workflow service for other paths.
**Fixed 2026-12-05 (v1.18.47, hotfix):** `Operation::mayBeProcessedBy()`
on Validate and Cancel (pages and barcode screen). Not in the workflow
service: jobs and other plugins (Goods received, order from invoice)
complete transfers with no user and repeat their own checks; the API
already authorizes `update`. Test: inventories
`Workflows/TransferPermissionTest`.

### UF-041 - Other upstream issues 2026-11-28 to 2026-12-04, not yet checked

Read only by title. Already handled here: #1725 lock date (A2), #1729/#1736
new-company setup and payment methods, #1735 dashboard polling, #1783 logo
on prints, #1784 plugin install role (2026-09-20), #1765 cross-company
writes (UF-025), #1660 Octane state (no Octane here). To check: #1728
reversing a payment entry leaves the invoice paid, #1737 deleting a
reconciled payment entry crashes, #1785 two users reserving the last units,
#1788 validate ships more than on hand, #1787 scrap takes reserved stock,
#1774 deleting a ready delivery keeps the reservation, #1741-#1744 stock
count errors, #1802 changed customer keeps the old delivery address, #1791
default tax ignores "tax included", #1723/#1727/#1775/#1722 accounting
reports, #1730 a user manager making themselves Admin, #1739/#1732 archived
contacts, #1731 distance unit (compare UF-003). Merged #1658 (purchase line
precision, UF-032) and #1655 (strict mass assignment) also to compare.

### UF-042 - Locked dependencies with known security advisories (2026-12-11)

**Decision:** Required, P1 security. **User 2026-12-11:** update after plan
11 IZ-8 ships.
**Local state:** done 2026-12-13 (hotfix v1.21.7). Before: `composer audit --locked` reported 101 advisories in 25
packages. The ones that reach DEKA: Filament 5.7.6 (fixed in 5.12.1):
mounted action authorization bypass, RichEditor script execution, export
formula-injection bypass, hidden pivot attributes in UI state; Livewire 4.3.4
(fixed in 4.4.8): `#[Authorize]` bypass; Laravel 13.21.1 (fixed by 13.46):
denial of service through a crafted JSON body and extreme numeric exponents;
Symfony http-foundation, http-kernel, routing, mailer, mime, yaml,
filesystem; Guzzle; league/commonmark; phpoffice/phpspreadsheet. The one
marked critical, Laravel TokenGuard bypass (CVE-2026-114509), does not apply:
DEKA has no `token` guard (Sanctum, PostgreSQL).
**How:** smallest explicit package set, never a broad
`--with-all-dependencies` refresh; re-diff the three local Filament view
overrides; every suite; `composer audit --locked` clean; hotfix.
*Updated 2026-12-11 (applied locally, suites running):* 102 packages, no
major version: Laravel 13.21.1 → 13.46.0, Filament 5.7.6 → 5.12.5,
Livewire 4.3.4 → 4.4.12, Guzzle 7.18.0, league/commonmark 2.10.12, Carbon
3.15.2, PhpSpreadsheet 1.30.9, Symfony 7.4.26 (held on 7.4: `--with
symfony/<pkg>:~7.4.0`, Symfony 8 is a major), brick/math held on 0.18,
guzzlehttp/uri-template held on 1.x. Two new transitive packages
(symfony/polyfill-time, composer/class-map-generator). `composer audit
--locked`: 101 advisories → 4, all in dev-only `laravel/boost` 2.4.13 and
`laravel/mcp` 0.9.1 (`packages-dev`, never installed in production; their
fixes need laravel/mcp 1.x, a major, left for a separate change).
Filament overrides re-diffed against v5.7.6 → v5.12.5: sidebar group
rebuilt on 5.12 keeping only our item-icon change; the summary-row override
**removed**, because 5.12 now applies each column's responsive classes in
the summary row itself (the bug it fixed; `InvoiceResourceTest` "hides
summary cells together with the columns hidden on narrow screens" passes on
the vendor view); sidebar and topbar kept as they are (DEKA layouts; 5.12
adds keyboard focus handling and a mobile backdrop there, not needed by our
markup). Filament 5.12 ignores a sort on a toggled-hidden column, so tests
that sort one now show the columns first (`toggleAllTableColumns()`). Note:
composer's 300 s unzip limit fails on the Windows bind mount; finish with
`COMPOSER_PROCESS_TIMEOUT=0 composer install --no-scripts`.
*Updated 2026-12-12 (suite results):* two behaviour changes found.
(1) **Notifications before a redirect were lost.** `AppServiceProvider`
carried upstream's Livewire `dehydrate` hook that moved
`filament.notifications` to `filament.claimed_notifications` on a redirect,
the key Filament 5.7 read afterwards. Filament 5.12 keeps notifications in
a mailbox addressed by `filament.notifications.mailbox` and publishes them
before a redirect itself; pulling the parent key deleted that address, so
every notification sent just before a redirect (converted, saved, refused)
vanished. Hook removed with a why comment. Pinned by sales
`ConvertToInvoiceTest` "only confirms when nothing can be invoiced yet",
which asserts the notification and the redirect together. (2) Livewire 4.4
answers a record outside a page's query with a 404 response in tests
instead of throwing `ModelNotFoundException`; nine "refuses to open another
company's ..." page tests now `assertNotFound()`. The refusal itself is
unchanged. (3) **Every company page answered 403.** Filament 5.12 checks
a relation manager's access when it mounts, including the copies embedded
in the company page's tabs. Security's `BranchesRelationManager` inherited
the default (`viewAny` on support's Company, a permission never generated
because support's resource is not discovered), so the Super Admin was
refused. It now answers with the company's own `view` policy, the rule
that opens the page. Pinned by platform-billing `CompaniesListTest` "opens
a company on tabs ...". (4) Filament 5.12 no longer runs a link action
(one with a URL) when a test calls it; the read-only test for the calendar
Create button now saves through `CreateCalendar`, the page the button
opens. Also fixed a pre-existing flaky test (sales `SalesDashboardTest`
"ranks top quotations ...": `CompanyFactory` picks a random currency, so
one run in three it matched the foreign order's).
(5) **Card lists answered 500.** Filament 5.12's `getVisibleColumns()`
checks each column with no record, and a column now also asks its layout
(`Stack`) whether it is hidden, so every layout `visible()` closure runs
once with a null record (5.7 never asked the layout there). PartnersTable
read the record in those closures: the Contacts list and every customers
and vendors list built on it (Accounting, Invoices, Purchases, Sales),
Employees and Projects would have answered 500. Found by the
customer-messages contacts-list test and the structure snapshot, which
recorded the error on 66 columns. Each layout closure now treats a missing
record as visible (`blank($record) || ...`), the 5.7 meaning, so the
columns inside stay searchable; Departments, Candidates and Job positions
were null-safe but returned false, which in 5.12 would silently have
dropped their manager and company columns from search. Website's portal
column likewise. Pinned by customer-messages `ContactsListTest` "opens the
contacts list and still searches the email inside a card" and by the
structure snapshot fixtures, unchanged from 5.7.

### UF-043 - Upstream fixes merged 2026-12-11 (review of #1716 to #1793)

**Decision:** agent decisions on the user's standing instruction
(2026-12-11: "check upstream for any bugs we may need to fix on our side",
"make recommended decisions"). Each fix is ported by hand into
`Systems365\`, with a test, and ships as a hotfix.
**Local state (2026-12-11):**

| Item | Upstream | Bug in DEKA | Severity | Decision |
|---|---|---|---|---|
| UF-043a | #1716 | Confirming a quotation with a delivery date crashes (`commitment_date` not cast, `subDays()` on string) | P1 | Done 2026-12-11 (v1.21.6) |
| UF-043b | #1768 | A done stock move line can be deleted; reservation released and stock drifts | P1 | Done 2026-12-11 (v1.21.6): `deleting` guard + hide Delete |
| UF-043c | #1793 | Deleting a ready transfer leaves its moves reserved | P1 | Done 2026-12-11 (v1.21.6): cancel open moves on delete |
| UF-043d | #1772 / #1769 | Products API: missing `uom_id` answers 500; `category_id` and `tags.*` accept another company's rows | P2 tenant | Done 2026-12-11 (v1.21.6) |
| UF-043e | #1718 | Quotation expiration date hidden on edit | P3 UX | Done 2026-12-11 (v1.21.6) |
| UF-043f | #1770 | Changing a confirmed order's delivery date does not move its open delivery | P3 | Adopt after UF-042 |
| UF-043g | #1756 | Archived contacts vanish from Partner Ledger, aged-report filters and document relations | P2 | Adopt after UF-042 (`withTrashed()` on reads only; never email an archived contact, UF-031) |
| UF-043h | #1755 | Turning Reset password off does not turn it off (route cache, duplicate `passwordReset()`) | P2 security setting | Adopt after UF-042, per-request check |
| UF-043i | #1757 | Aged receivable/payable ignore the as-of date | P2 | Deferred: conflicts with the Monthly summary protected decision ("does not reconstruct historical balances"); needs the user |
| - | #1759 | Payment-method lines on bank/cash journals | - | Already present (`2026_11_19_000001`) |
| - | #1823, #1694, #1764, #1715, #1714, #1701, #1758 | CRM, POS, features, CI | - | Not applicable |

### UF-044 - Upstream review 2026-12-17 (merged #1719; open issues and PRs #1787 to #1866)

Upstream `master` at `e80dcb70c`: one PR merged since `69300d43f` (#1719).
The rest are open issues and fix PRs, read through the GitHub API and checked
against develop by two read-only reviewers (2026-12-17). Not built yet:
waiting for the owner's go-ahead.

| ID | Upstream | Finding here | Severity | Local state |
|---|---|---|---|---|
| UF-044a | #1816 | A view-only user can Confirm, Cancel, Reset to draft, Set as checked and Reverse invoices, bills, credit notes and journal entries, and Confirm, Cancel or Reset a payment, from the view pages; Print & Send also confirms a draft. Actions hide by state only; `MoveWorkflow` and `AccountManager` check nothing. The API already authorizes `update`; Pay is already gated (`QuickPayment::mayRecordPayment()`) | P1 security (same company) | **Fixed 2026-12-17** (`hotfix/uf-044-accounts`): one rule, `Account\Support\DocumentEditAccess::mayChange()` (the page resource's `canEdit()`, else the `update` policy), on each action through Filament's `authorize()` and again inside each action; Reverse and Print & Send on a draft ask the same rule. Test: accounts `Filament/ViewOnlyDocumentActionsTest` |
| UF-044b | #1813 | Unlink and Add in the invoice totals box (`InvoiceSummary.php:72-103`) check no permission and take `partial_id` / `lineId` from the request without tying them to the invoice on screen; an unknown id gives a 500 | P1 | **Fixed 2026-12-17** with UF-044a: same rule, and only ids from the invoice's own reconciled / reconcilable lists are accepted; anything else is one warning, never a 500. Same test file *Review 2026-12-18:* `Move::getReconcilablePayments()` now filters on the invoice's company, so "All companies" mode no longer offers another company's credit. Test: `Workflows/ReconcilablePaymentsCompanyTest` |
| UF-044c | #1853, PR #1858 | Manufacturing: a view-only user (the Production operator template holds manufacturing VIEW) can Confirm, Cancel, Plan, Unplan, Start and Done an order and Start, Pause, Done work orders | P1 security (same company) | **Fixed 2026-12-17** (branch `hotfix/uf-044-operations`): `->authorize('update')` on the six order actions and the three work-order actions in the order form and the work-order list; test `ManufacturingOrderActionPermissionTest` |
| UF-044d | #1728 (UF-041) | Reversing a reconciled journal entry with cancel deletes partials bare (`MoveWorkflow::reverse()`), so the invoice stays Paid while the ledger says owed | P1 money | **Fixed 2026-12-17** (`hotfix/uf-044-accounts`): each partial goes through `Reconciler::unReconcile()`. Also found: the reversal of a journal entry repeated its amounts (only `balance` was flipped; posting recomputes it from debit and credit), so debit and credit are now swapped too. Test: accounts `Workflows/ReverseReconciledEntryTest` |
| UF-044e | #1791 (UF-041) | A tax saved through the form gets `price_include_override = DEFAULT`, which `Tax.php:137-141` reads as "excluded", ignoring the company's Tax included setting | P1 money for tax-included companies | **Fixed 2026-12-17** (`hotfix/uf-044-accounts`): null and DEFAULT both follow the company setting. Test: accounts `Workflows/TaxIncludedDefaultTest`. **Recorded, not changed:** `TaxesSettings` still resolves the session's company, not the tax's; switching context inside a model accessor is not small or safe (`CompanyContext::runFor()` intersects with the actor's memberships). Documents are computed in their own company's session in practice. Known limit (pre-existing, not widened): the setting is read through `CompanyAwareSettingsRepository`, so a company without its own row inherits the default company's choice. *Review 2026-12-18:* recompute could rebook a posted invoice under the new reading; a posted invoice now keeps its booked lines (`MoveCalculator::keepsBookedLines()`). Test: `Workflows/PostedInvoiceKeepsBookedLinesTest` |
| UF-044f | #1809, PR #1862 | New payment: Receive/Send toggle can be cleared; a payment with no type posts as a supplier entry of 0.00 | P1 money | **Fixed 2026-12-17** (`hotfix/uf-044-accounts`): type required on the form, Customers/Vendors create pages set `partner_type` (`CreatePayment::$partnerType`), `PaymentRegistrar::postPayment()` refuses an empty type. No direct payment-create API exists (register-payment derives the type from the invoice). Test: accounts `Workflows/PaymentTypeTest` |
| UF-044g | #1787, PR #1852 (UF-041) | Scrap takes stock reserved for a delivery (`Scrap.php:191-211` ignores `reserved_quantity`, no lock) | P1 stock | **Fixed 2026-12-17** (branch `hotfix/uf-044-operations`): scrap row and quant locked, `releaseCompetingReservations()` after the move lines; tests in `Workflows/ScrapTest` |
| UF-044h | #1785 (UF-041) | Two users reserving at once can both get the last units: `planReservation()` reads without a lock | P2 (P1 under load) | **Fixed 2026-12-17** (branch `hotfix/uf-044-operations`): quants locked in id order in `planReservation()`, `MoveReserver::reserve()` in a transaction; test `Workflows/ReservationLockTest` |
| UF-044i | #1788 (UF-041) | Validating ships more than on hand, stock goes negative (`MoveCompleter.php:86-93`) | P2 | **Fixed 2026-12-17** (owner: warn, still allow; branch `hotfix/uf-044-operations`): `TransferValidator::shortfalls()` and a confirmation on Validate; protected decision in AGENTS.md; test `Workflows/NegativeStockWarningTest` |
| UF-044j | #1802 (UF-041) | Changing the customer of a saved quotation keeps the old delivery and invoice addresses (`Order.php:289-309`) | P2 | **Fixed 2026-12-17** (branch `hotfix/uf-044-operations`): `Order::resetAddressesForNewCustomer()` in the saving hook, draft and sent only; test `Filament/QuotationCustomerChangeTest` |
| UF-044k | #1866 | Choosing a customer clears a payment term (and salesperson) already picked on a new quotation; the required term then fails the save. Same pattern on invoice, bill and purchase order forms | P2 | **Fixed 2026-12-17** (branch `hotfix/uf-044-operations`): term (and quotation salesperson) set only when the contact has one, on quotation, purchase order, invoice and bill forms; test `Filament/QuotationCustomerChangeTest` |
| UF-044l | #1854 | A work order can start while the step before has not started | P2 | **Fixed 2026-12-17** (branch `hotfix/uf-044-operations`): `WorkOrder::start()` refuses while an earlier step is unfinished (`unfinishedEarlierSteps()`), Start hidden in the order form and the work-order list; tests in `Workflows/WorkOrderTest` |
| UF-044m | #1810 (half) | Print & Send reports success when no recipient has an email, and on a draft still confirms it first | P2 | **Fixed 2026-12-17** (`hotfix/uf-044-accounts`): `MoveWorkflow::emailableRecipients()` asked before any confirm and in `sendByEmail()`; nobody means a warning, no chatter, no confirm; success names who was emailed. (Cancelled invoices already hidden, v1.18.41.) Tests: accounts `Workflows/InvoiceEmailMessageTest` |
| UF-044n | #1865 | Default journals carry colour "11" / "0", so their edit form refuses to save, in every company | P2 | **Fixed 2026-12-17** (`hotfix/uf-044-accounts`): seeder null, factory hex, accounts migration `2026_12_17_000001_clear_invalid_journal_colors`. Test: accounts `Workflows/JournalColorTest` |
| UF-044o | #1719 | Chatter slide-over has no close button and no phone back navigation | P3 (P2 on phones) | **Fixed 2026-12-17** (branch `hotfix/uf-044-operations`): Blade change only (close button, back navigation, wrapping header), no upstream theme CSS; test `ChatterPanelCloseTest` |
| UF-044p | #1857 | Variant generation looks up each existing combination separately (n²) | P3 perf | Optional port |
| UF-044q | - | Invoices "Not secured" tab filters on `inalterable_hash`, which nothing writes, so it is always empty | P3 | **Removed 2026-12-17** (owner: remove the tab; `hotfix/uf-044-accounts`). Test: accounts `Filament/InvoiceListTest` |
| UF-044r | - (found while fixing UF-044g) | Scrap: the Validate button on the view and edit pages (`ScrapResource/Pages/ViewScrap.php`, `EditScrap.php`) has no permission check, so a user who may only view scraps can validate one and take stock out. The API (`ScrapController::validateScrap()`) already authorizes `update` | P1 security (same company) | **Fixed 2026-12-18** (branch `hotfix/uf-044-operations`): `->authorize('update')` on Validate in `ViewScrap.php` and `EditScrap.php`; test `Filament/ScrapValidatePermissionTest` |
| - | #1806, #1864, #1737, #1730 | Overdue tab with partly paid; "Paid on" day; deleting a reconciled posted entry; a user manager making themselves Admin | - | Already fixed here |
| - | #1860, #1855, #1856, #1851 | Plugin availability resolver (Octane), Point of Sale | - | Not applicable |

**UF-041, the last unchecked items (checked 2026-12-19, every one read against our code).** Details and tests: `docs/change-log.md`, 2026-12-19.

| Upstream | Finding | Local state |
|---|---|---|
| #1723 | Balance Sheet added a loss to equity | **Fixed 2026-12-19**. Also ours: earnings were split at today's 1 January, not the report date's year |
| #1727 | Profit & Loss dropped the sign of an account | **Fixed 2026-12-19** |
| #1775 | General Ledger left out an account that moved and ended on zero | **Fixed 2026-12-19** |
| #1722 | Ageing: instalments aged from the last due date | **Fixed 2026-12-19** (pages and monthly summary share `AgedBalanceReport::referenceDate()`) |
| #1722 | Ageing: "As of" a past date shows today's unpaid amounts | **Open, owner's decision**: not rebuilding past balances is a recorded rule (2026-11-30, backlog G) |
| #1741, #1743 | A count applied after stock moved booked the old difference; adjustment location overwritten | **Fixed 2026-12-19** |
| #1742 | A count below what is reserved keeps the full reservation | **Deferred, P3**: validating such a delivery already warns and names the shortage (UF-044i) |
| #1744 | Deleting a done stock line | Already fixed (UF-043b) |
| #1732, #1739 | Documents of a deleted contact lose its name, preview fails | **Fixed 2026-12-19**. No warning was added on delete: nothing is lost any more |
| #1731 | Employee save fails on the distance unit | Already fixed (UF-003) |

### UF-045 - Upstream review 2026-12-29 (master to `7625e8c49`, v1.8.1; issues and PRs to #2006)

Upstream `master` at `7625e8c49` (106 commits since `e80dcb70c`, v1.8.1
released 2026-12-29). Merged PRs read and checked in code by a read-only
reviewer; a-d confirmed in DEKA's code by hand. Owner (2026-12-29): fix a-d
and ship them with the demo hotfix; e-g go to the next monthly release.

| ID | Upstream | Finding here | Severity | Local state |
|---|---|---|---|---|
| UF-045a | #1979 | `AcceptInvitation::$invitation` was a public Livewire property without `#[Locked]`, and `create()` reads the invitation again by it. Anyone holding one valid signed link could switch the id to another pending invitation (ids are sequential) and accept it, taking that person's account in their company | **P0 security** | **Fixed 2026-12-29** (unreleased): `#[Locked]`; a tampered update answers 400. Test: security `CompanyAdministratorInvitationTest` "refuses to switch an open invitation page to another pending invitation" |
| UF-045b | #1981, #1880 | Plugins page Install and Uninstall checked only the module's state, so any role holding the Plugins page could install, or uninstall and drop a module's tables for every company, also by a crafted Livewire call | P2 security | **Fixed 2026-12-29** (unreleased): Super Admin only, `PluginResource::mayInstallOrUninstall()` on `authorize()` and again inside the action and `uninstallPlugin()`. Test: plugin-manager `InstallInBackgroundTest` "refuses install and uninstall to anyone but a Super Admin ..." |
| UF-045c | #1980 | Password-reset links were built from the request's host, so a forged Host or X-Forwarded-Host header could mail a valid reset token to another site | P1 hardening | **Fixed 2026-12-29** (unreleased): `URL::formatHostUsing` in `AppServiceProvider` gives only `filament.*.auth.password-reset.reset` the configured `APP_URL`; an invalid `APP_URL` refuses to send. Test: security `PasswordResetLinkTest` |
| UF-045d | #1947, PR #1986 | Support `BankPolicy` asked for misspelled permissions (`view_any_supporbank`, `view_support_acbank` and six more), so the Bank API refused people holding the real `<affix>_support_bank` rights; its API tests pinned the misspellings | P2 | **Fixed 2026-12-29** (unreleased): the generated names; `BankTest` inverted. Contacts and partners `BankPolicy` were already right |
| UF-045e | #1857 | Generating variants queried existing combinations once per candidate (100 variants: 5,050 queries) | P3 performance | **Fixed 2027-01-01 (unreleased)**: one-query combination index in `Product::generateVariants()`. Test: products `Workflows/VariantGenerationQueryTest` "reads existing variant combinations once when regenerating 24 variants, and adds no duplicates" |
| UF-045f | #1702 (part) | Archived variants are offered in product pickers (Add quantity, packaging) | P3 | **Fixed 2027-01-01 (unreleased)**: hiding only (Add quantity, packaging); the header-button move not ported. Tests: inventories `Filament/QuantityResourceTest` "offers active products but not archived variants in the Add quantity product picker", products `Filament/PackagingProductPickerTest` "offers active products but not archived variants in the packaging product picker" |
| UF-045g | #1879 | Filament 5.12.7 | P3 | **Fixed 2027-01-01** (unreleased): filament/* 5.12.5 to 5.12.7 (12 packages, nothing else); sidebar group, sidebar and topbar views unchanged upstream between the tags, the table repeater markup in `Repeater.php` changed only by refactors; public Filament assets republished (app.css, file-upload.js, select.js x2). Tests: manufacturing BillOfMaterialComponentPickerTest, support SequencePolicyTest and SidebarScrollbarTest, invoices OverviewTest, 43 passed |
| - | #1700 | Nested branches in the company switcher | - | **Later**: only staff switch companies; consider with CR-12 DEKA Admin |
| - | #1860, #1712 | Plugin availability resolver; POS session picker | - | **Not applicable**: our per-company grants already decide availability; POS not installed |

Open upstream issues read by title only, **not yet checked in our code**
(next session): P1 tenant or security #1894 (accounts of other companies
visible), #1883, #1875, #1948 (chatter attachments without sign-in), #1916,
#1946, #1885, #1889/#1887/#1899/#1882/#1881/#1929 and PR #2001 (view-only
record actions), #2006; P1 money #1890, #1893, #1935/#1867/PR #1994, #1925
(Dozens invoiced 12 times), #1924/#1888/#1926, #1913, #1928, #1905,
#1908/PR #1987, #1874, #1869, #1958, #1906 (likely covered by
`ReceiptPlanner`); P2 #1909, #1904, #1898, #1903, #1868, Time Off
#1918-#1922 and #1949-#1952, Projects #1900-#1902, #1940, #1941,
Recruitment #1944, #1945, #1912. Already fixed here: #1892, #1891, #1873,
#1923, #1968, #1917, #1967, #1953 (tokens expire), #1934 (API rate limit).

Owner decisions (2026-12-29) on the open list above, to build with batch 2
(money): #1893 a duplicate vendor bill reference (same company, same vendor,
same reference, ignoring case) **warns and still allows**, like negative
stock; never a refusal. #1909 purchase order approval over the limit gets
**its own permission** ("approve purchase orders", held by the Purchase
Manager template and Company Admin, checked in the order's company); it no
longer follows the visibility setting, which is `global` by default and made
approval a no-op. Batch 1 (security: #1894/#1883, #1885, #1875, #1887,
#1882) started the same day as UF-046.

### UF-046 - batch 1 security fixes (read-only review 2026-12-29)

Upstream issues confirmed in our code by a read-only review on 2026-12-29 and
fixed on branch `fix/uf-046-batch1`. Details: `docs/change-log.md`, 2026-12-29.

| ID | Upstream | Finding here | Severity | Local state |
|---|---|---|---|---|
| UF-046a | #1894, #1883 | `CompaniesScope` and `owned_by_company()` kept a record "with no company" through `orWhereDoesntHave('companies')`, but that subquery is narrowed by `AllowedCompanyScope` to the user's memberships, so an account linked only to another company looked shared and was offered in journal-entry pickers, `Account::resolveForCompany()` and the payment-term fallback in `MoveLine::computeAccountId()` | P1 tenant leak | **Fixed 2026-12-29 (unreleased)**: the "no company" test lifts `AllowedCompanyScope` in all three places, and a `MoveLine` saving guard refuses an account not owned by the line's company (`CrossCompanyException`). Test: accounts `Tenancy/AccountCompanyIsolationTest` Follow-up 2026-12-30: the contact form's receivable/payable lists and defaults and bank reconciliation's account list had their own copy of the old check; they now call `owned_by_company()` (accounts `AccountCompanyIsolationTest`, `CompanyDependentAccountsTest`, accounting `BankReconciliationTest`: 45 passed). 38 production lines on company 1's receivable moved to their own company's (`docs/change-log.md`, 2026-12-30). |
| UF-046b | #1885 | Website portal actions (grant, change password, send reset, revoke) on a contact were gated by the module only | P1 security (same company) | **Fixed 2026-12-29 (unreleased)**: `->authorize('update')` (the contact's policy) and the same check inside each action. Test: partners `Filament/PortalAccessPermissionTest` (Website has no test suite) |
| UF-046c | #1875 | `CurrencyRate` had no company scope; the rates API listed, showed, changed and deleted any company's rate for anyone who could see the currency | P1 tenant leak | **Fixed 2026-12-29 (unreleased)**: `BelongsToCompany` with `autoAssignsCompany()` false (shared rates stay shared); the API answers 404 for another company's rate; `Currency::resolveRate()`, `canConvertTo()`, `SaleCurrencyQuestion` and `ExchangeRateSync` read past the scopes for the company they are given. Tests: support `API/V1/CurrencyRateCompanyTest`; accounts `Workflows/CurrencyRatePrecisionTest` |
| UF-046d | #1887 | Purchase order actions (Confirm, Cancel, Draft, Lock, Unlock, Send, Create bill) checked only the state | P1 security (same company) | **Fixed 2026-12-29 (unreleased)**: one rule, `Purchase\Support\OrderEditAccess::mayChange()` (the record's `update` policy), on each action's `authorize()` and again inside. The approval rule (`canApprove`) is unchanged. Test: purchases `Filament/PurchaseOrderActionPermissionTest` |
| UF-046e | #1882 | Time off Approve/Refuse (list), and allocation Approve/Refuse (list and edit page) were hidden by state only | P1 security (same company) | **Fixed 2026-12-29 (unreleased)**: `->authorize('update')` and the inner check on each; Delete on the time off list asks `delete` explicitly. Test: time-off `TimeOffApprovalPermissionTest` |

### UF-047 - batch 2 money fixes (2026-12-30)

Upstream issues from the UF-045 open list, each read upstream and checked in
our code, fixed on branch `fix/uf-047-batch2` with the owner decisions of
2026-12-29. Details: `docs/change-log.md`, 2026-12-30.

| ID | Upstream | Finding here | Severity | Local state |
|---|---|---|---|---|
| UF-047a | #1893 | No check on a repeated vendor Bill Reference: the same vendor invoice could be posted and paid twice | P1 money | **Fixed (unreleased), owner: warn and still allow**: `Account\Support\DuplicateBillReference` (same company, same vendor, same type, reference ignoring case and spaces, not cancelled, read past the scopes); Confirm's dialog names the other bills and still posts. Test: accounts `Workflows/DuplicateBillReferenceTest` |
| UF-047b | #1909 | `OrderWorkflow::canApprove()` read the user's record visibility; `global` is the default since 2026-09-28, so every buyer approved over the limit | P1 money / control | **Fixed (unreleased), owner: own permission**: `approve_purchase_purchase::order` (Shield affix `approve` on `PurchaseOrderResource`), one rule `Purchase\Support\OrderApprovalAccess` (shared `ChecksCompanyPermission`, order's company, membership first), used by Confirm, the workflow, the app approvals and `/me`. New **Purchase Manager** template holds it (extra), Company Admin baseline holds it; security migration `2026_12_30_000001` gives an existing Purchase Manager role it once. Tests: purchases `Workflows/OrderApprovalPermissionTest`, `API/V1/OrderApprovalTest` (dataset inverted) |
| UF-047c | #1888 | `Invoicer::createInvoiceLine()` `sync()`ed the order line's invoice link, dropping the earlier invoice | P1 money | **Fixed (unreleased)**: `syncWithoutDetaching()`; the line quantity is `qty_to_invoice` under both policies. Test: sales `OrderInvoicingTest` "keeps the first invoice counted ..." |
| UF-047d | #1925 | Ordered-quantities invoice used `product_uom_qty` (the stock unit: 24 Units) on a per-Dozen line; statuses compared line-unit quantities with it | P1 money | **Fixed (unreleased)**: in this fork `product_qty` is the line's own unit and `product_uom_qty` the product's (inverse of Odoo); every invoicing quantity and status in sales `OrderCalculator` now uses `product_qty`. Test: sales `OrderInvoicingTest` "invoices a line sold in another unit ..." |
| UF-047e | #1905 | `Biller::createBillLine()` put `abs(qty_to_invoice)` on every line, so returned goods were billed again | P1 money | **Fixed (unreleased)**: each line keeps its sign against the document (negative line on a bill, positive on a refund). Test: purchases `OrderBillingTest` "credits goods returned after billing ..." |
| UF-047f | #1924 | A credit note is not attached to its order (only its lines are linked), so confirming a lowered credit note recomputed no order | P1 money | **Fixed (unreleased)**: `ComputeSaleOrderFromMoveListener` also recomputes the orders of the reversed invoice. The credit note stays unattached on purpose (attaching it would take it out of `DirectInvoices`). Test: sales `OrderInvoicingTest` "counts a partial credit note ..." |
| UF-047g | #1890 | A customer invoice's accounting date (`date`) was the day it was typed; its number took that day's year | P1 money | **Fixed (unreleased)**: `Move::computeSaleAccountingDate()`: a draft sale document is booked on its invoice date (create and save); posted documents and vendor bills untouched; a back-date into a locked month is still refused by `PeriodLock`. Tests: accounts `InvoiceSequenceTest` "books a back-dated customer invoice ...", "keeps the accounting date a vendor bill was given" |
| UF-047h | #1928 | Generated variants got no sales or purchase taxes, so they were sold without VAT | P1 money | **Fixed (unreleased)**: Accounts listens to a variant's `created` and copies the parent's taxes (own company or shared only) and invoicing policy when the variant has none (`Account\Models\Product::inheritParentTaxes()`); Products still never names Accounts. Existing variants are not repaired. Test: accounts `Workflows/VariantTaxesTest` |
| UF-047i | #1868 | `Order::checkSnUniqueness()` read a `quantity` column move lines do not have, and compared a line with itself | P2 | **Fixed (unreleased)**: `qty`, and the closure no longer shadows the line. Test: manufacturing `ManufacturingOrderTest` "checks a new serial number ..." |

### UF-048 - batch 3 (2026-12-30)

View-only action and chatter fixes from the UF-045 open list, on branch
`fix/uf-048-batch3`. Details: `docs/change-log.md`, 2026-12-30 (UF-048).

| ID | Upstream | Finding here | Severity | Local state |
|---|---|---|---|---|
| UF-048a | #1946 | Saved-view Edit, Replace and Delete took any view id from the request: another user's private view could be read, renamed, made public or deleted | P2 security | **Fixed (unreleased)**: `TableView::ownedByCurrentUser()` (404 when not yours) in every write action. Test: table-views `SavedViewOwnershipTest` |
| UF-048b | #1916 | Chatter Mark as done, Edit and Cancel activity, and (crafted) Delete message had no permission check | P2 security | **Fixed (unreleased)**: `Message::mayChangeActivity()` (assignee, scheduler or editor of the record) and `mayBeDeletedBy()` (author's own note, never a history row). Test: chatter `ChatterChangeRightsTest` |
| UF-048c | #1889 | Quotation/order Cancel, Send by email, Lock, Back to quotation and Create invoice were hidden by state only (Confirm was already guarded) | P1 security (same company) | **Fixed (unreleased)**: each also asks `ConfirmAction::mayConfirm()` (resource `canEdit`). Test: sales `QuotationResourceTest` "hides cancel, email and lock ..." |
| UF-048d | #1899 | Task list state icon and priority star saved the task for a view-only user | P2 security | **Fixed (unreleased)**: `->authorize('update')` and an update check in the star. Test: projects `TaskListChangeRightsTest` |
| UF-048e | #1881 | Applicant Create employee, Refuse, Restore and state were offered to a view-only recruiter; Create employee made an employee | P2 security | **Fixed (unreleased)**: `->authorize('update')`; creating an employee also needs `create` on Employee. Test: recruitments `ApplicantActionRightsTest` (asks the two policy questions; the button wiring is reviewed, not executed, because the recruitment factories cannot build an applicant) |
| UF-048f | #1945 | Refuse with Notify on and no email saved the refusal, then the mail failed silently | P3 | **Fixed (unreleased)**: Email To required (and an address) while Notify is on. Not separately tested (form rule) |
| UF-048g | #2006 | `/admin/email-verification/prompt` answered 500: the user model is not `MustVerifyEmail` | P3 | **Fixed (unreleased)**: `->emailVerification()` removed from the admin panel; turning verification on is an owner decision. Test: support `Http/EmailVerificationPromptTest` |
| - | #1948 | Chatter attachments on the public disk | - | **Not applicable in production**: the public disk is `tenant-s3`; files are served only by `/secure-storage` (`auth` + company membership). Residual, owner decision: any member of the company can open a file by link, not only those who may view the record. *Superseded 2026-12-31: built as UF-049a below* |
| UF-049a | #1948 | Any member of the company could open a chatter attachment by its (guessable) link without the right to view its record | P2 security (same company) | **Fixed (unreleased, branch `fix/uf-049-attachments-returns`)**: route `chatter.attachment`, `Attachment::mayBeDownloadedBy()` (record read past the scopes, company in `allowedIds()`, record policy `view()` asked directly), one 404, always a download with nosniff and a sandbox CSP; `/secure-storage` refuses stored chatter attachments (`CompanyStorage::serveOnlyThroughOwnRoute()`). No file moved. Test: chatter `AttachmentAccessTest` |
| UF-049b | #1926 | A return of goods already invoiced gave no hint that a credit note is due | P3 | **Fixed (unreleased, same branch)**: prompt only, `Sale\Listeners\PromptCreditNoteAfterReturn` on `OperationDone`, for someone who may change the invoice; the button opens the invoice's own credit dialog (`CreditNoteFromInvoice::issue()`). Test: sales `Workflows/ReturnCreditNotePromptTest` |
| - | #1929 | POS refunds by a view-only user | - | **Not applicable**: POS is not installed |
| - | PR #2001 | Umbrella PR for the view-only actions | - | Covered by UF-046b/d/e and UF-048b..e for the plugins we ship |

Checked and **not built in this batch** (apply here, need a larger change or an
owner decision; see the batch 3 handoff in `docs/change-log.md`): #1935/#1867/PR
#1994, #1926, #1913, #1908/PR #1987, #1874, #1869, #1958, #1906, #1904, #1898,
#1903, Time Off #1918-#1922 and #1949-#1952, Projects #1900-#1902, #1940, #1941,
Recruitment #1944, #1912, and UF-045e/f/g.
Owner decisions, 2026-12-31:
- #1948: yes. Serve chatter attachments only to people who may view their
  record (a route that asks the record's view policy). To build.
- #1926: yes. After a return of goods already invoiced, prompt for a credit
  note. To build.
- #1958: no. Drafts keep their current numbering (modern-number rules stand).
- #1935/#1867/PR #1994: no. A posted payment keeps its status; bank matching
  stays a separate step.
- Time Off #1918-#1922, #1949-#1952: wait for upstream fixes, then port them.

### UF-050 - batch 4 (2026-12-31)

The UF-048 "not built" list, on branch `fix/uf-050-batch4`. Details:
`docs/change-log.md`, 2026-12-31 (UF-050).

| ID | Upstream | Finding here | Severity | Local state |
|---|---|---|---|---|
| UF-050a | #1913 | Cancelling a sales order left its draft invoice postable | P1 money | **Fixed (unreleased)**: `OrderWorkflow::cancel()` cancels the order's draft invoices (posted ones untouched); the reset-to-draft path keeps its own invoice. Test: sales `Workflows/CancelledOrderInvoiceTest` |
| UF-050b | #1908, PR #1987 | A purchase line's quantity change replaced the agreed price, also on billed lines | P1 money | **Fixed (unreleased)**: `OrderResource::repricesOnQuantityChange()`. Test: purchases `Workflows/OrderQuantityUnitPriceTest` |
| UF-050c | #1903 | Projects `TimesheetPolicy` asked `*_project_timesheet` (never generated): task Timesheets tab 403 for all | P2 | **Fixed (unreleased)**: generated `*_timesheet_timesheet`. Test: projects `Uf050ProjectFixesTest` (asserts the names exist after install) |
| UF-050d | #1944 | Applicant interviewers never saved; picker listed every company's users | P2 (tenant leak of names) | **Fixed (unreleased)**: captured in `EditApplicant::mutateFormDataBeforeSave()`, company members only; picker `CompanyMembers::scope()`. Reviewed, not executed (recruitment factories cannot build an applicant, see UF-048e) |
| UF-050e | #1940 | Milestone completed from its dialog had no `completed_at` | P3 | **Fixed (unreleased)**: `Milestone` saving hook. Test: `Uf050ProjectFixesTest` |
| UF-050f | #1869 | A journal-entry credit in the invoice totals box made the page 500 | P2 | **Fixed (unreleased)**: no link when there is no payment. Test: accounts `Filament/InvoiceSummaryEntryCreditTest` |
| UF-050g | #1901 | Project remaining hours = allocated minus tasks' remaining hours | P3 | **Fixed (unreleased)**: allocated minus tasks' `effective_hours`. Test: `Uf050ProjectFixesTest` |
| - | #1906 | API purchase order with no operation type crashed on confirm | - | **Already fixed here** 2026-12-19: `ReceiptPlanner::receiptTypeId()` (protected decision "Receipt type of a purchase order"), test `ReceiptTypeFallbackTest` |
| - | #1874 | Paying a foreign invoice from a company-currency journal recorded the foreign figure; `Reconciler::conversionRate()` reads a non-existent `$currency->rate` (still present here) | P1 money | **Not built, recommend next**: port as its own change with reconciliation tests (touches `Reconciler`, `PayAction`, protected currency-rate decisions). *Superseded 2026-12-31: built as UF-051 below* |

### UF-051 - reconcile rate (2026-12-31)

| ID | Upstream | Finding here | Severity | Local state |
|---|---|---|---|---|
| UF-051 | #1874 | Matching a company-currency payment against a foreign invoice converted it 1:1 (`Reconciler::conversionRate()` read `$currency->rate`, which does not exist) | P1 money | **Fixed (unreleased, branch `fix/uf-051-reconcile-rate`)**: the line's own stored rate if foreign, else `Currency::getConversionRate()` for the line's own company on the line's date; no rate means no counterpart residual, so the match stays in the company currency (never 1:1). `PayAction` reads no rate (checked). Test: accounts `Workflows/ReconcileForeignRateTest` |
| - | #1904 | Individual-visibility buyer loses Confirm after Send by email | P3 | **Not built**: `individual` is not the default (global since 2026-09-28); recommend checking with `OrderEditAccess` when the owner raises it |
| - | #1898 | New project has no task stages | P3 | *Superseded 2026-12-31:* built as UF-052b below |
| - | #1900, #1902, #1941 | Task hours: moved timesheet leaves hours on old task; allocated-hours change not recomputed; grand-child hours not rolled up | P3 | *Superseded 2026-12-31:* built as UF-052a below |
| - | #1912 | Create employee does not mark the applicant hired | P3 | *Superseded 2026-12-31:* built as UF-052c below |
| - | UF-045e/f/g | Variant query, archived variants in pickers, Filament 5.12.7 | P3 | **Not built**: monthly-release items as planned (Filament upgrade needs the three view re-diffs) |

### UF-052 - projects and recruitment (2026-12-31)

Owner decisions 2026-12-31, branch `fix/uf-052-projects-recruitment`.
Details: `docs/change-log.md`, 2026-12-31 (UF-052).

| ID | Upstream | Finding here | Severity | Local state |
|---|---|---|---|---|
| UF-052a | #1900, #1902, #1941 | Task hours: a moved timesheet left its hours on the old task; allocated-hours changes did not recompute remaining/progress/overtime; third-level sub-task hours never reached the top task | P3 | **Fixed (unreleased)**: one rule, `Task::derivedHours()` (task saving) and `Task::recomputeHours()` (timesheet saved/deleted, old and new task; task created/re-parented/deleted), scope-free reads by key, every ancestor walked. Project remaining hours read the result. Test: projects `Uf052ProjectFixesTest` |
| UF-052b | #1898 | A new project had no task stages, so no task could be created | P3 | **Fixed (unreleased)**: `Project` created hook adds To do, In progress, Done in the project's company (translated). Existing projects unchanged. Test: `Uf052ProjectFixesTest` |
| UF-052c | #1912 | Create employee did not mark the applicant hired and was offered on applicants in progress | P3 | **Fixed (unreleased)**: `Applicant::createEmployee()` refuses outside the hired stage and calls `setAsHired()` in the same transaction; the action shows only from the hired stage (UF-048e authorize kept). Test: recruitments `ApplicantHireTest` |

### UF-053 - upstream to 2026-12-31 (reviewed 2027-01-01)

Upstream `master` at `4d8e8d997` (about 20 PRs merged 2026-12-30/31 since
`7625e8c49`). Owner decision 2027-01-01: "we will do all". Already here:
#1985 (UF-052a), #1986 (UF-045), #1879 (UF-045g), Livewire 4.4.14,
#1865/#1864/#1873/#1794 (earlier findings).

| ID | Upstream | Finding here | Severity | Local state |
|---|---|---|---|---|
| UF-053a | #1780 (#1837) | Barcode: Validate with nothing counted shipped the whole reserved quantity | P1 | **Fixed (unreleased)**: `Barcode\Livewire\Operation::executeAction()` refuses Validate until something is counted (`nothing-counted`, 7 languages); the panel page still validates uncounted transfers. Test: inventories `Workflows/BarcodeCountingTest` |
| UF-053b | #1779 (#1839) | Barcode: one scan set the line to its whole expected quantity | P1 | **Fixed (unreleased)**: a scan counts one unit, a packaging scan its packaging quantity, capped at the line; the "+N" button still fills a line. Same test |
| UF-053c | #1990 | Refusing an applicant without an email: refusal saved, email send fails, the logging raises a `TypeError` | P2 | **Fixed (unreleased)**: Notify starts off (with a hint) for a candidate with no email; the send goes through the applicant's company and a failure keeps the refusal and warns "email not sent" (View and Edit pages); `EmailService::logEmail()` accepts missing values, so the real mail error is no longer replaced by a `TypeError`. Test: recruitments `ApplicantRefuseTest` |
| UF-053d | #1721 (#1748) | Account picker on journal lines cannot search by account code | P3 | **Fixed (unreleased)**: journal entry lines label and search accounts by code and name (`JournalEntryResource`), the same as invoice lines' `lineAccountField()`. Test: accounting `Filament/JournalLineAccountCodeTest` |
| UF-053e | #1704 | Activity history and readable field labels on applicants, employees, contacts, departments | P3 | **Fixed (unreleased)**: `getLogAttributeLabels()` on Applicant, Employee, Partner and Department (the trait was there with no field list, so edits left no history); labels in seven languages; applicant salaries left out (owner, 2027-01-01: the history is visible to everyone who can view the applicant). Upstream's follower changes in the same PR (`getChatterResponsibleColumn()` on Employee and Partner) were **not** taken: they would change our follower rules. Test: employees `ActivityHistoryFieldsTest` |
| UF-053f | #1977 (#1978) | The creator of an employee is not added as a follower | P3 | **Fixed (unreleased)**: root cause was `Employee` filling `creator_id` in `saved`, after `HasChatter`'s `created` hook, and never storing it; now filled in `creating`, so the creator is stored and follows the employee like a contact. Test: employees `EmployeeCreatorFollowerTest` |
| UF-053g | #1792, #1783 (#1841) | Central document and print layout settings with a live preview | P3 | **Built as an idea (unreleased)**: a live "How your documents will look" preview in the company branding section: a sample invoice through the real `support::pdfs.document` with the unsaved colour and detail choices over the saved company (`PrintedDocument::sample()`), sandboxed frame, escaped srcdoc. Upstream's seven templates, paper sizes and per-layout uploads were not ported (they would replace our one layout). Test: support `Workflows/PrintedCompanyDetailsTest` |
| UF-053h | #1959, #1960, #1962, #1995, #1996 | Point of sale: cashier on the order, session payments net of change, refund credits the invoice | - | Recorded in `docs/planned/10-pos-extraction-plan.md` |
| UF-053i | `75995090f` | CRM convert and kanban actions scoped to their record; formula escaping in exports | - | Recorded in `docs/planned/07-crm-plan.md` (other developer) |
| UF-053j | `7036d856f` | laravel/framework 13.50.0 | - | Next dependency round |

## Already Present Locally

The following upstream runtime work does not need to be reimplemented:

| Area | Local conclusion | Remaining action |
|---|---|---|
| Shared-company Sequence invariant | The local invariant matches [`7d1a68e41`](https://github.com/aureuserp/aureuserp/commit/7d1a68e41). | Keep the existing test registered. |
| Company currency observer | Runtime guard matches the final upstream implementation. | Add UF-004 coverage. |
| Payment-register account selection | Root behavior is already backported and documented. | Add UF-005 coverage before calling it closed. |
| PostgreSQL test isolation | Local `phpunit.xml` is safer than upstream `.env.pgtest`. | Retain and re-check whenever test bootstrap changes. |

Other v1.6 backports and fork-specific security fixes remain documented in
`docs/change-log.md`; this plan does not replace that history.

## Implementation Packages

### Package A - Verification Baseline

**Contains:** UF-001  
**Status:** Implemented locally 2026-09-20; focused verification complete,
remote CI confirmation pending
**Dependencies:** Confirm deployment PHP patch version  
**Risk:** Medium, because Composer metadata and CI are shared infrastructure  
**Verification:** Composer validation/install, translation command, Pest matrix,
Playwright bootstrap, PostgreSQL 17 service health

### Package B - Employee Reliability

**Contains:** UF-002 and the audit phase of UF-003  
**Dependencies:** Package A  
**Risk:** Medium; factories affect many tests, while any data migration is
production-sensitive  
**Verification:** EmployeeFeature, SupportFeature, SecurityFeature,
LogisticsFeature, migration test on a production-shaped copy

Do not put the UF-003 production migration in the same deployment until the
read-only value audit is complete.

### Package C - Accounting Regression Locks

**Contains:** UF-004 and UF-005  
**Dependencies:** Package A  
**Risk:** Low runtime risk because the initial change is tests/helper ordering  
**Verification:** AccountFeature, AccountingFeature, SupportFeature, and focused
test filters

### Package D - Locale and Website Test Correctness

**Contains:** UF-006 and UF-007  
**Dependencies:** Package A  
**Risk:** Low to medium; locale precedence is user-visible  
**Verification:** locale feature tests, authenticated browser navigation, and
targeted Website Playwright specs

### Package E - Translation and Reporting Quality

**Contains:** UF-008, UF-013, and UF-016  
**Dependencies:** Package A  
**Risk:** Low if the scanner begins as non-blocking  
**Verification:** command tests, current translation parity, false-positive
review, and CI artifact inspection

### Package F - Resource Structure Alignment

**Contains:** the Filament resource file layout only (no upstream features or
fixes)
**Dependencies:** Package A, and the Logistics plugin finished and merged
**Risk:** Medium by volume (227 resource classes, 139 of them with inline
schemas), low by nature - the refactor is meant to change no behaviour, and is
verified against that
**Plan:** `docs/upstream-structure-alignment-plan.md`, which lives on the
**`chore/resource-structure`** branch, not here. Read it there before doing any
of this work:

```bash
git show chore/resource-structure:docs/upstream-structure-alignment-plan.md
```

Do not start Package F on `feature/logistics` or `main`. It has its own branch
so a 400-file mechanical refactor never mixes with feature work, and so it can
be reverted as one merge. The scope decision is recorded there: **all 227
resources**, not only the 139 with inline schemas.

Recorded here because it is upstream-driven: upstream v1.6 moved every resource
to `Schemas/`+`Tables/`, and while ours stay monolithic, every future upstream
fix touching a form or table must be re-implemented by hand rather than applied
as a patch. The governing rule is that our files are **restructured**, never
replaced with upstream's - 59 of our resources carry company scoping, 33 carry
custom fields and 14 carry responsive columns that upstream's versions do not.

### Separate Product Proposals

Create independent plans and approval points for UF-009, UF-010, UF-011, and
UF-012. Each proposal must include user value, data migration, authorization,
multi-company behavior, rollback, and deployment rehearsal. None is a
prerequisite for closing the failing-test audit.

## Verification Matrix

| Change area | Minimum focused checks | Broader regression checks |
|---|---|---|
| CI/runtime | Clean Composer install; workflow syntax; service health | Full CI matrix |
| Employee factories | EmployeeFeature | Support, Security, Logistics |
| Employee unit migration | Migration up/down on copied data; model/form/API tests | Employee and Logistics |
| Company currency | `CompanyCurrencyGuardTest` | Account, Accounting, Support |
| Payment register | `PaymentRegisterBankAccountTest` | Account, Accounting |
| Locale | `SetLocaleMiddlewareTest` | Filament locale/navigation tests |
| Website actions | Targeted page/blog Playwright specs | Website E2E group |
| Translation references | Command unit/feature tests | Full `translations:check --details` |

All database-writing tests must use the throwaway Sail PostgreSQL database and
run serially unless the test infrastructure is explicitly redesigned for
parallel isolation.

## Deployment and Rollback Rules

1. Finish or checkpoint the currently dirty Security and plugin-manager work
   before beginning these packages. Do not mix unrelated diffs.
2. Test-only packages can deploy independently after their relevant suites
   pass.
3. UF-003, UF-010, and UF-011 require a production data inventory, backup, and
   rehearsal before migration.
4. Do not edit old migrations to repair production state. Add forward,
   backward-compatible migrations.
5. Never weaken company scoping to make an upstream test pass.
6. A failed port is reverted at the package boundary, not hidden with skipped
   assertions or broad exception catches.

## Recurring Upstream Review Rule

> **Superseded on 2026-10-21, user decision.** The seven-day due date below no
> longer applies. This document was briefly deleted (commit ca1ff8905) to reduce
> scope, then restored because it is the only record of eight open findings,
> including UF-017, an unfixed P0 XSS. It is kept as a **bug register, not a
> schedule**: the calendar trigger is dropped, the event-driven triggers below
> still stand, and no agent owes a review merely because time has passed.
>
> **The "eight open findings" count above is itself superseded (2026-10-23).**
> It was accurate on 2026-10-21 and was overtaken by the 2026-10-22 work the
> same document records. Every Local state was re-read on 2026-10-23: UF-017 is
> *not applicable* (this fork was never exposed; `ChatterEscapingTest` pins the
> decision), UF-018/020/021/022/023 are fixed, UF-019/024 were already handled.
> **No P0 or P1 is open.** Still live (UF-003 fixed locally 2026-12-01):
> UF-009 (needs an install-flow decision), UF-010 (built on
> `feature/water-factory`, unreleased), plus UF-001 and
> UF-007 awaiting a remote CI run and browser execution respectively. The
> restored-because-of-a-P0 rationale above is kept as the historical reason the
> document survived deletion, not as a current risk statement.

Agents cannot monitor the repository while no session is active. Therefore,
the first active agent after the due date owns the review.

Perform an upstream review when any of these triggers occurs:

- ~~Seven calendar days have passed since `Last reviewed` below.~~ (dropped
  2026-10-21; see the note above)
- Before a production release or dependency refresh.
- Before substantial work in a plugin that upstream changed since the recorded
  SHA.
- When the user asks about upstream fixes, failures, features, or parity.

For every review:

1. Fetch or otherwise inspect the current authoritative upstream state.
2. Compare only the range after the recorded upstream SHA, while also checking
   prerequisites for each interesting commit.
3. Inspect both upstream and local implementations; never classify from commit
   titles alone.
4. Classify each finding as Required, Recommended, Optional feature, Already
   present, Reject, or Defer.
5. Update this register, its baseline SHA/date, affected plans, and the review
   log even when no actionable changes are found.
6. Inform the user concisely of what is new, why DEKA ERP needs or does not need
   it, expected benefits, risks/dependencies, and the recommended priority.
7. Never merge or cherry-pick upstream wholesale without explicit review and
   user approval.

## Documentation Rule for All Agents

At the start of a new workstream, every agent must inventory and read all
project-owned Markdown documents, excluding dependency/generated trees such as
`vendor`, `node_modules`, and build output. The current inventory can be found
with:

```powershell
rg --files -g "*.md" -g "!vendor/**" -g "!node_modules/**" -g "!public/build/**"
```

On a resumed workstream, re-read `AGENTS.md`, `docs/agent-reminders.md`, this
plan, the owning feature plan, the latest relevant `docs/change-log.md`
entries, and every Markdown file changed since the previous handoff. Scan the
full inventory for newly added documents.

Documentation is part of completion:

| Information | Required destination |
|---|---|
| Implementation details, root cause, verification, and failures | `docs/change-log.md` |
| Durable trap or instruction for future agents | `docs/agent-reminders.md` and, when significant, project memory in `AGENTS.md` |
| Feature decisions, package state, owner, and handoff | The owning `docs/*-plan.md` |
| Upstream comparison and adoption decision | This document |
| User-visible released behavior | Root `CHANGELOG.md` only after it is actually released |
| Dashboard/deployment action the user must perform | `docs/handover-actions.md` |

Before finalizing, agents must reconcile contradictory status statements in
documents they touched or explicitly record the contradiction as an open item.
They must not claim tests or production checks that were not executed.

## Upstream Review Log

| Last reviewed | Upstream SHA | Local SHA | Outcome | Next due |
|---|---|---|---|---|
| 2026-09-18 | `d7d471894` | `e0ce9f6a8467` | Initial whole-app test-fix audit. P0 CI/Employee gaps, P1 accounting/locale/E2E gaps, optional product initiatives, and explicit rejects recorded. | 2026-09-25 or earlier trigger |
| 2026-10-20 | v1.6.0 release | `d66a7f0e1` | v1.6.0 full changelog review. Eight gaps not captured by the initial failing-test pass added as UF-017 through UF-024: XSS in chatter (P0 security), payment state bug (P1), Livewire nesting depth (P1), saved filter crash (P1), Employee parent_id FK (P1), RFQ/PO currency conversion (P1), active-currency delete error (P2), product variant name bug (P2). Upstream commit SHAs TBD during implementation. | 2026-10-27 or earlier trigger |
| 2026-11-19 | upstream through 2026-10-29 | `68c8a286d` | Review of recent upstream fixes: #1671 list sorting (UF-026) and the Replenishment 404 (UF-027) adopted in hotfix v1.12.5. No P0/P1 found. | No cadence (dropped 2026-10-21) |
| 2026-11-22 | upstream through 2026-11-19 (`0ccc4bb93`) | develop `49e9c5465` | About 50 commits since 2026-10-29, mostly card layouts, CRM, branding preview and tests. One applies: UF-028 (partner Bills tab not scoped to bills). Not needed: partner Invoices tab (we have none), card/branding UI, CRM (another developer). No P0/P1. | No cadence |
| 2026-11-25 | upstream `master` unchanged since 2026-11-19 (`34bf04cb4`); open PRs and issues read through the public GitHub API | develop `e22840288` | No new merged commits. Open upstream PRs fix three problems DEKA has too: UF-029 Sequence screen without a policy (security, P1), UF-030 posted journal item re-accounted when its product account changes (P1), UF-031 chatter followers crash on a deleted contact (P2). Others watched (UF-032). Also reviewed upstream's CRM for performance: plan #6 §6a. | No cadence |
| 2026-11-30 | upstream `master` at `d1d5cbf43` (31 commits since `34bf04cb4`; six PRs merged 2026-11-30) | develop `cd0392260` | #1697 = UF-030 (done). New: UF-033 setup result (TRACE365 tax lines repaired in production), UF-034 workflows outside the panel (P2), UF-035 posting fixes (watch), UF-036 tooling (not adopted). Still open upstream: #1654 return guards (*adopted in part 2026-12-01*: done-only, no negative or empty return, API returns what is returnable; its two settings not adopted), #1658, #1655. | No cadence |
| 2026-12-05 | upstream `master` at `37f02b974` (#1658, #1660, #1667, #1655, #1654 merged since `d1d5cbf43`); about 60 new issues and 30 open fix PRs read by title through the public GitHub API | develop `05ff7dcbb` | Four apply and are checked in code: UF-037 numbering restarts on a back-dated entry (P0 before 2027-01-01), UF-038 paid payments deletable (P1), UF-039 posted journal entries deletable (P1), UF-040 validate without edit right, panel and barcode (P1 security). UF-041 lists the rest, still to check. #1660 not applicable (no Octane). | No cadence |
| 2026-12-11 | upstream `master` at `69300d43f` (18 PRs merged 2026-12-11) | develop `b8554fd7e` | Merged PRs since `37f02b974` read and checked in code: UF-043 (three P1 stock/sales bugs, a P2 tenant gap in the products API, and smaller items). | No cadence |
| 2026-12-17 | upstream `master` at `e80dcb70c` (#1719 merged; open issues and PRs to #1866) | develop `fa7a9c793` | UF-044: four P1 security or money gaps on the view pages and in reversing, a P1 tax-included bug, three P1/P2 stock bugs, smaller items; #1788 needs the owner | No cadence |
| 2026-12-29 | upstream `master` at `7625e8c49` (v1.8.1; issues and PRs to #2006) | develop `a817b7415` | UF-045: a P0 (invitation id not locked), Plugins page install/uninstall, password-reset host, Bank permission names, all fixed the same day; three improvements for the monthly release; about 25 open issues still to check in code | No cadence |
| 2027-01-01 | upstream `master` at `4d8e8d997` (PRs merged 2026-12-30/31) | develop `c3ddb197f` | UF-053: two P1 barcode bugs fixed the same day (Validate with nothing counted, one scan = whole line); recruitment refusal, account code search, activity labels, employee follower and print layout ideas to do; POS and CRM items passed to their plans. | No cadence |

## Completion Criteria for This Plan

This plan is complete only when:

- Required and Recommended findings are implemented, verified, or explicitly
  declined by the user with the reason recorded.
- Runtime fixes that were already present have regression coverage.
- Production-sensitive migrations have a data audit and rehearsed rollback.
- Optional features have separate approved plans or a recorded defer decision.
- CI can install the committed lockfile and exercise the production-parity
  PostgreSQL lane.
- The review baseline and user-facing summary are current.
