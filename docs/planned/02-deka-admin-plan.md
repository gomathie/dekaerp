# DEKA Admin: one tab for installation staff

Status: **decided 2026-12-29 (D-CR-12 to D-CR-19, in [05-comprehensive-review-plan.md](05-comprehensive-review-plan.md) section 4); not started.** Moved out of the comprehensive review (was CR-12) on 2027-01-02 so it shows in the queue (owner: "a section where the Super Admin sees everything, from companies, plans, dashboard").


**Why.** Investors suggested one place for everything DEKA's own staff do
(owner, 2026-12-29). Today the platform pages are spread out: Billing (its
own cluster, after Settings), Plugins, Settings › Integrations, Deka AI Usage
and Saved answers, Zoho import, Billing audit, and the staff-only tabs on a
company page. A Super Admin has to know where each one is; a client never
needs any of them.

**What it is.** A top-bar tab "DEKA Admin" (D-CR-16: not "Admin", which clients would confuse with their Company Admin role), shown only to installation staff
(D-CR-12), that opens on a platform overview (D-CR-14) and lists:

| Group | Pages (existing, moved) |
|---|---|
| Overview | New: platform overview page |
| Companies | All companies (the existing `CompanyResource` list with its staff columns and page tabs), impersonation, setup status |
| Users | All users (the existing `UserResource` list, every company, for staff), D-CR-17 |
| Audit | New: staff actions across companies, D-CR-18 |
| Billing | Plans, Subscriptions, Invoices, Payments, Discount codes, Billing audit |
| Modules | Plugins (install, company grants) |
| Platform | Integrations, Deka AI Usage and Saved answers, Zoho import, API tokens (staff view) |

**Rules (each existing rule stays the one that decides):**

1. Navigation only decides where a page is listed. Every page keeps its
   own `canAccess()` / policy / service check; the tab hides itself when
   none of its pages is reachable. A Multi-Company Admin sees only pages
   they already may open, scoped to their assigned companies (D-CR-12).
2. Decided per request (`canAccess()`, `shouldRegisterNavigation()`), never
   in `Plugin::register()`: routes are cached once for all companies.
3. Support must not name platform-billing, plugin-manager, assistant or
   sales. The Admin cluster lives in support; each plugin puts its own pages
   in it (`$cluster`), as the Settings list does.
4. Companies and Users are in both places (D-CR-13, D-CR-17): staff get "All companies" under
   Admin; clients keep Settings › Companies for their own company only.
   Same for Users: "All users" under DEKA Admin, Settings › Users for a
   client's own people. Same resource and pages underneath, no second
   company or user screen.
5. Overview sections (D-CR-19), in this order:
   - Companies and plans: total, commercial and test, by plan, new this month.
   - Money: received this month, open and overdue DEKA invoices, companies
     in grace or read-only.
   - Attention: trials ending within 7 days, companies with setup problems,
     pending invitations older than 7 days.
   - System health: last runs of the scheduled jobs (platform invoices, GPS
     sync, database backup), failed queue jobs, Deka AI usage against each
     company's budget.
   The overview's figures come only from existing rules
   (`SubscriptionLifecycle`, `CompanyProvisioningStatus`, platform invoices
   and payments, `fleet_telematics_runs` / scheduled-job records); nothing
   is recomputed in the page. Each figure links to the list it counts.
6. Old addresses redirect (301) in `routes/web.php`, plain path segments
   only, as for the Settings list (D-CR-15). Re-check the protected
   decisions "Settings opens Companies" (Billing sorts after Settings) and
   "One Settings list": once Billing leaves the top bar the sort rule is
   moot; update both entries, do not delete them.
7. Audit page (D-CR-18): reads only staff actions that are already
   recorded (impersonation start and end with its reason, module grants,
   plan, seat and account-type changes, base-currency changes, billing
   actions from Billing audit). Never a company's business records or
   chatter on them. The impersonation reason stays staff-only here, as it
   is hidden from the company's own Activity log. Super Admin sees all; a
   Multi-Company Admin only rows of assigned companies. Read past the
   scopes, filtered explicitly by company id.
8. Shield: a cluster gets no permission of its own; the overview page is
   excluded from Shield and checked as staff only, like Integrations.

**Tests.** The DEKA Admin tab visible to a Super Admin, to a Multi-Company Admin
with only their pages, and to nobody else (Company Admin, ordinary user);
the audit page shows a Multi-Company Admin only assigned companies and never shows a business record; each moved page still refuses a non-staff user by direct URL; every old
address redirects; overview figures equal the source lists' counts;
support names no other plugin (structure test); full-page render of the
overview (outage rule for top-bar changes).

#### CR-12 work breakdown (for agents; start only when the owner says so)

