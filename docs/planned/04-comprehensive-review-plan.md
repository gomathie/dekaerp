# Comprehensive SaaS review: plan

Plan for `docs/completed/comprehensive-review-brief.md` (the audit brief). Written 2026-11-12.
Status: **decided 2026-11-12 (section 4); in progress: CR-1 baseline taken, CR-10 defects already fixed. Coverage re-checked against the brief 2026-11-12 (section 7).**

## 1. What the review found

The brief asks for an audit and redesign as if little existed. Most of it is
already built. The SaaS administration plan
(`docs/completed/saas-administration-billing-audit-plan.md`, packages SAAS-00 to
SAAS-15) delivered onboarding, the automatic Company Admin, invitations,
seats, plans, invoices, payments, extensions, read-only enforcement,
impersonation and the test/commercial account type. All of those are in
"review": built and tested, but not measured end to end in a browser.

So this plan does **not** restart the audit from Phase 1. It:

1. proves what exists, end to end, as the brief's acceptance list demands;
2. builds only the real gaps: per-company currencies, a provisioning status,
   default role templates, partners/resellers;
3. produces the brief's deliverables from evidence, not from a fresh survey.

## 2. Requirement map (brief phase → current state)

Evidence is the code and the SaaS plan's handoffs. "Built" means code and
tests exist; it does not yet mean a browser walk-through was recorded.

| Brief requirement | State | Evidence / gap |
|---|---|---|
| 1.1 Architecture facts (tenancy, roles, modules) | Built | Shared database, `BelongsToCompany` + `CompanyScope`, `company_plugin` grants, tenant roles inside memberships (AGENTS.md) |
| 1.2 AS-IS onboarding flow, measured | **Missing** | Never timed or click-counted. CR-1 |
| 2 Benchmark (Pilot, Odoo, Zoho, ERPNext, Stripe…) | **Missing** | CR-2 |
| 3.2 One-form company creation | Partial | Company form + Administrator section (`CompanyOnboarding`, atomic). Needs the brief's 5-field minimum and country defaults. CR-4 |
| 3.3 First user is Company Admin automatically | Built | `CompanyAdministratorInviter::administratorRoleIds()`: Company Admin + business role; existing email reused as membership |
| 3.4 Add user → role → invite | Built (partly) | Invitations with seats (SAAS-06/07). No role templates (Finance Manager, HR Manager…). CR-5 |
| 4 Super Admin "View as user" | Built | `TenantImpersonation` (SAAS-15): password re-entry, reason, 60 min, audit, session restore. User decided **nothing extra is blocked** (protected decision); the brief's "block sensitive actions" conflicts. Decision D-CR-3 |
| 5.1 Plans: modules, users, prices per period | Built | `PlanCatalog`, plan modules and seat limit applied on commercial switch |
| 5.2 Billing lifecycle (invoice, pay, credit, overdue, read-only, reactivate) | Built | SAAS-09..11, 10B. Upgrade/downgrade proration and credit notes: verify in CR-3 |
| 5.3 Partner / reseller layer | **Missing** | No reseller model. CR-8 (P2) |
| 6 Platform currency catalog | Partial | `currencies` table has `active`, `decimal_places`, `rounding`. No per-country defaults. CR-6 |
| 6.2 Company base + permitted currencies | **Missing** | Company has one `currency_id`. No permitted-currency list. CR-6 |
| 6.3 Billing vs accounting currency separation | Partial | Platform invoices snapshot their own currency; base-currency change after postings is not locked. CR-6 |
| 7 End-to-end and negative tests | Partial | Many feature tests; no recorded browser run of the 15-step journey. CR-3 |
| 8 Provisioning service, idempotent, lifecycle | Partial | Onboarding is one transaction (no half-created company). No visible status (Draft → Invited → Active…). CR-7 |
| 9 Investor scorecard and KPIs | **Missing** | CR-9 |
| 10 UI/UX specification | Partial | Screens exist (SAAS-12/13); no spec document. Folded into CR-1/CR-4 |
| 12 Deliverables 1–8 | **Missing as documents** | CR-9 assembles them |
| Existing companies preserved | Rule | Every package below ships a backfill migration and a test against existing rows |

## 3. Work packages

Order is by dependency and by what the investors will see first. Effort is
calendar days of agent work, including tests.

| ID | Package | Priority | Effort | Depends on |
|---|---|---|---|---|
| CR-1 | AS-IS walk-through, measured | P0 | 0.5 | — |
| CR-2 | Benchmark (Pilot first) | P1 | 1 | — |
| CR-3 | End-to-end acceptance run | P0 | 1 | CR-1 |
| CR-4 | Five-field company creation | P0 | 1.5 | CR-1, D-CR-1 |
| CR-5 | Role templates for company users | P1 | 1.5 | D-CR-2 |
| CR-6 | Company currencies | P1 | 3 | D-CR-4 |
| CR-7 | Provisioning status and recovery | P1 | 1.5 | CR-4 |
| CR-8 | Partners / resellers | P2 | 5–7 | D-CR-5 |
| CR-9 | Deliverables and investor demo | P0 (demo) | 1.5 | CR-3…CR-7 |
| CR-10 | Finish the SaaS administration plan | P0 defects / P1 | 3 | CR-3 for the smoke |
| CR-11 | Company activity log (added 2026-11-13, user) | P1 | 2 | Reason on reset/cancel (accounting A2b) |
| CR-12 | Admin tab for installation staff (added 2026-12-29, investors via owner) | P1 | 3–4 | D-CR-12..15 |

