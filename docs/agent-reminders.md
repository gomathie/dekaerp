# Agent Reminders

## 2026-12-31, MERU service demo handoff

Plan 06 P4/P5 code is unreleased and needs verification before deployment.
Service and water demo tests passed 5 tests / 98 assertions on the local
`aureuserp_testing_meru` database, then receipt-cleanup, tax-conflict and
water missing-customer fixes and tests were added without another run. The
database and temporary test volume were removed. Details, counts, risks and
rollback are in `docs/change-log.md` and `docs/planned/06-demo-companies-plan.md`.
Invoices identify source timesheets in line text; there is no native billing
link or billed status. Reminder letters are unsent. The owner creates the
commercial MERU company with KE and KES, grants its modules, uploads the logo,
runs `demo:populate --company=<id> --profile=service`, and sets the demo
password only after verification and release. No production action was taken.

## 2026-12-15, water factory and price lists resume note

Branch `feature/water-factory`, worktree
`dekaerp/.claude/worktrees/water-factory`. Owner asked for remaining plan
13 and plan 11 items in code. Uncommitted. Test database
`aureuserp_testing_wf`. Do not share `aureuserp_testing_aiblocks`.

Read `docs/planned/01-water-factory-plan.md` §15 "Continue from here"
and `docs/completed/sales-price-lists-plan.md` handoff 2026-12-14/15.
Code for WF-1..WF-12 and PL-3..PL-8 is in the tree. Verification is
incomplete: VanSaleTest still unverified after two 300s PHP timeouts on
`php artisan test`; run Pest directly with
`php -d max_execution_time=0 vendor/bin/pest` (see plan 11 §15). Later
files not run. WF-0 production and shop-floor pilot stay owner-only.
User commits manually. No push, merge, or deploy.

## 2026-12-07, customer messages merged into Contacts

**Requested (owner):** merge the `customer-messages` capability fully into
Contacts, available to every company, with no module to install or grant.

**Done on** branch `feature/messages-in-contacts` (worktree
`dekaerp-messages`), not pushed and not merged. The plugin is now a core
plugin (always on, exempt from entitlement), its per-company switch is
gone, and the Contacts list has a "Send message" bulk action. Details,
verification and rollback: `docs/change-log.md`, same date. The protected
decision "Customer messages, 2026-12-05" in `AGENTS.md` is marked
superseded in part.

**Edited outside the package:** `security` `RoleTemplateProvisioner::TEMPLATES`
(Sales Manager), `plugin-manager` config and `InstallInBackgroundTest`.

**Test database:** `aureuserp_testing_msg`.

## 2026-12-07, modern document numbers

Branch `feature/modern-numbers`, worktree `dekaerp-numbering`. Owner: "INV-260411
where the 26 is the year", every document, every company at the next release.
One layout in `SequenceService::modernFormat()`; existing rows moved by support
migration `2026_12_07_000001` (`SequenceFormatUpgrade`), customised sequences
left alone. Test database `aureuserp_testing_num`. Details, verification and
rollback: `docs/change-log.md`; protected decision "Modern document numbers" in
`AGENTS.md`. Merged into develop 2026-12-07; not pushed.

## 2026-11-30 — CR-10 continuation status

Branch `chore/cr-10-finish` from `develop`; owner authorized continued work and
decisions while away. Never push, merge, or access production. Full progress and
the current gap table are in `docs/planned/04-comprehensive-review-plan.md`,
under CR-10 progress.

- Fixed the customer Website entitlement route gap by registering the guard
  after customer `Authenticate`, persistently. Focused
  `PanelMiddlewareTest.php`: 3 passed / 10 assertions.
- Corrected the invitation-mail failure test to mock the `Mailer` used by
  D16's `CompanyMailer`. Isolated corrected test: 1 passed / 5 assertions.
- PlatformBillingFeature: 126 passed / 656 assertions on
  `aureuserp_testing_cr10`.
- SecurityFeature initial run: 217 passed / 1 failed / 919 assertions. The
  only failure was the stale mailer mock; the full suite must be rerun.
- SupportFeature is running on `aureuserp_testing_cr10`; exact counts and
  failure details are pending. Run PluginManagerFeature next, then rerun
  SecurityFeature, serially on that same DB.
- Still open: local browser/Mailpit smoke, broad read-only query-builder write
  coverage assessment, seat-race test assessment, final docs, Pint, final diff
  review and commit. Do not call CR-10 complete until these are resolved or
  explicitly handed off.

## 2026-11-29, backlog D: quick-create customer currency

Owner authorized continuation and delegated decisions. Branch
`feature/quick-customer-currency`, from develop. Reuse the full contact currency
field in invoice quick-create; apply DocumentCurrency on quotation customer
selection, preserving the current currency when no usable default exists.
Verification and rollback: `docs/change-log.md`. No production operations.
## 2026-11-29, backlog E: simpler Add user

Branch `feature/company-admin-add-user`, from develop, isolated checkout
`.worktrees/company-admin-add-user`. Owner delegated decisions and continued
work. Company Admins get one short modal, default invitation when enabled;
password mode requires a change at next sign-in. Existing seat, invitation,
delivery and role services remain authoritative. Focused tests: 15 passed,
165 assertions. Full Security suite: 218 passed, 918 assertions; all locale checks passed. Details in `docs/change-log.md`.
## 2026-11-29, backlog F: vendor bill Paid now

Branch `feature/vendor-bill-paid-now`, from develop. Owner's delegated choice:
keep payments in draft. New bill creation confirms the bill and prepares a
linked draft payment using QuickPayment; it does not mark the bill paid or emit
MovePaid. Existing posted-bill Record payment remains unchanged. Shared form
fields preserve customer Paid now. Verification: 31 affected tests / 173 assertions; full Accounts 701 / 2,215; all locale checks and Pint passed. Rollback: change log.

Running log of questions asked, tasks requested, and work done by the AI
coding agent on this project. Newest entries at the top.

Note: this is a working log, separate from [`AGENTS.md`](../AGENTS.md) (Laravel
Boost guidelines the agent follows) and [`CHANGELOG.md`](../CHANGELOG.md)
(release notes). Code-change details go in [`docs/change-log.md`](change-log.md).

## 2026-11-28 — delegated backlog A–J