Each step is one branch, one commit set, its own test files, and can ship
as its own hotfix. Every agent prompt must repeat: no AI attribution lines
in commits; run only the step's test files by path and stop when green
(AGENTS.md "Run only the tests relevant to the change"); own test database
`aureuserp_testing_cr12<letter>`; record why comments, test, change-log
entry and the protected-decision update (AGENTS.md "Change rationale").

Technical facts every step relies on (checked 2026-12-29):

- A Filament resource or page belongs to **one** cluster. "Both places"
  therefore means: the page lives in one cluster, and the other menu gets
  a plain navigation link to the same URL. No resource is subclassed or
  registered twice.
- Filament clusters do not nest. The Billing cluster
  (`platform-billing/src/Filament/Clusters/Billing.php`) is therefore
  folded into the new cluster, its pages grouped under "Billing" inside it.
- Today's places: Billing cluster (Plans, Subscriptions, Invoices,
  Payments, Discount codes, Billing audit), `PluginResource`
  (plugin-manager), Settings cluster pages `Integrations` (support),
  `assistant/usage` and `assistant/saved-answers` (assistant),
  `zoho-import` and `zoho-comparisons` (sales), API tokens (security).
- Redirect pattern to copy: `routes/web.php`, the "moved into the one
  Settings list" loop (plain segments only, query string kept, 301).

| Step | What | Depends on | Size | Parallel with |
|---|---|---|---|---|
| A | The DEKA Admin cluster and who sees it | — | 0.5 d | — |
| B | Move Billing into it | A | 0.5 d | C, D, E |
| C | Move Plugins, Integrations, Deka AI pages, Zoho import | A | 0.5 d | B, D, E |
| D | All companies and All users links | A | 0.25 d | B, C, E |
| E | Overview page | A | 1 d | B, C, D |
| F | Audit page | A | 1 d | after B (reads billing audit) |
| G | Redirects, docs, browser check, release | B–F | 0.5 d | — |

**Step A — the cluster.**
- Create `support/src/Filament/Clusters/DekaAdmin.php` (class `DekaAdmin`,
  slug `deka-admin`, label "DEKA Admin", own `NavigationGroup` case or
  sort after Settings; translation keys in every locale support ships,
  `php -l` each).
- `canAccessClusteredComponents()`: true only if the user is installation
  staff (`CompanyContext::canSwitchCompanies()` is the existing staff rule;
  reuse it, do not write another) **and** at least one clustered page
  passes `shouldRegisterNavigation()` and `canAccess()`, as `Settings` does.
