# Deliverable 7: Prioritised backlog

DEKA ERP, 14 December 2026. Production version: v1.22.0 (released 2026-12-15; audited on v1.21.12).
Brief: `docs/completed/comprehensive-review-brief.md`, Deliverable 7.
Companion: `01-executive-audit-report.md`.

## How this list was ordered

The brief gave a P0 / P1 / P2 list. Most of it is now built. This backlog
re-orders what is left by **verified** risk and business impact:

1. Anything that could fail in front of investors on 17 December.
2. Anything that could lose revenue or break a security boundary once
   clients pay.
3. Missing proof (tests and browser checks) for things already built.
4. Commercial growth.

Effort is in agent-days (one agent, one day, tests included). Labels:
**done** (built and in production, with evidence), **partly** (built,
proof or a piece missing), **open** (not built).

Component names are real classes or plugins from the code and plans.

## 1. Open work, in order

### Tier A: before the demo (by 2026-12-16)

| # | Item | Status | Components | Effort | Depends on | Risk | Acceptance criteria |
|---|---|---|---|---|---|---|---|
| A1 | Invitation email check | open | `CompanyAdministratorInviter`, `UserInvitationService`, `Support\Services\CompanyMailer` | 0.1 | Presenter's mailbox | Demo step 3 fails on stage. Email worked once on 2026-11-16 after a mail-domain fix; the dry run set passwords and skipped email | One invitation sent on production to the demo mailbox arrives within 1 minute; its link opens "choose a password"; result recorded in `docs/investor-demo.md` |
| A2 | Where impersonation is logged | done 2026-12-14 | `TenantImpersonation`, `SecurityAuditLogger`, security `ActivityLog`, chatter `Message` | 0.5 (spent) | None | Settled | Rows were on the Activity log under the raw event name (production query, company #10). v1.22.0 labels them and names the support person on every change made meanwhile; tested in `ActivityLogTest` and `TenantImpersonationTest` |
| A3 | Role defaults to "Standard Employee" on Add user (U137) | done v1.22.0 | security `UserForm`, invitation form | 0.25 | None | Wrong role given silently | Role starts empty and is required; test pins it |
| A4 | "Switch to commercial" shown on a commercial company (U140) | done v1.22.0 | platform-billing company Billing panel | 0.25 | None | Confusing on stage; the service already refuses the switch | Action hidden once the account is commercial; test pins it |
| A5 | No hint after granting Logistics (U141) | done v1.22.0 | plugin-manager `CompanyContributions`, Logistics `CompanyProvisioner` | 0.25 | None | Demo step 6 looks broken | After a grant, the company page says where to enable it; or the presenter enables it before the demo (already in the notes) |
| A6 | Currencies searched by name only (U142) | done v1.22.0 | support / accounts currency picker on the company form | 0.25 | None | Slow demo step 7 | Typing "USD" finds "USD, United States dollar" |

A3 to A6 are small. If time runs out, the presenter notes in
`docs/investor-demo.md` §3 already work around each one.

### Tier B: before the first paid subscription

| # | Item | Status | Components | Effort | Depends on | Risk | Acceptance criteria |
|---|---|---|---|---|---|---|---|
| B1 | Read-only write paths (CR-10) | done v1.21.15 (CR-10 inventory, about 230 write sites; `SubscriptionReadOnlyEnforcementTest`) | `CompanyReadOnlyWriteGuard`, `PlatformBillingServiceProvider`, `CompanyAwareSettingsRepository` (`support.company-settings.writing`), inventory operation API update | 2 to 3 | None | A non-paying or expired company can still change data through query-builder, bulk or queued writes that skip model events. Revenue control, not data isolation. A guard that is too broad would block the invoice job and repair migrations (which run with no user) | A written inventory of every tenant write that skips model events; each one guarded or listed with a reason; the known inventory-API "remove moves only" edge closed; one test per guarded path; the platform invoice job and repair migrations still pass |
| B2 | Concurrent last-seat test (CR-10) | open | `SeatCapacityService`, `SeatCapacityTest` | 0.5 | None | Two invitations for the last seat could both pass if the row lock failed. Not seen; not proven | A PostgreSQL test with two connections competing for the last seat: exactly one succeeds, the other gets the seat-limit message |
| B3 | Full suite reruns after CR-10 | partly | SecurityFeature, SupportFeature, PluginManagerFeature | 0.5 (machine time is long: about 40 min per suite) | B1, B2 | A regression hides behind targeted runs | Each suite green on its own test database; totals recorded in the plan |
| B4 | CR-3 second script: 17-step billing lifecycle, local | open | platform-billing: `PlanCatalog`, `SubscriptionLifecycle`, `PlatformPayments`, `OverdueExtension`, `DocumentNumberGenerator` | 1 to 1.5 | Local Sail and Mailpit | Upgrade, downgrade, proration, credit notes and duplicate payments are proven by tests only. Cannot run in production: posted invoices and payments are immutable | Create, plan, invoice, pay, credit, renew, upgrade, downgrade, extra module, more seats, discount, overdue, suspend, reactivate, cancel: PASS / FAIL / NOT IMPLEMENTED each, with screenshots; the six balances and statuses shown separately; every FAIL becomes a fix with a test |
| B5 | Local browser check, then mark SAAS packages done (CR-10 item 5) | open | SAAS-01 to SAAS-15 screens | 1 | B4 (same session) | Packages stay "review" forever; investors see "review" on core features | Onboarding, seats, entitlements, billing screens, grace and extensions, trial expiry, impersonation, role assignment walked locally; each SAAS package marked done or its gap recorded |
| B6 | CR-6 acceptance close | partly | `Currency::permittedFor()`, `Currency::resolveRate()`, `Account\Services\BaseCurrencyChange`, `MoveWorkflow::assertPostable()` | 0.5 | v1.18.38 to v1.18.40 (in production) | The DRC test invoice posted before the rate fix is still booked 1:1; the base-currency change after posting has a test but no browser run | Ghana, Zambia and DRC test companies each post an invoice in every permitted currency at the right rate; a base-currency change after posting asks for confirmation and appears in the audit log |
| B7 | CR-7 browser check and provisioning audit | partly | `CompanyProvisioningStatus`, `CompanyAdministratorInviter::resend()` | 0.5 check; 1 for audit rows | None | "Active" was seen in a browser (2026-11-14); "Invited", "Invitation expired" and Resend were not. One audit row per provisioning step (plan §7) was not built | A company shows each state correctly in a browser; a second Resend click sends no second invitation; decide whether per-step audit rows are needed or drop the item |
| B8 | Health-check cron monitor switched off | open (operations) | `platform-billing:health-check`, Sentry | 0 (paid seat) | Owner | Health check still runs daily and reports failures; only the "it did not run" alert is missing | Sentry monitor active and alerting on a missed run |

### Tier C: after the demo, product and commercial growth

| # | Item | Status | Components | Effort | Depends on | Risk | Acceptance criteria |
|---|---|---|---|---|---|---|---|
| C1 | Partners / resellers (CR-8) | open | New design; interim uses Multi-Company Admin (`MultiCompanyAdminService`) | 5 to 7 (design first) | D-CR-5, D-CR-10 (after the demo) | A partner seeing client books would break isolation | Partner creates companies and assigns plans within its price list; sees commercial status only, never accounting, HR or payroll; tested with two partners and two clients each |
| C2 | Billing lists follow the switcher (U139) | open (owner decided to keep the rule) | platform-billing Subscriptions, Invoices, Payments lists | 0.5 | Owner | Staff read "No subscriptions yet" and think billing is broken | The list says which company it shows and offers "All companies" in one click |
| C3 | Staff see modules the client does not have (U126) | done v1.22.0 ("Not in plan" tag, owner decision) | support navigation, `PluginEntitlement` | 1 | None | Support staff misjudge what a client sees | Staff either see the client's menu or modules the company lacks are marked |
| C4 | Notification noise for Super Admin (U143) | partly v1.22.0 ("System" named) | chatter / notifications | 0.5 | None | Real alerts get missed | Old notifications are not shown again; the actor is named or "System" |
| C5 | Language and time zone from country | open | companies schema (no column today) | 1 | A first client that needs it | Low | New company in Zambia gets its language and time zone without typing |
| C6 | Editable role templates per company (CR-5 option B) | open, only if a client asks | `RoleTemplateProvisioner`, `TenantRoleAssigner`, Shield role resource | 2 to 3 | A client request | Security-sensitive: role names become per company | A company's admin edits its own copy; another company's role can never be assigned |
| C7 | Self-service: plan change and online payment by the client | open | platform-billing; a payment gateway (none today; platform payments are entered by a Super Admin by decision D-SAAS-10) | 3 to 5 plus gateway choice | Owner decision on a gateway | Money movement through a third party | Company Admin upgrades a plan and pays online; the same immutability and audit rules apply |
| C8 | Leftover test companies | open (operations) | Test company from the 2026-11-14 run (read-only since its trial ended, missing its product category and stock locations) | 0.25 | None | Clutter; confusing in lists | Archived or deleted through the UI; its users archived; invitations revoked (automatic since v1.21.5) |
| C9 | Setup status speed on large lists | open | `CompanyProvisioningStatus` | 1 | Past a few hundred companies | Slow companies list | Status computed in batch; list loads in under 2 s with 1,000 companies |

## 2. The brief's list, re-checked

### P0 in the brief

| Brief item | Status | Evidence | Left over |
|---|---|---|---|
| Simplified company creation | done | CR-4; country fills the currency (v1.7.1); plan on the form; plan modules ticked (v1.18.44). Measured 2026-12-10: 5 fields, 21.4 s. Tested: `OnboardingPlanTest`, `CountryCurrencyDefaultTest` | A6, C5 |
| Reliable tenant provisioning | done | Atomic onboarding (SAAS-07, `CompanyOnboarding`); CRITICAL event-name defect fixed in v1.18.36 with repair migrations; tested: `CompanyModelEventsTest`, `PaymentMethodSetupTest` | B7 |
| Automatic first Company Admin | done | `CompanyAdministratorInviter::administratorRoleIds()` gives Company Admin plus the business role; tested: `CompanyAdministratorBusinessRoleTest` | None |
| Administrator activation | partly | Invitation lifecycle (SAAS-06), new session id on acceptance (v1.18.0), email delivery confirmed once (2026-11-16) | A1 |
| Functional company login | done | Measured 2026-12-10: 13.1 s to first screen | None |
| Company user management | done | Eight role templates (CR-5; v1.11.1, v1.11.2); seats on every path (`SeatCapacityService`); tested: `RoleTemplateTest`, `CompanyUserIsolationTest` | A3, B2 |
| Tenant isolation and critical authorization | partly | Cross-company writes refused (v1.11.3, `CrossCompanyWriteTest`); membership roles (SAAS-01); module enforcement (SAAS-05); portal check (CR-10, `PanelMiddlewareTest`); deleted-company invitations (v1.21.5) | B1 (revenue control), B3 |

### P1 in the brief

| Brief item | Status | Evidence | Left over |
|---|---|---|---|
| Super Admin impersonation | done | SAAS-15; passed on production 2026-11-14 and 2026-12-10; tested: `TenantImpersonationTest`. Nothing extra blocked (owner decision D-CR-3) | A2 |
| Centralized company management | done | Companies list columns (2026-12-10), company page on tabs (2026-12-11); tested: `CompaniesListTest` | C3 |
| Subscription lifecycle | partly | Plans, subscriptions, recurring invoices, payments, credit, reversals, grace extensions (SAAS-09 to SAAS-11, SAAS-10B); tested: PlatformBillingFeature 126 tests (2026-11-30) | B4, B5 |
| Currency management | partly | CR-6 in production; 12-decimal rates (v1.18.38); own currency rate 1 (v1.18.39); no posting without a rate (v1.18.40); tested: `CurrencyRatePrecisionTest`, `CompanyCurrencyGuardTest` | B6 |
| Billing usability | partly | Platform and company billing screens (SAAS-12/13); billing records in a side panel (v1.21.1) | A4, C2 |
| Audit logs and provisioning recovery | partly | Company Activity log (CR-11, `ActivityLogTest`); setup status and Resend (CR-7, `CompanyProvisioningStatusTest`); health check daily | A2, B7, B8 |

### P2 in the brief

| Brief item | Status | Evidence | Left over |
|---|---|---|---|
| Partner / reseller onboarding | open | Not built; Multi-Company Admin covers an assigned set of companies meanwhile | C1 |
| Advanced partner commercial controls | open | Depends on C1 | C1 |
| Automated subscription workflows | partly | Invoices raised on schedule, overdue and read-only automatic (SAAS-10, SAAS-10B); payments entered by hand by decision | C7 |
| Additional dashboards and analytics | done for clients | Overview group tabs with six-month charts (v1.21.8 to v1.21.12); a platform-level SaaS dashboard (signups, revenue) is not built | Not ranked |
| Improved customer self-service | partly | Company billing page (SAAS-13); Company Admin adds 10 days of grace once per overdue invoice (SAAS-10B) | C7 |

## 3. Suggested sequence and total

| Window | Items | Effort (agent-days) |
|---|---|---|
| By 2026-12-16 | A1 (A2 to A6 done in v1.22.0) | 0.1 |
| Two weeks after the demo | B1, B2, B3, B4, B5, B6, B7, B8 | 6.5 to 8.5 |
| After that | C1 first (largest commercial value), then C2 to C9 as clients ask | 14 to 20 |

## 4. Decisions needed from the owner

| Item | Question | Default if not answered |
|---|---|---|
| A2 | If impersonation is missing from the Activity log, add it before the demo or change the script line? | Answered 2026-12-14: it was there; labels and the support name added before the demo |
| B1 | May the read-only guard refuse queued jobs that write into a locked company, or only log them? | Answered by the v1.21.15 build: refused (fail closed); platform billing and repairs exempt or skip. May a locked company still manage its own users? Yes (owner, 2026-12-14) |
| B8 | Pay for one more Sentry monitor seat? | Health check keeps running; a missed run is noticed only by its absence |
| C1 | Partner model: a new layer, or Multi-Company Admin renamed "reseller" for now (plan note)? | Multi-Company Admin as reseller until a partner asks for a price list |
| C2 | Keep billing lists on the company switcher (current decision) or list all companies for staff? | Keep the rule; add a clear label |
| C7 | Which payment gateway, if any, for client self-service? | None; payments stay manual |

## 5. Risks across the backlog

- **Test machine time.** A full suite takes about 30 to 40 minutes, and
  suites must run one at a time per database. B3 and B4 are slow for that
  reason, not because of size.
- **Production cannot be used for billing tests.** Posted platform invoices
  and payments are immutable by design. B4 must run locally.
- **Read-only fix touches every plugin.** B1 is the largest open item and
  can break a background job if a write path is guarded wrongly. It needs
  its own release, its own tests, and a Sentry check after deploy.
- **Small fixes ship as hotfixes.** A3 to A6 should go out together, tested,
  not one by one in the last two days before the demo.

## Not verified in this backlog

- Settled 2026-12-14: the customer-portal check first shipped in hotfix
  v1.18.5, 2026-11-30 (production commit `e6a23aba4`).
- Settled 2026-12-14: impersonation appears on the company Activity log
  page (A2); see the A2 row.
- The effort figures are estimates from the plan (CR-8: 5 to 7 days;
  CR-3 second script: about 0.5 day added in the plan, widened here to
  include fixes), not measured.

## Sources

`docs/planned/01-comprehensive-review-plan.md` (CR-1 to CR-11, CR-10
progress table), `docs/investor-demo.md` (dry run and notes),
`docs/completed/saas-administration-billing-audit-plan.md`,
`docs/ux-findings.md` (U126, U137 to U144), `docs/change-log.md`,
`docs/planned/README.md`, and the protected decisions in `AGENTS.md`.
