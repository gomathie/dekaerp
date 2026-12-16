# Deliverable 4: Technical Architecture Report

DEKA ERP, production release v1.22.0 (written against v1.21.12). Written 2026-12-14 for the investors'
technical adviser. Scope as set in `docs/completed/comprehensive-review-brief.md`,
Deliverable 4.

**How to read the labels.** Every statement carries one of these:

| Label | Meaning |
|---|---|
| **Built** | In the code on the main development line, with a date or version where known |
| **Tested** | Pinned by a named automated test (Pest, PostgreSQL). This document did not re-run the tests; it relies on the recorded runs |
| **Planned** | Decided or proposed, not built |
| **Not verified** | Taken from project records; not confirmed in code for this report |

Class names are given with their plugin. All plugins live under
`plugins/systems365/<plugin>/src`, namespace `Systems365\<Plugin>`.

---

## 1. Platform in one paragraph

DEKA ERP is a Laravel 13 / Filament 5 application on PostgreSQL. It is one
codebase and **one shared database** for every client company (row-level
tenancy, not a database per tenant). Functionality is split into plugins
(Sales, Invoices, Inventory, Logistics, Fleet and others), each a Laravel
package with its own tables, policies and tests. Four plugins carry the SaaS
platform itself:

| Plugin | Role |
|---|---|
| `support` | Base: the `Company` model, company context, scopes, currencies, per-company mail and SMS |
| `security` | Users, memberships, tenant roles, seats, invitations, onboarding, impersonation |
| `plugin-manager` | Installed modules and per-company module grants (entitlements) |
| `platform-billing` | Plans, subscriptions, platform invoices and payments, the read-only guard |

The dependency direction is fixed: `support` never references the other three.
Plugins contribute UI into another plugin's screens through schema registries
(`Support\...\AbstractSchemaRegistry`, e.g. `CompanySchemaRegistry`), not by
direct reference. **Built.**

## 2. Current tenancy architecture

### 2.1 The company boundary

| Mechanism | Where | What it does | Status |
|---|---|---|---|
| `company_id` column | ~every business table | Owning company of the row | Built |
| `BelongsToCompany` trait | `support/src/Traits/BelongsToCompany.php` | Adds the scope; stamps the creating company on new rows | Built |
| `CompanyScope` | `support/src/Models/Scopes/CompanyScope.php` | Every query sees the active company's rows plus shared rows (`company_id` null) | Built |
| `CompanyContext` | `support/src/Services/CompanyContext.php` | Resolves the active company per request: session, API header, or a forced context for jobs (`runFor()`, `forceActive()`) | Built |
| `OwnershipScope` | `security/src/Models/Scopes/OwnershipScope.php` | Optional per-user narrowing (own / team records). Default is company-wide (`global`) since 2026-09-28 | Built |
| `InheritsParentCompany` | `support/src/Traits/InheritsParentCompany.php` | Child rows take their parent's company, read past the scopes | Built, 2026-09-29 |
| Cross-company write refusal | `CompanyContext::mayWriteTo()` in `BelongsToCompany` | Refuses creating or moving a record into a company the user is not a member of (422 on the API) | Built, v1.11.3 (UF-025). Tested: support `Tenancy/CrossCompanyWriteTest` |

**Why these guards exist (failures they prevent):**

- **Parent reads inside model hooks.** A parent read through a relation is
  itself company-scoped. For a user who cannot see the parent it returns
  null, and the child was then saved as *shared* (visible to every tenant) or
  under the *acting user's* company. `InheritsParentCompany` reads the parent
  with `withoutGlobalScopes()` and hooks `saving`, before the stamping of
  `BelongsToCompany`. Fixed in six models. **Built, tested** (records in
  `docs/completed/company-admin-role-plan.md` §4e-§4j).
- **Event listeners run as the actor, not the record's company.** A queued
  job or another company's user reading a scoped relation gets nothing, and
  the work silently does not happen. Cross-plugin services read explicitly by
  the parent's key. **Built** (convention; e.g. `Logistics\Services\ShipmentFromOrder`).
- **Body-supplied `company_id`.** Before UF-025 an API body could create a
  record in another client's company. **Built, tested** (above).