### CR-1 — AS-IS walk-through, measured (P0)

- Walk the current flow in a browser on a **local** installation as Super
  Admin: create company → administrator → plan → login as the new admin →
  invite a second user. Production only for read-only observation.
- Record screens, required fields, clicks, time, confusing steps, and every
  failure, with screenshots.
- Output: AS-IS flowchart and the baseline numbers the KPIs need.
- Acceptance: a table of steps with counts; nothing claimed that was not done.

**Baseline, 2026-11-12 (read-only, production Super Admin, nothing
submitted).** Admin → Companies → New company is one page with **8 sections,
22 fields, 3 required**:

| Section | Fields (required *) |
|---|---|
| Company Information | Company Name *, Registration Number, Company ID, Tax ID, Website |
| Address Information | Street 1, Street 2, City, Zip Code, Country, State |
| Additional Information | Default Currency *, Company Foundation Date |
| Administrator | Administrator email, Administrator password |
| Account type | Account type * (test / commercial) |
| Plugins | module checklist |
| Branding | logo upload, colour |
| Contact Information | phone, mobile, email |

Findings for CR-4:
- **No plan on this form.** A subscription is assigned afterwards on another
  screen, so "create company → assign plan" is two trips.
- **No administrator name.** Only email and optional password; the account is
  named from the email.
- **Currency is required but not inferred from Country**, which sits in a
  different section above it.
- **All 8 sections are open at once**; 19 of 22 fields are optional and could
  sit under one collapsed "More details" section.