**Requested:** Continue to the end while the owner is away for seven hours;
make the remaining decisions and record everything for review. The owner chose
the DEKA bank/cash/Mobile Money template for A. Decision prompts for vendor
payments, messaging providers and landing-page choices are delegated for this
session. Existing production, company 5 and unrelated work remain outside scope.

**Review index:** `docs/backlog-review-2026-11-28.md`. A is verified on
`feature/r4-statement` (136 tests, 365 assertions; Pint, translations, locale
syntax and diff checks passed). B is verified on
`feature/zoho-receipts-bills`: Sales suite 283 passed / 1,084 assertions, then
localized focused runs 9 passed / 70 assertions; six translation checks,
locale syntax, Pint and diff checks passed. Paid bills are deliberately refused
until vendor payments are supported. Later items are pending. The review index states
the actual status and limitations, rather than treating planned work as done.
## 2026-11-29 — backlog C, invoice reminders

**Requested:** Continue the delegated A–J backlog. C adds bulk reminders,
optional automatic reminders and the invoice PDF to the existing manual flow.

**Branch:** `feature/invoice-reminders`, worktree `.worktrees/invoice-reminders`,
from develop. Default off, 7 overdue days, Company Admin and up configure it;
no historical batch before activation. Recipient rules remain centralized.

**Verified:** Accounts 716 tests / 2,252 assertions; Invoices 104 / 447;
final reminder file 23 / 97, and final selection checks 6 / 37. Pint, syntax
and all six translation checks passed. See `docs/change-log.md` for
the actual results and operational risks. The parent checkout's
`docs/backlog-review-2026-11-28.md` is the overall review index.

## 2026-11-27

**Requested:** Finish backlog part B (U98, U99, U97, U95+U96, U100, then
plan 10 D1–D7), then complete the handover so the branch can be tested
before it is merged.

**Decisions:** The owner's choices in the task override the plan's
recommended options where they differ. D4 dates a bill on the goods-receipt
date and keeps "Are you sure?". D5 posts the credit note from one dialog
(whole invoice or some lines; take it off the invoice, pay it back, or keep
as credit). D6 is a manual reminder only. U100 refunds the whole unused
amount, for a Company Admin and up. Paid now stays out of Confirm.

**Done:** All twelve items are committed on `feature/backlog-b` (parent
`develop` `cd3212f93`). Not merged and not pushed. The click-through list
is in `docs/completed/flow-simplification-plan.md` under "Handoff before
merge". Details of each item are in `docs/change-log.md`.

**Verification:** Database `aureuserp_testing_backlog_b`. Small Pest runs
only; the plugin suites were not run. No browser pass. The owner tests
before merging.

**Left off this branch:** automatic reminders, a bulk reminder, the reminder
PDF, currency on the customer "+", Add user, Paid now on bills, the
month-summary PDF.

## 2026-11-25

**Requested:** Finish the items v1.17.0 left out; then "use 3 agents and
complete the tasks remaining" (plan #9 R-2/R-3/R-4/R-5, R-7, dashboard
leftovers) with mockups and questions first; an API section on the Help page
like naviafriapi.com/v2; update every doc so none is out of date.

**Decisions (user):** sales lists keep their Order Date column (after a
preview). R-5 lines start with no tax and count in sales with no stock. R-4
remembers each account's column mapping; bank presets wait for sample
files. API section: under a "Developers" section of Help, Company Admin and
up, only the company's modules; /api/docs sign-in only (option B). HiTrace
and TRACE365 requests ship as hotfixes. Currency question switched on for
TRACE365. Dashboard period bar and Filters panel to become one row (mockup
awaiting approval).

**Done:** hotfix v1.17.1 (verified in production, Sentry clean); phone
bottom sheet checked on TRACE365 at 390 px; plan #10 moved to completed;
docs brought up to date. **In progress:** four agents in worktrees
`dekaerp-plan9-r5`, `-r2`, `-r4` and `dekaerp-api-help` (test databases
`aureuserp_testing_r5`, `_r2`, `_r4`, `_api`, each with a `b` twin).

## 2026-11-28