- **All-companies view for staff.** A Super Admin sees one selected company
  by default; an explicit "All companies" mode exists for platform work.
  Forced API and queued contexts always scope to their forced company.
  **Built** 2026-11-09. **Tested:** support `Tenancy/CompanySwitcherTest`
  ("limits a Super Admin to one company unless they explicitly select all
  companies"), `Tenancy/CompanyExecutionContextTest`.
- **Only installation staff switch company.** Client users stay in their
  default company. One rule, `CompanyContext::canSwitchCompanies()`, enforced
  in `Support\Http\Requests\SetCompanyContextRequest`. **Tested:**
  `CompanySwitcherTest` ("refuses a company switch from a client user who
  belongs to two companies").

### 2.2 Known limits of row-level tenancy (honest view)

- Isolation depends on every model using `BelongsToCompany` and on code not
  bypassing scopes. Raw `DB::table()` writes and bulk query-builder updates do
  not fire model events, so they skip both the company stamp and the
  read-only guard. Mitigation: plugin `CompanyScopingInvariantsTest` suites
  and the review rule in `AGENTS.md`. **Built (tests per plugin); not a
  database-enforced boundary.** PostgreSQL row-level security is not used.
- Shared rows (`company_id` null) are visible to every company by design
  (shared currencies, shared legacy contacts). Pages that must not show them
  filter explicitly (e.g. the Activity log). **Built.**

## 3. Data relationships

```mermaid
erDiagram
    COMPANY ||--o{ USER_ALLOWED_COMPANIES : "has members"
    USER ||--o{ USER_ALLOWED_COMPANIES : "belongs to"
    USER_ALLOWED_COMPANIES ||--o{ COMPANY_MEMBERSHIP_ROLES : "tenant roles"
    ROLE ||--o{ COMPANY_MEMBERSHIP_ROLES : "assigned as"
    USER }o--o{ ROLE : "global roles (staff)"
    COMPANY ||--o{ USER_INVITATIONS : "pending seats"
    COMPANY ||--o{ COMPANY_PLUGIN : "module grants"
    PLUGIN ||--o{ COMPANY_PLUGIN : "granted to"
    PLAN ||--o{ PRICE : "priced by"
    COMPANY ||--o{ SUBSCRIPTION : "subscribes"
    PLAN ||--o{ SUBSCRIPTION : "terms"
    SUBSCRIPTION ||--o{ PLATFORM_INVOICE : "one per period"
    PLATFORM_INVOICE ||--o{ INVOICE_LINE : "lines"
    COMPANY ||--o{ PLATFORM_PAYMENT : "pays"
    PLATFORM_PAYMENT ||--o{ ALLOCATION : "applied by"
    PLATFORM_INVOICE ||--o{ ALLOCATION : "settled by"
    PLATFORM_INVOICE ||--o{ OVERDUE_EXTENSION : "grace"
    CURRENCY ||--o{ COMPANY : "base currency"
    COMPANY ||--o{ COMPANY_CURRENCIES : "permitted"
    CURRENCY ||--o{ COMPANY_CURRENCIES : "allowed as"
```

| Table | Owner plugin | Notes |
|---|---|---|
| `companies` | support | `currency_id` (base), `seat_limit` (null = unlimited), `account_type` (`test`/`commercial`) + `test_ends_at` |
| `user_allowed_companies` | support | Membership; unique `(user_id, company_id)` (security migration `2026_10_28_000001`) |
| `company_membership_roles` | security | Tenant role per membership; composite FK to the membership with cascade, so a role cannot outlive it |
| `user_invitations` | security | Pending invitations count as used seats; `accepted_at`, revoked/expired states |
| `company_plugin` | plugin-manager | A row = that company may use that module (since 2026-10-22) |
| `platform_billing_plans` / `_prices` / `_subscriptions` | platform-billing | Plan and subscription carry `included_plugins` (JSON) and `seat_limit` |
| `platform_billing_invoices` / `_invoice_lines` / `_payments` / `_allocations` / `_reversals` / `_overdue_extensions` | platform-billing | Posted rows immutable; database trigger as backstop |
| `company_currencies` | support | Permitted transaction currencies; empty list = every active currency |
| `security_user_password_vault` | security | Encrypted copy of Company Admin passwords, Super Admin read only, audited |

All **Built**. Note `companies.company_id` is the company's own registration
number (text), not a tenant key.

## 4. Provisioning service design

**Current (built).** `Security\Services\CompanyOnboarding::create()` is the one
entry point for a new company from the company form.

1. The first `Company::save()` wraps its `created` observers in one database
   transaction. Each plugin observes company creation and provisions its own
   part: accounting chart and journals (with country templates), product root
   category (`CompanyCategoryProvisioner`), Head office warehouse
   (`CompanyWarehouseProvisioner`), module grants (`CompanyPluginProvisioner`),
   numbering sequences. **Built.**
2. The administrator is created by invitation or with a password set by staff
   (`CompanyAdministratorAccount`, `CompanyAdministratorInviter`). A refused
   seat or invitation rolls back the company and its partner. **Built**
   2026-11-07 (SAAS-07). **Tested:** security `CompanyOnboardingTest` ("rolls
   back a company and partner when its administrator invitation is refused").
3. The chosen plan starts inside the same transaction
   (`CompanyOnboarded` event → `StartPlanAtOnboarding`). **Built** (CR-4).
4. Invitation mail leaves only after the outermost commit; a mail failure is
   audited and the link stays recoverable by staff. **Tested:**
   `CompanyOnboardingTest` ("creates a company and its administrator
   invitation in one transaction without sending mail before commit").
5. Status is derived, not stored: `Security\Services\CompanyProvisioningStatus`
   (Invited, Active, needs attention) with a "Resend invitation" action.
   **Built** 2026-11-13 (CR-7). **Tested:** `CompanyProvisioningStatusTest`.

**Why the event subclass fix matters.** Eloquent names events after the exact
class. The company form saves `Security\Models\Company`, a subclass, while
every plugin listens on `Support\Models\Company`. Until v1.18.36 new companies
created from the form got no accounting, warehouse or grants.
`Security\Models\Company::fireModelEvent()` now fires under the base name
only. **Built** 2026-12-03, **tested:** `CompanyModelEventsTest` ("reaches
listeners registered on the base company, once").

**Idempotency.** Data migrations and backfills (warehouse, root category,
grants) are idempotent and skip a read-only company rather than force it.
Plugin grants are given to every company only on a plugin's *first* install,
so a re-run never undoes a revocation. **Built.**

## 5. Administrator and company membership model

| Actor | Scope | How it is decided |
|---|---|---|
| Super Admin | Whole platform | Global role; `bypass_company_scope` is platform-only (`User::PLATFORM_ONLY_ABILITIES`) |
| Multi-Company Admin | Assigned companies only | `Security\Services\MultiCompanyAdminService`; `deniesAbility()` withholds sensitive abilities (e.g. impersonate without a grant) |
| Company Admin | One company, as a member | Tenant role on that membership |
| Company user | One company | Tenant roles from role templates (`RoleTemplateProvisioner`) |

Rules, all **Built**:

- **Membership is the tenant boundary.** A role named "Company Admin" is
  true for every company id, so every check asks membership first. Why: a
  global role alone would let one client's administrator act in another's
  company.
- **Roles live inside the membership.** `TenantRoleAssigner` drops any
  company the user is not a member of. Answers are read through
  `TenantRoleResolver`, memoised per request and cleared on any write to
  membership or role tables. **Tested:** `PermissionCheckQueryBudgetTest`,
  `TenantRoleScopingTest`.
- **Seats.** `SeatCapacityService` is the only capacity rule: active
  memberships plus pending invitations; platform staff use no seat
  (D-SAAS-03). New companies start unlimited (`seat_limit` null). Every
  writer of `user_allowed_companies` goes through it (checked 2026-11-13).
  `withLockedCompany()` takes a `SELECT ... FOR UPDATE` on the company row
  before counting. **Tested:** `SeatCapacityTest` ("refuses an invitation
  when the last seat is already in use"). A two-connection race test is
  **not built** (see section 10).
- **A Company Admin may hand out only what they hold.** The business role
  attached to new administrators is kept a superset of every role template by
  `erp:sync-permissions`. **Tested:** `RoleTemplateTest`.

## 6. Authentication and authorization model

| Surface | Guard | Company selection |
|---|---|---|
| Admin panel (staff and client users) | `web` session | Session (`CompanyContext`) |
| Customer portal | `customer` (Partner) | The Partner's own `company_id` |
| API | Sanctum token, read/write abilities | `X-Company-Id` header only, via `support` middleware `ResolveApiCompany` (`api.company`) |

```mermaid
flowchart LR
    A[Request] --> B{Auth guard<br/>web / customer / sanctum}
    B --> C[Company context<br/>session or X-Company-Id<br/>must be in allowedIds]
    C --> D[Module entitlement<br/>plugin.entitlement middleware<br/>canAccess / canViewAny]
    D --> E[Global scopes<br/>CompanyScope + OwnershipScope]
    E --> F[Policies and Shield permissions]
    F --> G[Services re-check<br/>membership, entitlement,<br/>read-only, period lock]
    G --> H[Model hooks<br/>BelongsToCompany stamp,<br/>cross-company refusal,<br/>read-only guard]
    H --> I[(PostgreSQL<br/>unique keys, triggers)]
```

Why each layer exists:

- **API selector is the header only.** A body `company_id` is record data, not
  a selector, and the header accepts exactly `CompanyContext::allowedIds()`.
  An earlier Super Admin shortcut returned 200 with no company. **Built,
  tested:** `CompanyExecutionContextTest` ("lets an API client select a
  company it belongs to").
- **Guests reach `auth:sanctum`** before company and entitlement checks, so
  they get 401, not 403. **Built.**
- **Services repeat the policy.** The Super Admin `Gate::before` skips
  policies, and a Livewire call can be forged, so money, seats, impersonation
  and module services re-check the actor themselves. **Built** (convention,
  e.g. `PlatformPayments`, `TenantImpersonation`, `GoodsReceiver`).
- **Page permissions.** A page's own `canAccess()` replaces Shield's; pages
  return `module enabled && hasPagePermission()`
  (`Support\Filament\Concerns\ChecksPagePermission`). Why: the module check
  alone once opened 13 pages to every user. **Tested:** plugin-manager
  `EntitledPagePermissionTest`.
- **Never gate a module in `Plugin::register()`.** Production caches routes,
  so the company active at cache time would decide routes for everyone.
  Gating is per request. **Built.**
- **Refused pages** redirect signed-in GETs to the dashboard with a notice;
  access stays refused. **Tested:** support `Http/RefusedPageRedirectTest`.
- **Session safety.** A new user's session id is regenerated after setting a
  password (fixation). **Tested:** `CompanyAdministratorInvitationTest`.

## 7. Impersonation architecture

`Security\Services\TenantImpersonation` holds every rule; the screen repeats
none. **Built** 2026-11-10 (SAAS-15). **Tested:** `TenantImpersonationTest`.

| Rule | Detail |
|---|---|
| Who | Super Admin anywhere; Multi-Company Admin only with the `tenant.impersonate` grant and only in assigned companies. Any other user refused, even holding the permission |
| Target | Active tenant member of that company. Never staff or the administrator |
| Start | Administrator's own password plus a reason; audited (`SecurityAuditLogger`) |
| Duration | 60 minutes (`SESSION_MINUTES`) |
| Enforcement | `EnforceImpersonationSession` middleware re-checks every panel request: time, grant, accounts, membership |
| Session hygiene | Each switch migrates the session id and clears the stored password hash |
| Blocking | Nothing extra is blocked (decision D-CR-3); every write is logged with the real administrator's id |

Why the grant is read with `holdsGrant()` and not `can()`: the Multi-Company
Admin `Gate::before` would otherwise grant it to all of them.

## 8. Multi-currency architecture

| Element | Implementation | Status |
|---|---|---|
| Catalog | Shared `currencies` table (active, decimals, rounding) | Built |
| Base currency | `companies.currency_id` | Built |
| Permitted currencies | `company_currencies`; one rule `Currency::permittedFor()`; API rule `Support\Rules\PermittedCurrency` on invoice, order and payment requests | Built 2026-11-13 (CR-6). Tested: `CompanyCurrenciesFormTest` |
| Base-currency change after posting | `Account\Services\BaseCurrencyChange`: Super Admin, reason, audited; posted entries keep their own currency and rate | Built 2026-11-13 (D-CR-4). Tested: accounts `CompanyCurrencyGuardTest` |
| Rate resolution | `Currency::resolveRate()` returns 1 for the company's own currency and reads company rows before shared rows | Built v1.18.39 |
| Rate precision | Rate columns `decimal(24,12)`; feed rounds to 12 | Built v1.18.38. Tested: accounts `CurrencyRatePrecisionTest` |
| Missing rate | Posting a foreign-currency invoice with rate 0 is refused (`rate-missing`), never 1:1 | Built v1.18.40 |
| Confirmed rate | A rate confirmed by a person is kept (`currency_rate_source = manual`, not mass-assignable) | Built 2026-11-24 |
| Document default | `Account\Support\DocumentCurrency`: contact, then journal, then company | Built v1.16.7 |
| Billing vs accounting | Platform invoices snapshot their own currency and amounts | Built (SAAS-10) |

Why twelve decimals: a CDF company's USD rate (about 0.00044) was stored as 0
at four decimals, and the invoice was booked 1:1. Why company rows first:
shared rows are on the base-currency scale, and mixing them booked a USD 100
invoice as about 519 million CDF. Both found in production acceptance runs
and fixed the same week.

## 9. Billing and entitlement relationships

**Entitlements.** `company_plugin` is the single source of which modules a
company may use. Read through `PluginManager\Support\PluginEntitlement` (and
`PluginAccess`), checked at five layers per module: navigation, page/resource
access, policies, API middleware `plugin.entitlement:<plugin>`, and services
(`assertForCompany()`). Core plugins (contacts, partners and similar) are
exempt. Unticking a module another granted module depends on is refused.
**Built** 2026-10-22 / 2026-11-04. **Tested:** plugin-manager
`PluginEntitlementGuardTest`, `PluginAccessTest`.

**Plans drive grants.** A plan lists `included_plugins` and a `seat_limit`.
Starting or switching to commercial applies the plan's modules (union with
existing grants; never removes) through `PluginEntitlementService`.
`PlanCatalog` is the only writer of plans and prices. **Built.**

**Platform invoices** (`platform-billing`), all **Built**, SAAS-10/11:

- One invoice per subscription and period: unique
  `(subscription_id, period_start_at)`; insert and treat a conflict as done.
  **Tested:** `RecurringInvoiceTest` ("issues one invoice per billing period
  and keeps the number when the run is repeated").
- Numbers from `DocumentNumberGenerator` (`DEKA-INV-...`), separate from
  tenant sequences, so a company resetting its numbering cannot move a
  platform number; a failed post consumes no number.
- Snapshots issuer, VAT and amounts; immutable by database trigger.
- Payments are entered by a Super Admin (no payment provider). The reference
  is an idempotency key; allocations lock the payment, then invoices in id
  order. **Tested:** `PlatformPaymentTest` ("holds the payment row lock so a
  second allocation waits its turn", "keeps posted payments immutable in the
  database").
- Daily `platform-billing:health-check` recomputes balances and flags a
  stalled invoice run; failures go to error monitoring. **Built** 2026-11-14.

**Read-only state.** `SubscriptionLifecycle::isReadOnly()` is the one clock:
overdue past grace (day 8 + 10 days), expired or cancelled subscription, or an
ended test account. Overdue extensions (Company Admin 10 days once; Super Admin
one separate grant) extend it, only within the current overdue episode.
`CompanyReadOnlyWriteGuard` listens to every Eloquent `creating`, `saving` and
`deleting` event and to company-settings writes, and refuses tenant writes
for a read-only company; only billing's own models are exempt. **Built,
tested:** `SubscriptionReadOnlyEnforcementTest` ("refuses a queued company
write after the job restores its forced company context"),
`OverdueExtensionTest`.

**Per-company mail and SMS.** `Support\Services\CompanyMailer` and
`CompanySms` choose the transport by the **record's** company; a company's own
server failing never falls back to the platform's. Credentials encrypted,
local hosts refused. **Built** 2026-11-30. **Tested:** support
`Workflows/CompanyMailServerTest`, `Workflows/CompanySmsTest`.

## 10. Proposed improvements (not built)

| Item | Why it matters | Status |
|---|---|---|
| Read-only write-path inventory | The guard covers Eloquent model events and settings writes; bulk query-builder and raw `DB::` writes skip it. About 230 query-only write sites were read one by one (CR-10, 2026-12-14); the user actions that wrote only by query now call `Support\Services\CompanyWrites::assertAllowed()` first. Nothing enforces this for new code automatically (a database-level hook was considered and not built) | **Built** v1.21.15; tested: `SubscriptionReadOnlyEnforcementTest` |
| Concurrent last-seat test | Seat checks lock the company row, but no test races two PostgreSQL connections for the last seat. The audit plan's exit criterion requires it | **Planned**, not built |
| Logistics proof-of-delivery link | The one-time POD token still travels in the URL path (`StopLinkService::issue()` returns `logistics.stop-link.show`), so it can reach access logs. A fragment-based flow was described in an earlier handoff but is not in the code (corrected 2026-11-10). Compensations today: hash-only storage, single use, expiry (4-48 h), rate limit | **Planned**, not built |
| Partners / resellers (CR-8) | DEKA → partner → client companies, partner price list, commercial view only. Interim idea: treat a Multi-Company Admin as reseller | **Planned**, after the investor demo (D-CR-5, D-CR-10) |
| Database-enforced isolation | PostgreSQL row-level security as a second line under `CompanyScope` | **Not planned**; listed as an option for the adviser |
| Local browser smoke of the SaaS journey | Recorded production journey (2026-11-14) is historical; a fresh local smoke is still required by CR-10 | **Planned** |
| CR-6 acceptance on test companies | Post an invoice in each permitted currency for the Zambia and DRC test companies | In progress, **not verified** complete |

## 11. Evidence and limits of this report

Class, table and test names were checked against the repository on
2026-12-14; tests were not re-run (recorded runs: `docs/change-log.md`).
Production statements come from project records, not re-observed. Sources:
`AGENTS.md`, `docs/planned/01-comprehensive-review-plan.md`,
`docs/completed/saas-administration-billing-audit-plan.md`,
`docs/planned/07-logistics-plan.md`.