- Still to measure (needs the user's go-ahead, D-CR-6): clicks and time to a
  working first login, through the throwaway test company.

### CR-2 — Benchmark (P1)

**Findings, 2026-11-12 (documentation only; nothing observed in a live
system).**

| Area | Pilot Telematics (docs 7.10) | Odoo | ERPNext / Frappe | DEKA today | Adopt |
|---|---|---|---|---|---|
| Create client | One call/form: tax ID + **price plan required**; returns the account's first admin login and password ([creating_an_account](https://docs.pilot-gps.com/creating_an_account.html)) | Settings → Companies → New: name, address ([companies](https://www.odoo.com/documentation/19.0/applications/general/companies.html)) | First-run wizard: language and **country, which sets currency and fiscal year**; later companies via Company → New ([setup](https://docs.frappe.io/erpnext/setting-up)) | 8 sections, 22 fields, 3 required; **no plan**, no admin name | **Plan chosen on the create form** (Pilot); **country sets currency** (ERPNext; built 2026-11-12, not pushed) |
| First admin | Created with the account, credentials returned | Invitation e-mail when the user is saved | User created in the wizard | Created with the company (invite or password), Company Admin + business role | Already equal or better |
| Users and rights | Roles and rights per account; owner-only rights | Allowed companies + default company per user; record rules | Role per user | Tenant roles per membership; no role templates | CR-5 role templates |
| Pricing | Price plans per account or **per partner**, applying to new objects only ([tariffs](https://docs.pilot-gps.com/setting_up_tariffs.html)) | Plan-level licensing | — | Plans, prices, invoices, payments, credit, read-only on overdue | Already strong |
| Partners | Partner: price plan, currency, login; sub-partners; one partner price list covering its accounts ([partners](https://docs.pilot-gps.com/how_to_add_a_partner.html)) | Parent/branch companies | Many companies per site | None | CR-8: partner with a default plan that covers its clients |
| Blocking | Block / unblock users and vehicles; disabled users list | Archive users | Disable users | Read-only company on overdue; user deactivation | Already equal |

**Strongest lessons:** (1) Pilot puts the **price plan on the creation form**:
the account is commercially complete in one step. DEKA's biggest onboarding
gap. (2) ERPNext lets **country drive currency and fiscal defaults**. (3)
Pilot's partner model is a price list plus a login, with sub-partners: a
small, clear target for CR-8. Labels: everything above is *documented*; none
of it was tried in a live Pilot, Odoo or ERPNext system.

- Pilot Telematics docs (both sites) for client, contract, partner, first
  user, privileges, tariffs, balance. Then only the relevant workflows of
  Odoo, Zoho, ERPNext, Stripe Billing.
- Each claim labelled documented, observed or assumed, with links.
- Output: the brief's comparison table, and a short "what to adopt" list.

### CR-3 — End-to-end acceptance run (P0)

- The brief's 15-step journey (section 7.2) and the negative list (7.3), run
  on a local installation with Mailpit for invitation mail.
- Where a feature test already covers a step, cite it; run the browser for the
  rest. Record PASS / FAIL / BLOCKED / NOT IMPLEMENTED per step.
- Every FAIL becomes a fix with a test, recorded the four-place way.
- **Observed 2026-12-14 (owner, production, phone):** the invitation email
  for the test company "Invitation Test Co (delete me)" arrived in Gmail on
  a phone and rendered legibly in dark mode: DEKA logo, inviter and company
  named, Create account button, expiry date (4 days), and the fallback
  link. Step "invitation mail arrives": PASS (observed). Still to record:
  opening the link, choosing a password and landing signed in on the
  dashboard, then deleting the test company (deleting it revokes the
  pending invitation, `Invitation::revokeForDeletedCompanies()`). Findings
  U145-U146 in docs/ux-findings.md.

**Run 2026-11-14 in production, v1.10.0** (D-CR-8; local server was
crashing). Super Admin `smooth@admin.local` (user-provided test admin).
Throwaway company **#7 "CR3 Test Ghana Ltd"**, account type Test (14 days),
GHS + USD, all 19 modules; users #5 (administrator) and #6 (accountant),
`+cr3` aliases of the user's mailbox, passwords set on the forms, no e-mail.

| Step | Result |
|---|---|
| Super Admin sign-in | PASS (11.4 s) |
| Create company: country, currency, admin password, Test type, modules | PASS, ~13 actions, saved in 9.7 s. Country did not change the preset USD (U21) |
| Plan on the form | BLOCKED: no plans exist in production; Test type hides the plan anyway. *Superseded 2026-12-03: four plans exist; the 2026-12-10 dry run used Growth* |
| Setup status on the list (CR-7) | PASS: "Active" (admin can sign in) |
| Administrator first sign-in, forced password change | PASS (13.5 s); no explanation shown (U26, U27) |
| Users list isolation | PASS: administrator sees only their company's users |
| Administrator assigns a ready-made role (CR-5) | **PASS after hotfixes v1.11.1 + v1.11.2** (rechecked in production 2026-11-14: all eight templates offered, menu shows 13 modules). Was **FAIL**: only "Company Admin" offered. Production's Admin2 (the administrator's business role) lacks part of every template (all of HR, Payroll, Standard Employee; 124/142 Logistics; 108/333 Inventory), and a Company Admin may assign only roles within their own permissions. Same cause: the administrator's menu shows 5 modules of 19 granted |
| Second user created with Accountant (by Super Admin) | PASS |
| Accountant least privilege | PASS: Sales, Invoices, Accounting only; Users and Companies 403 |
| View as user (impersonation) | PASS: password + reason, banner with end time, user's own permissions |
| End impersonation, session restored | PASS |
| Company Activity log (CR-11), as administrator | PASS: user created, modules granted, impersonation start/end by Smooth; shows "User #6" (U30) |
| Base currency section (D-CR-4) | PASS: "Change base currency" on the edit page for Super Admin |
| Billing lifecycle | NOT RUN in production on purpose: posted invoices and payments are immutable, a test would leave permanent records; covered by `platform-billing` tests |
| Currencies GH/ZM/DRC (CR-6 acceptance) | PARTIAL: only GHS, USD, ZMW are active in production; EUR, ZAR, CDF need activating |
| Invoice currency follows the company list (CR-6) | PASS: new invoice defaults to GHS, offers GHS and USD only (ZMW excluded) |
| Accounting setup with the Ghana template (A4, v1.11.0) | PASS: GRA/SSNIT/Tier 2/WHT accounts, VAT 20 % sale and purchase, exempt 0 % pair, 16 tax distribution lines copied |

**Open from the run:** (1) ~~user decision: give Admin2 the template
permissions (Roles screen) or choose another business role for new
administrators~~ *closed 2026-12-14 (owner: "give Admin2 the template
permissions"):* already built on 2026-11-14 (`erp:sync-permissions` calls
`RoleTemplateProvisioner::coverBusinessRole()` on every deploy). Read-only
production check 2026-12-14: the business role (id 2, now named "Business
Administrator") holds all 1,357 permissions of the eight templates, none
missing; (2) ~~activate EUR, ZAR, CDF~~ *closed 2026-12-14 (owner:
"activate EUR, ZAR and CDF"):* ZAR and CDF were already active (since
2026-11-14); EUR (id 125) switched on in production the same day, one row,
`active` only. No currency observer exists; it now appears in pickers and
in the daily rate sync; (3) ~~create real plans~~ *closed 2026-12-14
(read-only production check):* four active plans exist since 2026-12-03 -
Starter (3 seats, USD 12/month, 120/year), Growth (10 seats, 29/290),
Business (25 seats, 59/590), Enterprise (no seat limit, 129/1,290) - plus
the inactive "Starter (draft)" from the CR-3 run. Prices are in USD only, which is intended for now (owner, 2026-12-14:
"USD only is fine for now"); (4) U21-U30
in `docs/ux-findings.md`. The test company is left active for the user to
look at; as a Test account it turns read-only by itself when its 14 days end
(2026-11-28). Its two users can then be archived from Users and logins.

### CR-4 — Five-field company creation (P0)

- One form: company name, plan, administrator name, administrator email;
  country optional (D-CR-1). When a country is given, currency (CR-6 table,
  GHS / ZMW / CDF), language and timezone follow it; otherwise the platform
  defaults. Seat limit and modules from the plan.
- Optional "Advanced" section: trial instead of plan, custom seats, extra
  currencies, branding, notes.
- Reuses `CompanyOnboarding::create()`; no second creation path.
- Existing companies untouched (no new mandatory column).
- Acceptance: a Super Admin creates a working company from those five fields,
  and the administrator receives the invitation.

**Built 2026-11-12 (not yet seen in a browser).** Country fills the currency
(shipped in v1.7.1). The plan is chosen on the create form and starts in the
onboarding transaction (`CompanyOnboarded` event →
`StartPlanAtOnboarding`; Super Admin, commercial only). Administrator name
appears when a password is set; an invited administrator gives their own
name on acceptance, so the field is not required (decision taken while the
user was away: requiring it would duplicate the acceptance form). Address,
Branding and Contact fold on create. Language and timezone from country were
**not** built: companies have no language or timezone column today, so it
would be a new schema for a default nobody reads yet; revisit with CR-6.
Details and tests: `docs/change-log.md` 2026-11-12.

### CR-5 — Role templates for company users (P1)

- Seeded, editable templates: Finance Manager, Accountant, HR Manager,
  Payroll Officer, Sales Manager, Inventory Manager, Logistics Manager,
  Standard Employee. Each maps to Shield permissions of the modules it covers,
  and only to modules the company has.
- Tenant roles stay inside memberships (protected). A Company Admin can never
  grant a platform-only ability (existing guard).
- Acceptance: "Add user → name, email, role → invite" in one modal.

**Blocked on a decision (2026-11-13).** D-CR-2 says each company gets its
own editable copy, but roles are installation-wide: `roles` has no company
column and Spatie keeps `(name, guard_name)` unique, so eight copies per
company cannot even share a name. Options:
- **A. Shared templates (smallest).** Eight global roles, editable only by
  installation staff; a Company Admin assigns them inside a membership as
  today. Changes D-CR-2 (a company cannot adjust its own copy).
- **B. Per-company roles.** Add `roles.company_id` (null = global), make the
  unique key `(company_id, name, guard_name)`, scope the Roles screen and
  every role picker to the current company, and refuse a role from another
  company in `TenantRoleAssigner`. Matches D-CR-2; security-sensitive and
  touches Shield's role resource, so 2–3 days with tests.
Recommendation: A now, B only if a client actually asks to edit a role.

**Built 2026-11-13, option A (decided while the user was away; reverse by
asking for B).** `Security\Services\RoleTemplateProvisioner`: eight
installation-wide roles, created by `erp:sync-permissions` on deploy only when
missing, so Roles-screen edits survive. Access per plugin is full / standard
(no delete or restore) / view. Never a security, role, plugin, bypass or
impersonation permission. Assignment is unchanged: a Company Admin can give
only a role whose permissions they hold. The "one modal: name, email, role →
invite" acceptance is the existing invitation form; not rebuilt.

### CR-6 — Company currencies (P1)

- Platform: the existing `currencies` catalog (no second table); add a
  country → default currency map.
- Company: base accounting currency (existing `currency_id`) plus a
  `company_currency` list of permitted transaction currencies, chosen by the
  Super Admin; the Company Admin picks from that list.
- Base-currency change after posted entries (D-CR-4): allowed for a Super
  Admin only after a confirmation that names how many posted entries exist;
  audited with old and new currency, actor and reason. Posted entries keep
  their own currency and rate; reports state the currency they are in.
- Separation: platform billing currency stays on the subscription/invoice
  (already snapshotted).
- Backfill: each existing company gets its current base currency as its only
  permitted currency, so nothing changes until someone adds more.
  *Superseded 2026-11-13 (agent, user away): that backfill would block
  companies already invoicing in other currencies. No backfill; an empty
  list means every active currency.*

**Part 1 built 2026-11-13:** `company_currencies`, `Currency::permittedFor()`,
staff-only "Currencies" section on the company form, applied to invoice, bill,
quotation and purchase-order pickers. **D-CR-4 built the same day:**
`Account\Services\BaseCurrencyChange` plus a Super Admin "Base currency"
section on the company edit page (change log entry). **API built the same
day:** `Support\Rules\PermittedCurrency` on the invoice, sales order,
purchase order and payment requests; no import sets a currency. **Remaining
pickers built 2026-11-14:** journal, journal entry line, payment screen, pay
action (the invoice's own company), Logistics shipment and expense. Left
unrestricted on purpose: the account and vendor-price pickers (configuration,
not transactions) and the company's own base-currency fields. Still to do:
the browser acceptance below.
- Acceptance: Ghana GHS + USD/EUR, Zambia ZMW + USD/ZAR, DRC CDF + USD/EUR
  configured and used on an invoice; a base-currency change after posting
  asks for confirmation and is audited.

**Acceptance run on production, 2026-12-03 (in progress):** test
companies #8 "CR6 Test Zambia Ltd" (ZMW + USD, ZAR) and #9 "CR6 Test DRC SARL" (CDF +
USD; EUR is inactive in production, so not offered) created from the company
form. Both came out with no journals or taxes: a CRITICAL defect, company
events from the company form reached no plugin (fixed v1.18.36, change log
2026-12-03). UX findings U123–U127. Still to do after the hotfix: set up
accounting for #8 and #9, then post an invoice in each permitted currency.

### CR-7 — Provisioning status and recovery (P1)

- A visible company lifecycle, separate from subscription state: Draft →
  Invited (admin has not logged in) → Active → Suspended → Closed, derived
  where possible (invitation accepted, read-only) rather than stored twice.
- Companies list filter "Invited, not yet active" and a "resend invitation"
  action (links already exist in Users and logins).
- Acceptance: no company shows Active while its administrator cannot log in.

**Built 2026-11-13 (not yet seen in a browser).** Derived status column,
filter and "Resend invitation" on the companies list, installation staff
only (`CompanyProvisioningStatus`). Draft was dropped (a company exists only
once created); Suspended is left to the billing screens so security does not
depend on platform-billing. Details: `docs/change-log.md` 2026-11-13.

### CR-8 — Partners / resellers (P2)

- DEKA → Partner → client companies. A partner user can create companies and
  assign plans within a partner price list; sees commercial status only, if the branch feature can work we may leave it that way for now. That way the multicompany admin can be termed as a reseller to reduce the work load at this moment.
  never the client's accounting, HR or payroll records.
- Largest package; needs its own design document first.
- *Decided 2026-12-14 (owner): later.* Until a real partner signs, a
  Multi-Company Admin acts as the reseller (assigned companies only). CR-8 is
  designed when a partner signs, not before.

### CR-10 — Finish the SaaS administration plan (P0 defects, P1 rest)

Decided 2026-11-12 (D-CR-7). Every SAAS package is built but in "review".

1. **Defects first (P0): both already fixed (checked 2026-11-12).** The
   SaaS plan's "Known related defects" were written before the fixes:
   `EditUser::mutateFormDataBeforeSave()` now gives a promoted Company Admin
   `global` (pinned by `ResourcePermissionMismatchCharacterizationTest`), and
   security migration `2026_10_28_000001` adds the unique `(user_id,
   company_id)` on `user_allowed_companies` (refusing to run over duplicates).
   Nothing to build.
2. Seat checks on the remaining entry points (imports, API, services) listed in
   SAAS-00's inventory, through `SeatCapacityService`, no second rule.
3. Operational controls: alerts (scheduler not running, invoice generation
   failing, oldest due subscription) and a reconciliation report recomputing
   invoice balances and credit from immutable rows.

   *Checked 2026-11-13: nothing to build.* Every path that writes
   `user_allowed_companies` already goes through `SeatCapacityService`: user
   create/edit pages, invitation create and accept, company creator attach,
   `CompanyAdministratorAccount`. There is no user API and no import of
   users; employees do not create users. `erp:install` attaches only the
   platform administrator, who uses no seat (D-SAAS-03).
   *Item 3 built 2026-11-13:* `php artisan platform-billing:health-check`,
   read-only, exits non-zero on balance drift (through
   `PlatformPayments::reconcile()`) or an active subscription more than a day
   past `next_invoice_at` (scheduler or invoice job stalled). *Scheduled
   2026-11-14 (agent, user away):* daily at 06:00, after the 02:15 invoice
   run; a failure is reported to Sentry, whose alert rules carry it.
4. *Done 2026-11-13:* operator guide `docs/saas-operations.md`; the stale
   `accepted_at` note in `AGENTS.md` was already marked superseded.
   SAAS-14 documentation, including the stale `AGENTS.md` note it owns.
5. Local browser smoke (still required for this CR-10 pass). The 2026-11-14
   production journey is historical evidence only; it does not replace the
   requested local Sail/Mailpit run. Production was not accessed for this pass.
   Mark each SAAS package "done" only when its local smoke is evidenced and
   its gaps are closed or recorded.

#### CR-10 progress — 2026-11-30 (in progress)

Working branch: `chore/cr-10-finish`, from `develop`. The owner authorized
continuation and decisions while away. No push, merge or production access.

| Gap or check | Source | Current disposition | Severity |
|---|---|---|---|
| Website entitlement middleware was defined and directly tested but not registered on the customer panel; a company customer could keep using the portal after the grant was revoked. | SAAS-05 review finding; `CustomerPanelProvider`; `EnsureCustomerPortalIsEntitled` | **Fixed in this branch:** customer auth middleware now runs `Authenticate` then the entitlement guard persistently; shared customers with no company remain eligible. `PanelMiddlewareTest` pins the registration/order; Plugin Manager's direct guard test covers shared and company customers. Full SupportFeature is running. | CRITICAL, closed in code; full suite pending |
| Invitation mail failure test mocked `Mail::to()`, while D16's `CompanyMailer` sends through `Mail::mailer()->to()`. | SAAS-07 onboarding/mail; `CompanyOnboardingTest` | **Fixed in test:** mock the mailer returned by `Mail::mailer()`. The single failing case passes on `aureuserp_testing_cr10_security_retry` (1 test, 5 assertions). | RELATED, closed |
| Seat last-seat race has no two-connection regression test. The existing service takes a company row lock and counts active memberships plus pending reservations. | SAAS-06 handoff; `SeatCapacityService`; `SeatCapacityTest` | **Open verification gap:** no concurrent last-seat test was found in the current suite. No capacity rule was duplicated or changed. | RELATED |
| Read-only enforcement is registered on Eloquent create/save/delete events plus the company-settings event. Direct query-builder/bulk updates and quiet writes do not pass those model events. | SAAS-09/14 read-only assessment; `CompanyReadOnlyWriteGuard`; `PlatformBillingServiceProvider` | **Open:** a broad write-path inventory is needed before claiming every tenant write is covered. A single safe guard over arbitrary query-builder and queued-job writes has not been identified; no partial enforcement was added. *Inventory done 2026-12-14, see "CR-10 write-path inventory" below: four query-only user actions are now checked; what remains is listed there as decisions, not unknowns.* | CRITICAL → RELATED |
| SAAS-09A handoff's five old gaps are stale. | SAAS-09A handoff; D-SAAS-08 addendum; `DiscountCodeTest`, recurring invoice tests, migration `2026_11_11_000001` | **Closed by later code/user decision:** next N invoices are free (confirmed again by the user 2026-11-30); code terms lock after redemption; company-list codes require a company; the DB cap check and row lock protect redemption count. | RELATED, closed |
| Browser acceptance for company onboarding, seats, entitlements, billing screens, grace/extensions, trial expiry, impersonation and role assignment lacks local evidence. | CR-3 and SAAS-12/13/15 handoffs | **Open:** local Playwright/Mailpit run has not started. Existing feature tests may substitute for individual steps only when they directly prove that step; no screenshot is claimed. | RELATED |
| Earlier CR-3 production run left currency setup and plan creation pending, and its old test company is past its stated trial end. | CR-3 run table, 2026-11-14 | **Open / not inspected:** no production read or write was performed in this pass. Local browser evidence and any necessary operator follow-up will be recorded separately. | RELATED |

**Verification so far (local only):** `aureuserp_testing_cr10` —
PlatformBillingFeature passed, 126 tests / 656 assertions, 1,926.76s.
`plugins/systems365/support/tests/Feature/Plugins/PanelMiddlewareTest.php` passed,
3 tests / 10 assertions, 104.26s. `aureuserp_testing_cr10_security_retry` —
the corrected CompanyOnboarding mail-failure case passed, 1 test / 5
assertions, 94.44s. The earlier full SecurityFeature run on
`aureuserp_testing_cr10` reported 217 passed / 1 failed / 919 assertions in
2,464.45s; its sole failure was the test mock described above. A complete
SecurityFeature rerun is still required. SupportFeature is currently running;
its exact totals and failure details are pending. PluginManagerFeature has not
started. Browser smoke, Pint, final gap review and commit remain pending.

#### CR-10 write-path inventory — 2026-12-14

Scope: every query-builder write, `DB::table()` write, `insert`/`upsert` and
`*Quietly` call in `plugins/systems365/*/src` (about 230 sites, from two
greps kept in the handoff). Each was read for one question: does a guarded
model write of the same company run first, in the same flow?

| Class | Sites (examples) | Verdict |
|---|---|---|
| After a guarded model save, same transaction | API `update` + `sync*Lines` (invoices, bills, credit notes, refunds, orders, agreements, fiscal positions, journals); `Reconciler`, `StockValuation`, `OrderFromBill`, `PickBatches::finish`, warehouse and order-line hooks, `*Quietly` recomputes in `Move`, `Operation`, `Location`, `WorkOrder`, `ShipmentTotals` | Covered: the save is refused first and the transaction rolls back |
| Starts with a guarded model write, then query updates by design | Customer messages (`schedule()` saves, then status by query so a no-user job can deliver); invoice reminders (`firstOrCreate`/`save`, then delivery status) | Covered |
| Deliberately allowed in a read-only company | Share-link open count; customer opt-out (unsubscribe); stop-link revoke (reduces exposure); chatter read flags and followers; table views; What's New seen; Deka AI conversations, ratings and saved answers (help stays usable) | Allowed: not business data, or the customer's own right. Revisit only with the user |
| Platform, setup or console | Plugin install/uninstall, `erp:sync-permissions`, `AccountingSetupService`, `ChartLocalizer`, `PaymentWaysProvisioner`, backfills, `DocumentNumberGenerator`, discount slots, seat limits, company mail/SMS servers, Usage page | Staff or provisioning; staff pass the guard anyway |
| **Query-only user actions (gap, fixed)** | `StockCounts::fill()` (deleted the lines, then the re-creation was refused: an emptied count), `classify()`, `setClass()`; `WorkCenter::unblock()`; `ProductAttribute` (no company of its own: attributes tab and API) | **Fixed:** they call `Support\Services\CompanyWrites::assertAllowed()`, which platform-billing answers with `assertCompanyMayWrite()` |

**Still open, as decisions (not found gaps in business data):**
1. *Users, invitations, roles and memberships* are not company models, so a
   read-only company's administrator can still invite users and change roles.
   Whether a locked company may manage its own people is a user decision.
   *Decided 2026-12-14 (owner): allowed.* A locked company may still invite,
   remove and re-role its own users (for example to remove someone who left);
   its books stay locked. No change needed.
2. *Global inventory settings pages* (`ManageLogistics`, `ManageWarehouses`)
   write operation types after saving settings that are not company-scoped;
   that is the shared-settings design, not the read-only guard.
3. A new query-only write must call `CompanyWrites::assertAllowed()`; nothing
   enforces that automatically. A database-level hook (`DB::beforeExecuting`)
   was considered and not built: a statement does not say which company it
   writes, and sessions, notifications and the allowed rows above would need
   their own exemptions.

Test: platform-billing `SubscriptionReadOnlyEnforcementTest` "refuses a write
made only by query in a read-only company and allows it in a writable one",
"refuses adding or removing a product attribute in a read-only company".

### CR-11 — Company activity log (P1)

*Added 2026-11-13 at the user's request: "every company may need an activity
section to find out who changes what, who deleted what." Order agreed: after
the accounting reset/cancel reason (accounting plan, A2b), before A7.*

*Built 2026-11-13 (awaiting push): `security/.../Settings/Pages/ActivityLog.php`
with filters, Excel export (`ActivityLogExporter`), five languages. Two
defects found and fixed at the source while auditing (step 1): deletes were
never recorded (`HasLogActivity` dropped events without field changes), and
every chatter message took the actor's session company instead of the
record's (`HasChatter::addMessage`). Reasons for reopening a document now
carry an event, so they appear too. Not done from step 1: the coverage list
of models without `HasLogActivity` and the backfill of old rows with a null
company; old rows with no company simply stay out of the log (safe default).
Tests: `security/tests/Feature/Authorization/ActivityLogTest.php`.*

**Already there (reuse, no second log).** `HasLogActivity` on 25 models
writes create / update / delete rows to `chatter_messages` (`company_id`,
`causer`, `event`, `properties` old → new). `SecurityAuditLogger` records
user, role, password and impersonation events. Today both are readable only
per record, so a deleted record's history cannot be found.

**Build.**
1. *Audit first (half a day).* List models without `HasLogActivity` that
   matter (manual journal entries, settings, lock date, roles) and add it to
   the important ones. Count `chatter_messages` activity rows with a null
   `company_id`; backfill from the owning record where it can be read, and
   report the rest.
2. *Page.* "Activity Log" in Settings: one table over activity messages and
   security audit rows. Columns: when, who, module, record (name kept for
   deleted records), action, changes (old → new), reason. Filters: user,
   module, action, date range. Click opens the record when it still exists.
   Export to Excel. Read-only: no edit or delete anywhere.
3. *Access.* Company Admin of that company plus a new page permission;
   always filtered to the active company, read scope-free by `company_id`
   (an actor's scope must not hide or widen it). Installation staff see all
   companies in "All companies" mode. Module switch does not apply (core).
4. *Tests.* Two-company isolation; a deleted record still listed; reason
   shown; export scope equals the filtered table
   (`getTableQueryForExport()`); generated page permission asserted.

**Not now.** Retention or archiving (keep everything until storage says
otherwise); a field-by-field diff for every model (only logged attributes).

### CR-12 — Admin tab for installation staff (P1, added 2026-12-29)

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

## 4. Decisions (user, 2026-11-12)

| ID | Question | Decision |
|---|---|---|
| D-CR-1 | Is country required on the new-company form? | **Optional.** When given, it fills currency, language and timezone; when empty, the platform defaults are used. Four required fields: company name, plan, administrator name, administrator email |
| D-CR-2 | Ship role templates? | **Yes, editable per company:** each company gets its own copy of the eight roles and its admin can adjust them |
| D-CR-3 | Block sensitive actions while impersonating? | **No; keep the earlier decision:** nothing extra is blocked, every write is logged with the real administrator's id, and the banner shows the session |
| D-CR-4 | Base currency after posted entries? | **Allow with a warning.** A Super Admin may still change it after confirming a warning that names the posted entries; the change is audited (old and new currency, actor, reason). Posted entries keep their own currency and rate |
| D-CR-5 | Partners/resellers when? | **After the investor demo** (P2) |
| D-CR-6 | Where does CR-3 run? | **Local, plus one throwaway company in production** with account type "test", invitations only to an address the user provides; deleted or closed afterwards |
| D-CR-7 | Finish the SaaS administration plan inside this one? | **Yes, as CR-10** |
| D-CR-8 | (2026-11-14) CR-3 is blocked locally: run it in production? | **Yes**, on the D-CR-6 throwaway "test" company, invitations to `+alias` addresses of the user's own mailbox; closed afterwards |
| D-CR-9 | (2026-11-14) Measure clicks and time (CR-2)? | **Yes**, during the CR-3 run |
| D-CR-10 | (2026-11-14) Partners/resellers model? | **Postponed** until after the demo (confirms D-CR-5) |
| D-CR-11 | (2026-11-14) Alert when the scheduler stops? | **Yes:** Sentry cron monitors on the invoice run and the health check |
| D-CR-12 | (2026-12-29) Who sees the Admin tab? | **Super Admin and Multi-Company Admin.** A Multi-Company Admin sees only pages they may already open, for their assigned companies |
| D-CR-13 | (2026-12-29) Companies in Admin or Settings? | **Both:** "All companies" for staff under Admin; clients keep Settings › Companies for their own company |
| D-CR-14 | (2026-12-29) Admin home page? | **Yes, a platform overview:** companies, active and trial, trials ending, overdue invoices, money received this month, setup problems, last job runs |
| D-CR-15 | (2026-12-29) Old addresses? | **Move and redirect (301)** |
| D-CR-16 | (2026-12-29) Tab name? | **"DEKA Admin"**: "Admin" alone would be confused with the clients' Company Admin role |
| D-CR-17 | (2026-12-29) All users for staff? | **Yes, both places**, like Companies |
| D-CR-18 | (2026-12-29) Platform-wide audit? | **Yes**, a staff-only page of staff actions already recorded; never business records |
| D-CR-19 | (2026-12-29) Overview figures? | **All four sections:** companies and plans, money, attention, system health |

## 5. Order and estimate

CR-10 defects → CR-1 → CR-3 → CR-4 → CR-9 demo draft (about 5 days) gives the
investors a measured, working one-form onboarding. Then CR-6, CR-5, CR-7 and
the rest of CR-10 (about 8 days). CR-2 runs alongside. CR-8 after the demo.

Every package follows the project rules: one suite per database, the
four-place record for each guard, backfill for existing companies, and
production pushes only after its suites are green.

## 6. Acceptance (from the brief)

| Brief criterion | Covered by |
|---|---|
| Super Admin creates a company from one simple form | CR-4 |
| First Company Admin created and invited automatically | Built; proven in CR-3 |
| Company Admin activates and logs in | Built; proven in CR-3 |
| Company Admin creates and manages a second user | Built; CR-5 improves |
| Super Admin manages subscription and module access | Built; proven in CR-3 |
| Super Admin assigns base and additional currencies | CR-6 |
| Super Admin reviews billing, payment and account status | Built; proven in CR-3 |
| Super Admin impersonates an authorized test user | Built; proven in CR-3 |
| Impersonation ends and the session is restored | Built; proven in CR-3 |
| Cross-company access and privilege-escalation tests pass | Existing suites; CR-3 adds the brief's negatives |

## 7. Coverage check against the brief (2026-11-12)

The plan was re-read against every phase of the brief. Status: **not done**.
CR-1 has its baseline; CR-10's defects are already fixed. CR-1's timing and
CR-2 to CR-9 are still open, so the plan stays in `planned/`.

These brief items were missing or only implied, and now belong to a package:

| Brief item | Added to | What it adds |
|---|---|---|
| 5.2 Commercial lifecycle, 17 steps (create → plan → invoice → pay → credit → renew → upgrade → downgrade → extra module → more seats → discount → overdue → suspend → reactivate → cancel) | CR-3 | Run as a second script next to the 15-step journey. PASS / FAIL / NOT IMPLEMENTED per step. Upgrade and downgrade proration, invoice correction, credit notes and duplicate payments are checked explicitly |
| 5.2 Six separate balances and statuses (customer account balance, invoice balance, credit balance, subscription status, payment status, operational status) | CR-3, CR-9 | Show that each is shown separately on the Super Admin billing screens. A screen that merges two of them is a CR-3 finding |
| 7.4 Three personas, measured (Super Admin, Company Admin, Partner) | CR-1, CR-3 | CR-1 measures the Super Admin. CR-3 measures the Company Admin's first login and user invite. The Partner persona waits for CR-8 (D-CR-5). Usability defects go into `docs/ux-findings.md` |
| 8 Provisioning audit events | CR-7 | One audit row per step: company created, administrator invited, invitation accepted, plan applied. The lifecycle screen reads from these rows |
| 8 Safe retries | CR-7 | "Resend invitation" and "retry provisioning" are idempotent. A second click does not create a second membership or invitation |
| 4.2 High-risk actions while impersonating | D-CR-3 kept | Nothing is blocked (user decision). CR-3 shows that a password, role or bank-detail change made during impersonation is audited with the real administrator's id. If any is not, that is a defect |
| 11 Tools inventory | CR-9 | One paragraph in the deliverables naming the tools used: Pest, Playwright MCP, Sentry, Supabase read-only. Nothing is installed for this |
| Existing companies: migration tested against existing rows, rollback | Every package | Each migration gets a test that seeds pre-existing companies, plus a written rollback in its change-log entry. This is already in the project rules and is listed here so CR-6 and CR-7 do not miss it |

No new package was needed. The estimate rises by about 0.5 day, for CR-3's
second script.