**Requested:** Finish the DEKA bank, cash and Mobile Money statement template
(plan #9 R-4) from `feature/plan9-r4`. The customer statement was a different
item; the user chose the bank template.

**Decision:** One template, English headings, no bank presets. An unbalanced
file or another currency is refused. This branch stays based on
`feature/plan9-r4`. *Superseded 2026-11-30:* rebuilt on `develop` as `feature/r4-statement-template` (one commit) by the reviewer.

**Implementation and verification:** `docs/change-log.md` (2026-11-28) and
plan #9. Database `aureuserp_testing_r4_statement`.

## 2026-11-23

**Requested:** Finish plan #3, Russian and Swahili, on a feature branch for
the next monthly release.

**Decision:** One Swahili locale, `sw` (D-LANG-1). The flag is Tanzania, `tz`.
Russian's flag is `ru`. Ship machine-assisted translations and say so
(D-LANG-2). Leave the in-app guides in English: the guide rewrite is not
finished.

**Implementation and verification:** See the handoff in
`docs/completed/languages-ru-sw-plan.md` and `docs/change-log.md`. Database
`aureuserp_testing_wp_lang` is free. The plugin suites were left for a
local run.

## 2026-11-11

**Requested:** Build the whole attendance plan (AT-1 to AT-7), then run all the
checks.

**Decision:** Attendance is its own plugin with a per-company switch, default
off. Every write goes through `AttendanceService`. The dashboard banner lives in
`support` and Attendance contributes into it through a keyed registry, because
`support` is the base plugin and may not reference a plugin above it. Kiosk mode
stays a design note only (AT-D2).

**Implementation and verification:** See the handoffs in
`docs/completed/attendance-plan.md` §8 and `docs/change-log.md`. Database
`aureuserp_testing_attendance`. `translations:check --plugin=attendances` and
`--plugin=support` each passed 4 of 4 locales. Suite and Pint results are
recorded in the plan's progress log.

## 2026-11-10

**Requested:** Look at production on a phone and write a plan to improve the
mobile layout, for review before any code.

**Decision:** Every recommendation is in `docs/completed/mobile-view-plan.md`
(R1–R9). The first patch is the top bar and the scrolling tabs. Stat cards
two-per-row, a list that has rows, cell wrapping, logical truncation, and
a 320px check are the second pass. The module drawer stays. No layout code
was changed.

## 2026-11-10

**Requested:** Update the records for Logistics work that is actually done.

**Decision:** The customer-page tab goes in the v1.7.0 release notes. The
fragment proof-of-delivery flow stays open: `issue()` still returns the path
route, so the 2026-10-20 "resolved" note is corrected rather than treated as
shipped.

**Implementation and verification:** `CHANGELOG.md`, `docs/handover-actions.md`
§0b, the WP-5b status row, and `docs/change-log.md`. Code was read, not
changed. No test run.

## 2026-11-10

**Requested:** Close the Logistics plan. The open package was WP-9b, the
customer page (D11).

**Decision:** Use the partner infolist slot `tabs.append`. Do not add a
relation-manager slot or edit `PartnerResource`. A shared contact shows only
the company the viewer is working in.

**Implementation and verification:** See the WP-9b handoff in
`docs/completed/logistics-plan.md` and `docs/change-log.md`. Database
`aureuserp_testing_logistics`. LogisticsFeature 201 passed (833 assertions).
No browser smoke. No navigation change. PILOT was not started.

## 2026-11-10

**Requested:** SAAS-12 platform administration screens, then SAAS-13
company-administration screens.

**Decision:** Screens call the existing services and add no second rule.
The company page is limited to the signed-in company. Seat-limit authority
stays on the screen because `setLimit()` does not check the caller.

**Implementation and verification:** See the SAAS-12/13 handoff in
`docs/completed/saas-administration-billing-audit-plan.md` and `docs/change-log.md`.
Database `aureuserp_testing_saas11`. PlatformBillingFeature 116 passed
(620 assertions). No browser smoke.

## 2026-11-10

**Requested:** A Company Admin may extend after the lock. A Super Admin
extension is a number of days, weeks, or months that they enter.

**Decision:** The guard allows that one new extension for the company's
own Company Admin. The model is not generally exempt. The length keeps
its unit.

**Implementation and verification:** See the SAAS-10B addendum in
`docs/completed/saas-administration-billing-audit-plan.md` and `docs/change-log.md`.
Database `aureuserp_testing_saas11`.

## 2026-11-09

**Requested:** Close the commercial-switch gap in `45636cfcf`, then build
SAAS-10B overdue extensions.

**Decision:** The three switch helpers run only inside
`switchToCommercial()`. The module helper cannot remove a grant. A
Company Admin may add 10 days once per overdue invoice. A Super Admin
names the days of one separate extension. Neither is a screen.

**Implementation and verification:** See the two 2026-11-09 handoffs in
`docs/completed/saas-administration-billing-audit-plan.md` and the matching entries
in `docs/change-log.md`. Database `aureuserp_testing_saas11`.

## 2026-11-09

**Requested:** Record D-SAAS-10 to D-SAAS-13, build SAAS-11 payments, then
the SAAS-15 account type. Leave SAAS-10B and impersonation unbuilt.

**Decision:** Manual Super Admin payments, with derived credit and one-person
reversals. A reversal that reopens an invoice already past day 8 starts a
fresh 10-day overdue grace from the reversal. Test or commercial is chosen
by installation staff at creation. An expired test is read-only. An assigned
Multi-Company Admin may switch that company to commercial. `create()`,
`activate()` and `syncForCompany()` stay Super Admin.

**Implementation and verification:** See the SAAS-11 and SAAS-15 handoffs,
including the two same-day addenda, in
`docs/completed/saas-administration-billing-audit-plan.md`, and the matching entries in
`docs/change-log.md`. Database `aureuserp_testing_saas11`.

## 2026-11-09

**Requested:** Make a Super Admin's selected company scope tenant data, while
keeping an explicit All companies mode.

**Decision:** Super Admin reads default to one company; All companies is an
explicit platform-wide mode. Forced API and queued company contexts stay
scoped to their forced company. The protected decision is in `AGENTS.md`.

**Implementation and verification:** See `docs/change-log.md`, entry
"2026-11-09 (Super Admin company data scope)". The corrected tenancy directory
passed **20 tests / 69 assertions**, CompanyIsolation passed **9 / 26**, the
isolated scoping test passed **1 / 21**, and Pint passed. The initial test
failure and two fixture-only retry failures are documented there.

## Standing instructions

Set by the user 2026-09-03. These apply to every session, not one task.

**This fork is in production, with multi-tenancy in use.** Real customers, real
data, a public repo. Nothing here is a sandbox.

## 2026-11-04

**Requested:** Continue triage of Sentry issues and finish verification of four
related fixes. The reviewed issues were 155782383, 148912476 and 157505669
(test-run noise); 158147606 (unverified sender domain); 158146393 (backfill
against a partially migrated schema); and 151536596 (unauthenticated locked
Livewire-property probe).

**Implemented before this continuation:** Test runs pin `SENTRY_LARAVEL_DSN` to
empty; outgoing mail uses the configured application sender with the author as
Reply-To where supported; the products backfill checks required columns before
writing; and tampered locked-property updates return 400 without Sentry
reporting. See the two 2026-11-04 entries in `docs/change-log.md` for rationale
and pinned tests.

**Verification in the prior continuation and retry (2026-11-04):** Not run.
`docker compose up -d pgsql` and a later `docker compose ps` both failed to
connect to `npipe:////./pipe/docker_engine` (`permission denied`). `docker
context ls` also could not read `C:\Users\gomat\.docker\contexts\meta`, so no
alternate configured context could be checked. The interrupted SAAS
AccountFeature run is incomplete and does not count as Sentry-fix verification.
No Mailpit, admin-panel, fresh DSN, or broader package-suite check was performed.
The requested broader suites remain ChatterFeature, SupportFeature,
ProductFeature, SaleFeature and AccountFeature, serially on a dedicated local
PostgreSQL test database; RecruitmentsFeature is not registered in `phpunit.xml`.

**Still external:** Verify the sender domain with the mail provider and set
`MAIL_FROM_ADDRESS` in Laravel Cloud; perform production Sentry housekeeping and
deploy only after the test handoff is complete.

1. **Go through all of it.** When working from a list - a release's notes, a
   linter's findings, a review - check every item against the code. Report
   which were verified and which were not. Do not summarise a category as
   "probably fine"; that is how the one that mattered gets missed.
2. **Read and confirm before changing.** Both sides of a diff. Upstream is
   sometimes behind this fork, and copying a file wholesale can silently revert
   work already done here.
3. **Fix the real cause.** No patch stacked on top of a problem - that is how a
   fix breaks something else. Name the cause before writing the fix, and if the
   cause cannot be found, say so rather than papering over it.
4. **Do not undo this fork's design.** Company scoping is a security boundary.
   Upstream code that scans across tenant prefixes, drops a company filter, or
   assumes a single company is a regression here regardless of how it is
   labelled upstream. When a new release is brought in to compare and check,
   assess every improvement, feature, and claimed fix against the local fork.
5. **Apply carefully and verify.** Diff against the source after each edit.
   Use the Sail PostgreSQL test environment documented in `docs/running-tests.md`;
   never point tests at a managed database. Static review does not replace an
   available focused Pest or browser test.
6. **Read all project documentation.** At the start of a new workstream,
   inventory and read every project-owned Markdown document, excluding
   dependency/generated trees. On continuation, re-read the controlling plans,
   recent relevant change-log entries, documents changed since handoff, and
   scan the inventory for new files. Do not rely on another agent's memory.
7. **Document the work, not just the result.** Update the owning plan and record
   root cause, decisions, changed behavior, verification actually executed,
   failures, risks, and handoff. Route user-visible released behavior to root
   `CHANGELOG.md`; route engineering history to `docs/change-log.md`.
8. **Treat the upstream register as a bug list, not a schedule.**
   `docs/upstream-fix-adoption-plan.md` holds findings UF-001..UF-024 and the
   decision on each. The recurring seven-day review due date was dropped on
   2026-10-21 to keep focus, so there is no cadence to satisfy. Consult it when
   you work in an affected plugin, and update a finding's Local state when you
   touch one. Eight are still open; UF-017 is an unfixed P0 XSS in Chatter change
   summaries. When you do review upstream, tell the user what changed, why it is
   or is not needed, benefits, risks, and priority. Never copy upstream wholesale.

9. **Prove it before you fix it, and prove it before you trust a comment.** Two
   rules that earned their place on 2026-09-29/30. First: when reading suggests a
   defect, write the failing test before the fix. Twice in one session a
   plausible-looking "bug" turned out to be working code
   (`Inventory\MoveLine`'s company derivation, `Manufacturing\Move`'s creating
   hook), and the fix would have changed behaviour for no reason. Second: a
   comment asserting a security property is a claim, not evidence. `asIssuer()`
   said `onceUsingId()` rejects deactivated users; it does not - the protection
   came from somewhere else entirely. Check the mechanism, then correct the
   comment.
10. **Read the exception, not the pattern.** When a change produces many failures
    that share a theme, run a single one and read its error before theorising.
    Thirteen failures all named after action visibility looked like a
    state-machine regression and were one wrong return type.
11. **A public-route test needs a fresh request identity and scoped context.** Logging
    out and flushing the session are not enough in this test harness:
    `SecurityHelper` also leaves a cached Sanctum user and `CompanyContext` instance.
    Clear both web and Sanctum guards, restore the web default guard, and forget
    `CompanyContext`. WP-5b's tests passed while a real anonymous POD request failed
    because the fixture retained the issuer's allowed company.
12. **Use quoted numeric keys in translation arrays.** The translation checker
    normalizes quoted keys but treats a bare numeric-key line as literal source,
    so a valid translation such as `4 => '4 horas'` is falsely reported as a
    structure mismatch against `4 => '4 hours'`. Write both canonical and locale
    keys as `'4' =>`; PHP still exposes the runtime key as integer `4`. Do not
    leave user-facing values in English merely to satisfy the checker.

**Vendor view overrides to re-diff on every Filament upgrade:**
`resources/views/vendor/filament-panels/livewire/{sidebar,topbar}.blade.php`
and `resources/views/vendor/filament-panels/components/sidebar/group.blade.php`
(item icons in the phone drawer). A stale override silently keeps old vendor
markup. Diff the old and new vendor view (GitHub tag) and merge our changes
with `git merge-file`. *Updated 2026-12-11 (UF-042):* the summary-row
override was removed; Filament 5.12 fixes that bug itself.

**Development documentation fallback:** this project configures Context7 as a
read-only MCP server. Use Laravel Boost `search-docs` first when available; use
Context7 only when Boost is unavailable or missing coverage, always naming the
locked package version. Confirm conflicts against official package docs/source,
and never send secrets, customer data or environment-file contents.

**Project memory for agents** (traps, multi-company facts, recent work,
references) is kept at the end of `AGENTS.md` under "DEKA ERP — PROJECT
MEMORY". Update it when a session finds a new trap or finishes a significant
piece of work.

**Workflow and skills library contribution check.** After completing any task
**and** after invoking any skill from the library during the session, check
whether a new workflow, skill, or update belongs in the shared library at
`C:\Users\gomat\OneDrive\Documents\Workflow and skills\`. See
`AGENT-INSTRUCTIONS.md` in that folder. Write content only when the check
surfaces something worth saving (a new trap, a corrected step, a stack pattern
not yet covered). The folder is on the owner's machine only: where it is not
reachable (CI, cloud agents, another contributor), record that in the handoff
and carry on. This standing instruction was added 2026-10-28 and is pointed to
from `AGENTS.md` so every agent that loads that file sees it.

**Logistics plugin** work follows `docs/completed/logistics-plan.md`: claim a package on
its status board, touch only the files that package owns, and fill in the
handoff log.

**Whole-application upstream work** follows
`docs/upstream-fix-adoption-plan.md`. It is the decision register for fixes
already present, required gaps, optional product features and explicit
rejects. Its recurring review due date was dropped on 2026-10-21; the register
itself stands.

---

## 2026-10-23

- Resolved the last four `KNOWN_UNREGISTERED_MIGRATIONS` entries. Three
  `employees` calendar migrations deleted as superseded by
  `support/2026_04_02_000001_create_calendars_table`;
  `time-off/2026_08_04_100000_share_default_time_off_leave_types` registered -
  it was a **live defect**, not dead code, so on any database seeded before
  2026-08-04 the default leave types were owned by the first company and
  invisible to the others. One entry left (`companies.name` unique index),
  pending a production duplicate-name check.
- Corrected a false claim of my own: I said the SupportFeature run exercised
  that registration. It did not - plugin migrations load only when the package
  `isCore` or `isInstalled()`, and `time-off` is neither in tests. Verified by
  installing the plugin and running the migration against dirtied data instead.
- Built the three guides (user/admin/superadmin) and the per-company plugin
  section on the company form. Found and fixed two bugs in the existing Help
  page while doing it: `canViewAdminGuide()` was super-admin-only (hiding the
  admin guide from Company Admins) and `guideCategories()` was a second copy of
  the guide-file decode that bypassed the audience filter.
- Fixed three production 500s: the `/admin` outage (unimported middleware), the
  `view_model` crash in `HasTableViews`, and the time-off clustered-page route
  names. Added `PanelMiddlewareTest`, `PageRouteNameTest` and
  `SharedTimeOffLeaveTypesTest` as guards, all in `SupportFeature` because
  `time-off` has no suite of its own.
- Corrected `AGENTS.md`, which told every agent there was an unfixed P0 Chatter
  XSS and open financial bugs. Re-read all 24 UF Local states: no P0 or P1 is
  open.
- Resolved a conflicted merge of `develop` into `production` found mid-session,
  on the deploy branch, with a non-parsing `SecurityServiceProvider.php` that
  made every artisan command fail. Also recorded that **production is 16 commits
  ahead of develop**, including the logistics POD-token and stop-link security
  work, so develop holds the older version of those views until it is
  back-merged.
- Investigated the Filament 5.7.6 → 5.10.3 upgrade (13 explicit packages,
  Livewire 4.3.4 → 4.4.8 is the unlock). **Not applied** - deferred to its own
  change so a regression stays bisectable, and because it republishes assets and
  the three local Filament view overrides need re-diffing.
- Not fixed, flagged only: `employees`' `CalendarFactory` (stale columns, would
  throw if used) and its two calendar seeders (write to renamed-away tables);
  the doubled `reporting/reporting` segment in the time-off ByType URL; and the
  three non-clustered `getRouteName()` overrides that are correct only by
  coincidence.

## 2026-10-19

**Requested:** Review Agent Skills, Context7, Graphify, 21st MCP and Strix, then
selectively configure useful development tooling without adding production
dependencies.

**Done:** Added anonymous, read-only Context7 configuration for Codex and the
existing portable MCP manifest. The other four candidates were deliberately not
installed: the generic Agent Skills pack duplicates/conflicts with project rules;
21st targets React UI; local Graphify needs a missing Python/uv toolchain and its
Codex installer has open mutation/path defects; Strix needs credentials/login and
an explicitly authorized isolated target before active security testing.

**Usage:** Ask for the exact locked version, for example, "Use Context7 to find
Laravel 13.21.1 middleware configuration guidance." Do not put application data
or credentials in the query.

## 2026-09-29 → 2026-09-30

**Company-wide visibility, the scoped-parent bug family, and WP-5b's second
security pass.** Detail in `docs/change-log.md` (2026-09-29) and
`docs/completed/company-admin-role-plan.md` sections 4d–4j.

**User decisions this session**

- *"all users in the same company should be able to see each others invoices and
  details in the company"*, clarified with *"if its currently individual, and can be
  given as rights then its also good"* (2026-09-28). `users.resource_permission` now
  defaults to `global`; `individual` and `group` stay grantable per user. The old
  value came from `UserInvitationService` hard-coding it and from the column default
  — **not** from the Users page, which already defaulted to `global`.
- *"promote all green to done as needed"* (2026-09-29). WP-1 through WP-11 moved to
  `done` on the strength of that day's full runs. WP-5b, WP-9b and WP-12 were held,
  each with the reason recorded on the board.
- *"you have my permission to review the WP-5b"* (2026-09-30). Claude's delegated
  pass was same-author review; Codex then completed the independent adversarial pass.
  It found a production-only anonymous `CompanyContext` failure hidden by cached test
  identity, plus issuance concurrency and response-hardening gaps. Those are fixed;
  all 34 WP-5b tests passed in the integrated run. Full details and the exact suite
  caveat are in the newest WP-5b handoff and `docs/change-log.md`.
- *"fix this"* for WP-12 (2026-09-30). The 68 missing locale files and all
  later exception/company-setting keys were translated. The focused checker now
  passes ar/es/fr/pt_BR **4/4**, and the quoted-TTL-key runtime regression passes.

**Asked and answered**

- Whether `individual` was the right default: the user asked to see the impact first,
  so the analysis and the queries went into section 4g before the decision. Worth
  repeating as a pattern — the question was a product one, not a code one, and
  guessing it would have been the wrong kind of initiative.

**Open, and owned by the user**

- `docs/handover-actions.md` 0a (who is left narrower than their colleagues),
  0b (POD tokens in edge logs), and new **0c (set `TRUSTED_PROXIES`)**.
- WP-5b stays at `review` until 0b and 0c are settled; its independent application
  review is complete, but edge-log retention and trusted proxy configuration need
  production access.
- WP-13 is at `review`; local hardening and `docs/logistics.md` are complete. The
  production-copy install rehearsal and Supabase advisor still need access no agent
  session has.

**Housekeeping left behind**

`aureuserp_testing_own1` was dropped and recreated for this review. The complete
Logistics run ended **190 passed, 1 failed / 734 assertions** because an outside-owned
workflow test cumulatively ordered by `occurred_at ASC, id DESC`; that exact case
then passed alone (**1 / 5**). The requested one-line test correction is in the
WP-5b handoff. The database is no longer held by a running test process.

---

## 2026-09-20

**Requested:** Continue Package A through full-suite investigation, fixes,
verification, and documentation.

**Done:** The initial serial PostgreSQL suite completed with 2 failures, 2,422
passes, and 6,783 assertions. Plugin installation and fresh ERP setup were
using `Role::first()`, so the earlier-created protected `Multi-Company Admin`
role could receive every generated permission and become
`general.default_role_id`. Both paths now resolve the configured `Admin` role
by name and guard. The protected provisioner now removes stale grants, and an
idempotent migration repairs affected installations. The Filament promotion
fixture now restores its normal partner invariant before editing.

**Verified:** Pint passed. The post-fix Security suite passed 41 tests and 121
assertions, including fresh install, migration repair, Filament promotion, and
a real `contacts:install` permission refresh. The initial full run took more
than ten hours and was not repeated after the focused fixes; remote CI remains
the whole-suite confirmation. The translation command still has the 15
pre-existing locale failures listed below.

**Deployment note:** Run migrations before allowing plugin installation or
legacy invitation acceptance. Do not manually grant broad permissions to
`Multi-Company Admin`; its protected baseline is intentionally exactly the
eight permissions in `MultiCompanyAdminRoleProvisioner::BASE_PERMISSIONS`.

## 2026-09-19

**Requested:** Continue the approved whole-application upstream-fix adoption
work by implementing Package A, the verification baseline.

**Done:** Raised the application contract to PHP `^8.4.1`; aligned GitHub Pest,
Playwright, and translation jobs on PHP 8.4; aligned database-backed CI on
PostgreSQL 17; and added a locked dependency audit to CI. The narrowly scoped
Composer refresh also patched Filament 5.7.6, Livewire 4.3.4, and Laravel Excel
3.1.70 after the previous lock exposed four security advisories. Composer
installation, validation, locked audit, generated-asset provenance, and the
three Filament view overrides were checked. All workflow YAML parsed, and the
Playwright project discovered 220 tests after a clean locked install. The full
Pest result and resulting authorization repair are recorded in the 2026-09-20
entry, `docs/change-log.md`, and the owning plan.

**Important findings:** `translations:check --details` currently passes 93 of
108 locale sets. The 15 existing failures are in Accounts (fr), Employees
(fr), Logistics (ar/es/fr/pt_BR), Products (fr), Security (ar/es/fr/pt_BR), and
Support (ar/es/fr/pt_BR). Keep those failures with the translation work package;
do not mix broad locale repairs into dependency upgrades.

**Dependency-update rule:** Inspect Composer dry runs before applying them. For
a security patch, update the smallest explicit package set and review the
resulting lock delta; `--with-all-dependencies` attempted 74 unrelated updates
here. After a Filament update, expect `filament:upgrade` to republish tracked
assets, prove those files match package sources, and re-diff every local vendor
view override listed above.

## 2026-09-18

**Requested:** Turn the upstream failing-test comparison into a whole-app
implementation plan; explain what DEKA ERP still needs and the benefit of each
new item; establish a recurring rule for agents to check upstream, notify the
user, read all project docs, and keep documentation current.

**Done:** Created `docs/upstream-fix-adoption-plan.md`. The initial register
prioritizes CI/runtime alignment and Employee factory coverage, then missing
accounting regressions, locale persistence, Website E2E hardening, translation
reference checking, and documentation consistency. Installer localization,
Sales price lists, translatable public content, and resume attachments are kept
as separate product decisions. Committed `.env.pgtest` and permanent test debug
mode are explicitly rejected for this fork.

**Important:** This session created the plan and agent rules only. It did not
implement the listed runtime/test packages and did not alter the concurrently
dirty Security, plugin-manager, or `docs/change-log.md` work.

---

## 2026-09-14 → 2026-09-17

**Requested, in order:**
- Mobile experience: what can be done, then steps 1-3 (details in
  `docs/change-log.md`, 2026-09-14).
- A prompt to build more languages, and a question about how French works.
- Merge to production and push (done by fast-forward; see the
  git-in-parallel lesson in `AGENTS.md`).
- Fix the Plugins page "⋮" menu opening behind the next card.
- Build a new plugin: review a Logistics prompt, produce a Phase 0 plan (page
  and `docs/completed/logistics-plan.md`), split it into packages for several agents,
  consider companies that adopt Logistics later, refine the recommendations
  with research, write prompts for a weaker agent (WP-1a, WP-12 enums, WP-12
  foundation), accept all decisions D1–D15, then build WP-1 Foundation.
- Record what was done, the fixes and the references in `AGENTS.md` and the docs.

**Answers and decisions worth keeping:**
- Plugin installation is global. Per-company use of Logistics is a switch in the
  plugin's own `logistics_company_settings` table (default off), not a Spatie
  settings group, because that repository falls back to the default company's
  values.
- The uninstall guard lives in the plugin (`UninstallGuard` via
  `UninstallCommand::startWith`); no plugin-manager change was needed.
  Override: `LOGISTICS_ALLOW_UNINSTALL_WITH_DATA=true`.
- Service types store a product *reference* (`LOG-*`), and expense categories
  carry no account; the expense account is per company in the settings table.
- Branch for the plugin: `feature/logistics`. The user commits each package
  after review.

**Open items:**
- WP-1 regression runs (`SupportFeature`, `AccountFeature`) and the WP-1
  handoff; see the status board in `docs/completed/logistics-plan.md`.
- The Logistics icon has never been rendered in the browser; check it on the
  Plugins page after installing.
- The WP-12 foundation-slice translations were handed to the weaker agent.

---

## 2026-09-02

**Requested:** Sentry's onboarding doc for this project, pasted in full
(install, Excimer, `Integration::handles()`, DSN publish, log channel,
`zend.exception_ignore_args`, verify) — i.e. finish setting Sentry up.

**Already done before this session** (commit `076735636`, 2026-08-24):
package installed (`sentry/sentry-laravel` 4.27.0 / `sentry/sentry` 4.30.0),
`config/sentry.php` published, `Integration::handles()` wired into
`bootstrap/app.php`, `sentry_logs` channel defined in `config/logging.php`,
and `SENTRY_LARAVEL_DSN` / `SENTRY_TRACES_SAMPLE_RATE` /
`SENTRY_SEND_DEFAULT_PII` present in `.env.example`. Verified each rather
than re-running the wizard's steps on top of them.

**Done this session:** Excimer added to the production image (best-effort, so
a failed extension build cannot block a deploy), `SENTRY_PROFILES_SAMPLE_RATE`
and `SENTRY_ENABLE_LOGS` added to `.env.example`, `SENTRY_*` passthrough added
to the entrypoint, and `zend.exception_ignore_args` pinned to `On` with the
reasoning written into `php.ini`. Details in
[`docs/change-log.md`](change-log.md).

**Decision taken against the doc:** Sentry asks for
`zend.exception_ignore_args = Off` so stack traces carry function arguments.
Left `On`. Those arguments are customer records, invoice payloads and
credentials passed to auth calls — the same data this project deliberately
keeps out of Sentry via `SENTRY_SEND_DEFAULT_PII=false`. Reversible in one
line if the user decides the debugging value is worth it.

**DSN (asked for a second time, now configured).** Written into the local,
gitignored `.env` — which is exactly what `sentry:publish --dsn=...` does —
along with the rest of the wizard's block: traces and profiles at 1.0,
`SENTRY_ENABLE_LOGS=true`, `LOG_STACK=single,sentry_logs`. `APP_ENV=local`
tags these events as `local` in Sentry, so they stay separable from
production.

`.env.example` deliberately keeps the empty placeholder: `gomathie/dekaerp`
is a **public** repo (verified against the GitHub API), and the image builds
its `.env` from that template, so a DSN committed there is a DSN anyone can
POST events into and burn the quota with. Production therefore takes it from
the platform's environment variables, which the entrypoint change above
mirrors into the container's `.env`.

**Still blocked on the user:** production sends nothing until
`SENTRY_LARAVEL_DSN` is set on the host running the image.

**Verified (partially).** `php artisan sentry:test` still cannot run on this
machine — PHP 8.3.2 against a vendor tree requiring >= 8.4.1, and a full
Laravel boot here also needs extensions the bare PHP image lacks plus a
reachable DB. Instead the DSN path was exercised directly: a throwaway
`php:8.4-cli` container mounting the repo, running the SDK standalone (no
framework boot, so no DB connection and no plugin discovery). Result: event
accepted, `flush()` returned SUCCESS, event ID
`7cc09061dbd74029b85e379a8e3fc0d9`, tagged `environment: setup-verification`
/ `release: sentry-wiring-check`.

That proves the DSN, the project and the network path to
`o4511967103811584.ingest.de.sentry.io`. It does **not** prove the Laravel
wiring (`config/sentry.php` reading env, `Integration::handles()` catching
unhandled exceptions) — those are still only statically verified — nor
anything about the Laravel Cloud environment. `php artisan sentry:test` on
Cloud remains the real end-to-end check.

**Confirmed on production (2026-09-02).** The user ran `php artisan
sentry:test` on Laravel Cloud: "DSN discovered from Laravel config or `.env`
file!", test event ID `88a82e3ec4a14bc39a0c3005099210c1`. That closes the two
gaps the local check left open — the platform's environment variables do reach
Laravel's config, and the SDK initialises correctly inside a full framework
boot. Error monitoring is live.

Still open after this, none of it blocking error capture:

- `LOG_CHANNEL=nightwatch` points at a channel that no longer exists
  (`laravel/nightwatch` is not installed), so `Log::` output falls through to
  the emergency logger and the Cloud Logs tab gets nothing. User asked to
  leave it for now.
- `SENTRY_ENABLE_LOGS=true` is inert while `sentry_logs` is absent from the
  active channel path. `Log::channel('sentry')` works regardless.
- `SENTRY_PROFILES_SAMPLE_RATE=0.1` is likely inert on Cloud: Excimer is
  installed by the Dockerfile, which Laravel Cloud does not build from.
  Harmless - the SDK logs a warning and skips profiling.

**API notes for the two snippets in Sentry's verify section**, both valid on
`sentry/sentry` 4.30.0: `\Sentry\logger()` exists
(`vendor/sentry/sentry/src/functions.php:461`), and `Log::channel('sentry')`
works without any `LOG_STACK` change because the SDK auto-registers a
`sentry` channel when the app has not defined one
(`ServiceProvider.php:216`). Worth keeping the two channels distinct:
`sentry` sends log records as ordinary Sentry issues, `sentry_logs` feeds the
separate Logs product and is what needs `enable_logs` plus a place in the
stack.

**Flagged, not touched:** `.github/workflows/docker_publish.yml` is still
upstream's — it publishes `webkul/aureuserp`, takes an "AureusERP branch or
tag to build" input, and builds with `context: docker/production`, while this
fork's Dockerfile expects the repository root as context (`COPY . .`). That
workflow would not build a working image of this fork, so the Excimer layer
only reaches production via whatever builds from the repo root. Worth either
fixing or deleting, but it publishes under a name this fork may not own, so
it needs a decision rather than a quiet edit.

### OPEN SECURITY FINDING — Supabase Data API exposes the `public` schema

Supabase Advisor reported 225 issues, effectively one systemic finding
repeated across every table this ERP creates: "RLS Disabled in Public".

**Confirmed exploitable, not lint noise:**

- `select ... has_table_privilege('anon', ...)` returned `anon_can_select =
true` for `password_reset_tokens`, `users`, `sessions`, `jobs`,
  `job_batches`, `failed_jobs`. Supabase's default privileges grant
  `anon`/`authenticated` on new tables in `public`, and Laravel migrations
  create tables there.
- The Data API is live: an unauthenticated GET to
  `https://sorkcuosrpicvvnwoxrr.supabase.co/rest/v1/` returns
  `{"message":"No API key found in request"}` — PostgREST is up and serving,
  it only wants an `apikey` header. The anon key is public by design.

Impact, after checking the full grant set: `anon` and `authenticated` each
hold SELECT, INSERT, UPDATE, DELETE, TRUNCATE, REFERENCES and TRIGGER on all
**206** tables in `public`. So the exposure is not only disclosure - password
reset tokens (account takeover, including admins), user emails and bcrypt
hashes, session rows - but full write access: TRUNCATE every table in the
ERP, INSERT an admin user, UPDATE invoices and payments. All over plain
HTTPS with a key that is public by design, bypassing the application
entirely.

This is Supabase's default-privileges behaviour for a project used as a plain
Postgres host by a non-Supabase app, not something this codebase did. Any
other Supabase project used the same way will have the same hole.

**Why RLS is the wrong lever here.** Laravel connects as
`postgres.<project-ref>`, which owns these tables, so it bypasses RLS -
enabling RLS would neither break nor protect the app's own path, and every
future migration would re-add unprotected tables. The exposure is the
`anon`/`authenticated` grants plus the API exposing `public`.

**Fixed by the user 2026-09-02, verified** (SQL supplied here; no DB access from this session):

1. `revoke all on all tables/sequences/functions in schema public from anon,
authenticated`, plus the matching `alter default privileges ... revoke` so
   future migrations do not re-open it.
2. Settings -> API -> Exposed schemas: remove `public`, or disable the Data
   API outright. Nothing in this repo uses it (no `SUPABASE_*` keys, no client
   library) - but another project of theirs might, which is the one thing to
   check before revoking.
3. Re-run the grants query (expect zero rows) and check Supabase API logs for
   prior `/rest/v1/` traffic. Truncating `password_reset_tokens` is harmless
   and forecloses any harvested token.

**Verification (2026-09-02).** The `revoke` batch ran successfully, and the
default-privileges half was proven empirically rather than assumed: creating
a throwaway table in `public` and counting its `anon`/`authenticated` grants
returned **0**, so migrations from here on do not re-grant. The first attempt
at that test was inconclusive - `drop table` was the last statement and the
editor reported _its_ "no rows", which is indistinguishable from an empty
SELECT. Re-run with `count(*)` as the final statement, it returned an
explicit 0. Worth remembering for any future check in that editor: end on the
SELECT, and count rather than rely on emptiness.

Still open at time of writing: removing `public` from Settings -> API ->
Exposed schemas (the second lock; the revoke alone closes the data path),
rotating the JWT secret so any leaked anon key dies, and checking Logs -> API
for prior `/rest/v1/` traffic - that last one is time-sensitive, since log
retention is days, not weeks.

**Blocked:** the `supabase` MCP server (`.mcp.json`, project
`sorkcuosrpicvvnwoxrr`) is configured but unauthorized, and this session
cannot run the OAuth flow, so the grants could not be inspected or fixed
directly. Authorizing it via `/mcp` in an interactive session would allow
verifying and applying the fix rather than handing over SQL.

**Not documented yet:** `docs/supabase-database.md` says nothing about RLS or
API exposure. Once the user decides, that file should carry the decision so it
is not re-litigated.

## 2026-08-28

**Requested:** "push change log to the interface and name it whats new" —
surface release notes inside the admin panel itself.

**Open questions:** Which content should the page show — the root
`CHANGELOG.md` (user-facing release notes) or the new `docs/change-log.md`
(internal dev log created yesterday)? Asked the user directly since dumping
internal engineering notes (code diffs, file paths, "not fixed yet" caveats)
onto a production admin screen would've been the wrong call to make silently.
**Answered:** root `CHANGELOG.md`.

**Done:**

- Added a "What's New" page to the admin panel
  (`Systems365\Support\Filament\Pages\WhatsNew`, under the existing Help nav
  group), which parses `CHANGELOG.md` into collapsible per-version sections
  (Features/Improvements/Fixes/Upgrade), latest version expanded by default.
  Cached against the file's mtime so edits show up without a manual cache
  clear.
- Caught that `.dockerignore` excludes all `*.md` files (only `LICENSE` was
  excepted) — the production image would never have shipped `CHANGELOG.md`
  and the new page would render empty. Added a `!CHANGELOG.md` exception.
- Added `en`/`ar`/`es`/`pt_BR` translations for the page chrome, matching the
  existing 4-locale convention (`Help.php`'s lang files). The changelog
  content itself is not translated — it comes from the English `CHANGELOG.md`
  as-is.
- Verified the markdown-parsing logic against the real `CHANGELOG.md`
  (10 releases, v1.0.0–v1.5.0) with a standalone PHP script, since `php
artisan` can't boot locally — see note below.

**Environment note:** Local PHP is 8.3.2, but `vendor/` was installed
against a dependency requiring `>=8.4.1`, so _no_ `artisan` command runs
locally right now (fails at the Composer platform check, before Laravel even
boots). Verification here was by lint (`php -l`), `pint --dirty`, and a
standalone script exercising the parser in isolation — not by loading the
page in a real panel. Worth fixing the PHP/vendor mismatch (or using the
`verify-in-container` skill) before the next round of app-level changes.

## 2026-08-27

**Requested:** Investigate a `500 Internal Server Error` on
`POST /livewire-70e0a63d/update` when printing/print-previewing an invoice
(`https://cloud.dekacentral.com/admin/invoices/customers/invoices/1`). Also
create this reminders log and a change log.

**Open questions:**

- None outstanding — root cause identified and fixed without needing
  production log access.

**Done:**

- Traced the invoice "Print" flow (Preview modal → Print) to
  `PreviewAction::setUp()` in
  `plugins/systems365/accounts/src/Filament/Resources/InvoiceResource/Actions/PreviewAction.php`.
- Found the PDF is written via `Storage::disk('public')->put(...)` (which in
  production resolves to the `tenant-s3` driver — see
  `config/filesystems.php`), but was then read back with
  `storage_path('app/public/'.$pdfPath)`, which only ever resolves a local
  path. On production this file never exists locally, so
  `response()->download()` throws and Livewire returns a 500. See
  [`docs/change-log.md`](change-log.md) for the fix.
- Noted a second occurrence of the same pattern (disk write, local-path read)
  in `plugins/systems365/chatter/src/Traits/HasChatter.php::addAttachments()`
  (line ~620) and a related disk-mismatch in `removeAttachment()` (uses the
  default `local` disk with a `'public/'` prefix instead of
  `Storage::disk('public')`). **Not fixed** — out of scope of the reported
  bug (chatter attachments, not invoice printing). Flagging for a follow-up
  task if the user wants it addressed.
# 2026-11-26 — Z4 recurring customer invoices

- **Requested:** Add recurring invoice templates to Invoices → Customers, scheduled draft generation, period history, pause/resume/stop, a manual next-period action, responsible-user notification, and opt-in automatic confirmation/email.
- **Decisions:** Responsible person defaults to the template creator. Stopping does not alter existing draft invoices. “Create the next invoice now” creates the upcoming scheduled period and advances the schedule.
- **Implementation:** Work on `feature/recurring-invoices`, based on v1.17.19 after Z1. Keep issued invoices as standard `Move` records. Each queued job must retain its scheduled period date for retry idempotency; the database unique key is a second guard.
- **Verification:** Use the dedicated `aureuserp_testing_recurring` PostgreSQL database only. Never point tests at a managed database. The worktree has no `.env`; check `docs/running-tests.md` before preparing the Sail test invocation.