- Support names no other plugin: it holds only the cluster class.
- Tests (support, new `Filament/DekaAdminTabTest.php`): tab hidden for a
  Company Admin, a plain user and a guest; shown for a Super Admin; full
  admin page render passes (top-bar outage rule, AGENTS.md "Never write a
  Blade directive word").

**Step B — Billing.**
- Each billing resource and `BillingAudit`: `$cluster = DekaAdmin::class`,
  slugs `billing/plans`, `billing/subscriptions`, ... , navigation group
  "Billing". Delete `Clusters/Billing.php` only after nothing references it
  (grep).
- Update the protected decision "Settings opens Companies" (mark the
  Billing sort rule *superseded*, reason: Billing left the top bar) and the
  `AdministrationScreensTest` assertions that name Billing URLs.
- Redirect `/admin/billing/{path}` to `/admin/deka-admin/billing/{path}`.
- Tests: platform-billing `AdministrationScreensTest`, `BillingScreensTest`,
  plus "old billing address redirects".

**Step C — platform pages.**
- Move to `DekaAdmin`: `PluginResource` (group "Modules"), `Integrations`
  (support; keep `IntegrationSchemaRegistry` unchanged), assistant `Usage`
  and `SavedAnswers`, sales `ZohoImport` and `ZohoComparisons` (group
  "Platform"). Keep each slug's last part; add redirects.
- `ZohoComparisons` is also opened by a member Company Admin: keep it in
  Settings and only link it from DEKA Admin (link rule from step D). Check
  the same for every page before moving it: if anyone who is not staff may
  open it, it stays where it is and gets a link.
- Every page keeps its own `canAccess()`; the move must not change who can
  open it. Test per page: a non-staff user gets 403/redirect by direct URL
  at the new address.
- Tests: support `PlatformIntegrationsTest`, assistant `AnswersWithoutAiTest`
  (Saved answers) and usage tests, sales `ZohoImportPageTest`,
  `ZohoComparisonsPageTest`, plugin-manager Plugins page tests.

**Step D — All companies and All users.**
- In `DekaAdmin`, add navigation items "All companies" and "All users"
  linking to `CompanyResource::getUrl()` and `UserResource::getUrl()`
  (security), registered by security, visible to staff only. The resources
  stay in Settings, so clients' Settings › Companies and Settings › Users
  do not change.
- Tests (security): links present for staff, absent for a Company Admin;
  a Multi-Company Admin following the link sees only assigned companies
  (existing `CompanyResource::getEloquentQuery()` rule).

**Step E — Overview page.**
- `support/src/Filament/Clusters/DekaAdmin/Pages/Overview.php`, first page
  of the cluster, excluded from Shield (like Integrations), staff only.
- Sections come from a registry in support (pattern:
  `DashboardCardRegistry`), each filled by the plugin that owns the rule:
  platform-billing (companies and plans; money: received this month, open
  and overdue platform invoices, grace and read-only via
  `SubscriptionLifecycle`), security (attention: setup problems via
  `CompanyProvisioningStatus`, invitations pending over 7 days), support
  and fleet/assistant (health: last scheduled runs, `failed_jobs` count,
  `fleet_telematics_runs`, Deka AI tokens against budget). Support never
  names those plugins.
- A Multi-Company Admin's figures count only assigned companies
  (`CompanyResource::getEloquentQuery()` or `assignedCompanyIds()`).
- Each figure links to the list it counts; a link only if the route exists
  (`Route::has()`, AGENTS.md "A link to a resource that registers
  conditionally").
- Polling at most every 5 minutes (AGENTS.md "Overview All tab").
- Tests: each figure equals its source list's count on a fixture; a
  Multi-Company Admin never counts another company; page renders with a
  plugin missing.

**Step F — Audit page.**
- `security/src/Filament/Clusters/DekaAdmin/Pages/PlatformAudit.php` (or
  in support with a registry, same rule as E). Rows only from records that
  already exist: impersonation rows (`security.impersonation_*` in
  `chatter_messages`, with reason), grant changes from
  `PluginEntitlementService`, plan/seat/account-type and billing actions
  (the Billing audit source), base-currency changes
  (`company.base-currency-changed`). Never a business record, never chatter
  on one.
- Read past the scopes, `whereIn(company_id, allowed)`: all for a Super
  Admin, `assignedCompanyIds()` for a Multi-Company Admin.
- Filters: company, kind, staff member, date. No export of reasons to
  anyone but a Super Admin (decide in review if needed).
- Tests: shows each kind; a Multi-Company Admin sees only assigned
  companies; a business record's chatter never appears; a client admin
  gets 403.

**Step G — finish.**
- One redirect test covering every moved address.
- Update `docs/saas-operations.md` (where staff find things), the guide
  articles for Super Admin (`GuideAudience`), CHANGELOG (user words),
  AGENTS.md protected decision "DEKA Admin tab", `docs/ux-findings.md`.
- Browser check on production as Super Admin after deploy; check Sentry.

**Out of scope.** No new permission model, no change to who may do what,
no partner/reseller view (CR-8).

### CR-9 — Deliverables and investor demo (P0 for the demo)

- Assemble the brief's eight deliverables from CR-1…CR-7 evidence.
- Demo script: the brief's ten steps, on real features only, with a scorecard
  of measured KPIs (time to provision, steps, first-login time).
- **Demo date: 2026-12-17** (user, 2026-12-03).
- **Demo date (owner, 2026-12-14): 17 December 2026.** Deliverables 1-7
  are finished before it, and the two records that disagree are re-checked.
- **Script, scorecard and deliverables status: `docs/investor-demo.md`** (drafted 2026-12-05). Next: the timed dry run on production (by 2026-12-12), then deliverables 1-7.
  *Dry run done 2026-12-10* (v1.20.1, company #10, all ten steps passed, no
  Sentry errors, cleaned up the same night; results and presenter notes in
  `docs/investor-demo.md` §3, findings U136-U144). Still open: invitation
  email check (the dry run set passwords), deliverables 1-7.
- **Plans in production, 2026-12-03** (user: "Lower prices for Africa"). All
  prices are in USD; the yearly price is 10 × monthly (two months free).

  | Plan (code) | Seats | Monthly | Yearly | Modules |
  |---|---|---|---|---|
  | Starter (`starter-2026`) | 3 | $12 | $120 | contacts, products, sales, invoices, payments, accounts, accounting |
  | Growth (`growth-2026`) | 10 | $29 | $290 | Starter + purchases, inventories, barcode |
  | Business (`business-2026`) | 25 | $59 | $590 | Growth + employees, time-off, attendances, timesheets, projects, recruitments, maintenance |
  | Enterprise (`enterprise-2026`) | unlimited | $129 | $1,290 | Business + manufacturing, logistics |

  The plans were created through the Super Admin plan screen (`PlanCatalog`,
  the only writer). The old inactive "Starter (draft)" (`starter`) is left as
  it was. No company is subscribed yet.
