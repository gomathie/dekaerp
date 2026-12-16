# Deliverable 1: Executive audit report

DEKA ERP, 14 December 2026. Production version: v1.22.0 (released 2026-12-15; audited on v1.21.12).
Brief: `docs/completed/comprehensive-review-brief.md`, Deliverable 1.
Plan: `docs/planned/01-comprehensive-review-plan.md` (CR-1 to CR-11).

## How to read this report

Every claim carries one of these labels:

| Label | Meaning |
|---|---|
| **In production (version, date)** | Built, released, and running for clients |
| **Measured (date)** | Timed or counted on production by a person or agent |
| **Tested (test name)** | Covered by an automated test that was run |
| **Planned** | Decided, not built |
| **Not verified** | Claimed in a record, but nobody checked it end to end |

No client is named. "Pilot clients" means the companies in Ghana already
using DEKA for daily work.

## 1. Summary

DEKA ERP is a multi-company business system (sales, invoices, accounting,
stock, purchasing, HR, logistics) sold as a subscription to small and
medium businesses in Africa. One installation serves many client companies.
Each company sees only its own data.

The review found that most of the "SaaS control plane" the brief asked for
was already built: company onboarding, first administrator, seats, plans,
platform invoices, payments, read-only on non-payment, and support access
("impersonation"). It closed the real gaps (one-form company creation,
per-company currencies, role templates, setup status, activity log) and
measured the result on production.

**Verdict: ready for the 17 December demo and for controlled pilot growth.
Not yet ready to claim hands-off, self-serve SaaS at scale.** Conditions are
in section 9.

## 2. Current state

| Area | State | Evidence |
|---|---|---|
| Tenant isolation (one company cannot see another) | In production | `CompanyScope` on company-owned records; writes into a company the user is not a member of are refused (v1.11.3, tested: `CrossCompanyWriteTest`) |
| Roles per company membership | In production | A user can be admin in one company and clerk in another (SAAS-01; all 17 suites green, deployed and verified 2026-11-03) |
| Modules per company | In production | Each company gets only the modules it is granted, enforced on menus, pages, policies, API and services (SAAS-03 to SAAS-05, verified 2026-11-05/06) |
| Company creation | In production | One form, plan chosen on it, plan modules ticked (CR-4; v1.18.44, 2026-12-05) |
| First Company Admin | In production | Created with the company, by invitation or password (`CompanyAdministratorInviter`) |
| Seats (user limits) | In production | One rule, `SeatCapacityService`, on every path that adds a member (checked 2026-11-13) |
| Plans, subscriptions, platform invoices, payments | In production | SAAS-08 to SAAS-11; four plans created 2026-12-03 (Starter, Growth, Business, Enterprise; USD 12 to 129 per month; USD only by owner's choice, 2026-12-14). Tested: PlatformBillingFeature, 126 tests, 656 assertions (2026-11-30) |
| Read-only when a company does not pay | In production | `CompanyReadOnlyWriteGuard` for model writes; query-only writes check the same rule since v1.21.15 (CR-10); see section 6 |
| Support access (impersonation) | In production | Password, reason, 60-minute limit, banner, audit on the company's Activity log with the support person named (SAAS-15; v1.22.0; tested: `TenantImpersonationTest`) |
| Company currencies | In production | Base currency plus a permitted list (CR-6, 2026-11-13/14); rates kept to 12 decimals (v1.18.38) |
| Activity log per company | In production | Who created, changed or deleted what (CR-11; tested: `ActivityLogTest`) |
| Partners / resellers | Planned | CR-8, after the demo (decision D-CR-5) |

**Live use.** As of 2026-12-03 no client company was on a platform
subscription: the billing system is built and tested, but has not yet
invoiced a real client. Pilot clients use the ERP modules every day.

## 3. Major findings

1. **Most of the brief was already built.** The SaaS administration plan
   (SAAS-00 to SAAS-15) delivered it in October and November 2026. The
   packages are built and tested but still marked "review", because the
   local browser check that promotes them to "done" has not been run
   (CR-10 item 5).
2. **Onboarding was the weakest part.** 22 fields in 8 open sections, no
   plan on the form, no administrator name (baseline, 2026-11-12). Fixed;
   see section 4.
3. **A silent provisioning failure was found and fixed (CRITICAL).** New
   companies created from the company form got no accounting, no product
   category and no stock locations, because plugins listened for a
   different class name. Found by the currency check on production, fixed
   in v1.18.36 (2026-12-03) with repair migrations for companies already
   affected. Tested: `CompanyModelEventsTest`, `PaymentMethodSetupTest`.
4. **Company Admins could not hand out roles.** Only one role was offered,
   because the administrator's own role lacked the template permissions.
   Found in the production run 2026-11-14, fixed in v1.11.1 and v1.11.2 the
   same day. Eight ready-made roles are now offered (measured 2026-12-10).
5. **A weak currency booked foreign invoices at the wrong rate.** A CDF
   company's USD rate (about 0.00044) was stored as 0 and the invoice booked
   1:1. Only test documents were affected (production checked read-only).
   Fixed in v1.18.38 to v1.18.40: 12-decimal rates, own-currency rate is
   always 1, no posting without a rate.
6. **The read-only rule has an unfinished edge.** See section 6.

## 4. Onboarding friction: before and after

"Before" is the read-only baseline on production, 2026-11-12. "After" is
the timed dry run on production, 2026-12-10, v1.20.1, a throwaway Ghana
company on the Growth plan. All ten demo steps passed with no new errors in
Sentry (error monitoring).

| Measure | Before (2026-11-12) | After (measured 2026-12-10) |
|---|---|---|
| Fields to fill to create a company | 3 required of 22, 8 sections all open | 5 filled; country filled the currency (GHS) |
| Time to create a company | Not measurable: plan on a second screen | 21.4 s (8.4 s filling, 13.0 s saving) |
| Plan chosen on the same form | No | Yes; Growth ticked exactly its 10 modules (database checked) |
| First administrator created | Email only, no name, no status | Yes, listed with a setup status |
| Administrator's first sign-in | Not measured | 13.1 s to "Choose your own password" |
| Ready-made roles for the administrator | 1 | 8; colleague added in 14.6 s |
| Support access | Not available | Started in 16 s, ended in 13 s, both logged |
| Currencies a company can use | 1 | Company currency plus a list; GHS + USD + ZAR set in one save |
| "New company" to administrator's first screen | Not measurable | About 35 s of system time, plus typing |

**Friction still open** (from `docs/ux-findings.md`, all small):

- First sign-in lands on the Profile page; the presenter must press
  "Update Password" (explained by a banner since 2026-11-14).
- Fixed in v1.22.0 (2026-12-14): "Add user" no longer preselects a role
  (U137); granting a module with its own switch, such as Logistics, now
  says it must still be enabled in its Settings (U141); additional
  currencies are found by their code, "USD" (U142).
- Not built: language and time zone from the country (no such column
  exists yet; CR-4 note).

## 5. Commercial administration: weaknesses and what was fixed

| Weakness found | What was done | Status |
|---|---|---|
| Plan assigned on a separate screen after creation | Plan on the create form; starts inside the same transaction | In production (CR-4; v1.18.44) |
| Creating a company could remove a paid plan's modules | Boxes start ticked; save refused while a plan module is unticked | In production (v1.18.44); tested: `OnboardingPlanTest` |
| No view of which companies have nobody able to sign in | Setup status column, filter, "Resend invitation" | In production (CR-7, 2026-11-13); tested: `CompanyProvisioningStatusTest` |
| No alert if the invoice run stops | Daily health check, Sentry cron monitor on the invoice run | In production (2026-11-14). The health-check monitor itself is switched off: no free monitor seat on the Sentry plan |
| Company page crowded | Companies list with Account, Plan, Users and Modules columns; company page on tabs | In production (2026-12-10/11); tested: `CompaniesListTest` |
| Billing lists look empty to a Super Admin | Lists follow the company switcher; staff must pick "All companies" | Open (U139). Owner's decision: keep the switcher rule |
| "Switch to commercial" offered on a commercial company | Shown only on a test company | Fixed v1.22.0 (U140); tested: `AdministrationScreensTest` |
| No partner / reseller layer | Interim: a Multi-Company Admin manages an assigned set of companies | Planned (CR-8) |
| Billing lifecycle never run end to end in a browser (renew, upgrade, downgrade, credit, overdue, reactivate, cancel) | Covered by automated tests only | Open (CR-3 second script). Posted invoices are immutable, so this runs locally, not in production |

## 6. Security risks

### Fixed (all in production unless marked)

| Risk | Fix | Evidence |
|---|---|---|
| A user could create a record inside another client's company by sending its id | Refused unless the user is a member | v1.11.3, 2026-11-16; tested: `CrossCompanyWriteTest` |
| A module switched off for a company was still reachable by direct link or API | Enforced on pages, policies, API and services | SAAS-05, 2026-11-05/06 |
| Customer portal stayed open after the company lost the Website module | Check registered on every portal request | Hotfix v1.18.5, 2026-11-30 (CR-10; production commit `e6a23aba4`); tested: `PanelMiddlewareTest`, `PluginEntitlementGuardTest` |
| A read-only company (trial ended, or overdue past grace) could still change data through writes made only by query | Every such user action asks the read-only rule first (`CompanyWrites::assertAllowed()`); about 230 write sites inventoried | Hotfix v1.21.15, 2026-12-14 (CR-10); tested: `SubscriptionReadOnlyEnforcementTest` |
| A deleted company's invitation link still created an account | Invitations revoked on delete | v1.21.5, 2026-12-11; tested: `InvitationLifecycleTest` |
| Module set-up screens visible to companies without the module | Grant checked | v1.21.0, 2026-12-10 (found in the dry run, U136) |
| Session fixation after accepting an invitation | New session id on sign-in | v1.18.0; tested: `CompanyAdministratorInvitationTest` |
| Support access without control | Own password, reason, 60 min, grant per staff member, audit | SAAS-15; tested: `TenantImpersonationTest` |
| The company's Activity log credited its own employee with changes support made while signed in as them | Each such row also names the DEKA support person; start and end read "Support sign-in started / ended" | v1.22.0, 2026-12-14; tested: `TenantImpersonationTest`, `ActivityLogTest` |
| API reference open to anyone | Sign-in only | v1.17.5 |
| Test runs sending errors to production monitoring | Test runs never report to Sentry | 2026-11-04; tested: `SentryTestEnvironmentTest` |

### Open

| Risk | Severity | What it means | What limits it |
|---|---|---|---|
| A future query-only write that forgets the read-only check | Low | Closed for every write found (v1.21.15), but nothing enforces the rule automatically for new code. A database-level hook was considered and not built | Project rule and a pinned test; reviewed on every change. A locked company may still manage its own users (owner decision, 2026-12-14) |
| Last-seat race not tested | Medium | Two invitations sent at the same moment for the last seat could both succeed if the lock failed | `SeatCapacityService` locks the company row; the database refuses duplicate memberships. The lock is not proven by a two-connection test |
| Full suites not rerun after the CR-10 fixes | Medium | SecurityFeature, SupportFeature and PluginManagerFeature full reruns are still pending | Targeted tests passed for each release (v1.18.5, v1.21.15, v1.22.0) |
| Company Admin passwords kept encrypted for Super Admin recovery | Accepted by the owner | Anyone holding both the app key and the database could read them | Super Admin only, own password re-entered, each read audited; owner decision 2026-11-10 |
| Impersonation blocks nothing extra | Accepted by the owner | Support staff can do anything the impersonated user can | Every action is on the company's Activity log with the support person's name (v1.22.0), and in the application log (decision D-CR-3) |
| Public repository | Ongoing | Attackers can read the code | Project rule: every change reviewed for missing company or permission checks; no secrets in the repository |

## 7. Business impact

- **Faster sales cycle.** A company with its plan and administrator now
  takes about 35 seconds of system time (measured 2026-12-10). Before, it
  could not be done in one trip.
- **Fewer support calls.** Administrators can add their own users with
  ready-made roles, inside a seat limit, without DEKA staff.
- **Pricing is in place.** Four plans exist in production (2026-12-03).
  Billing, read-only on non-payment and grace periods are built and tested,
  but no client is yet billed through them.
- **Growth markets.** Ghana, Zambia and DRC companies can work in their own
  currency plus USD and others; tested on production test companies
  (2026-12-03/04).
- **Operational track record.** Two short production outages: about 30
  minutes on 2026-11-30 (a template error, rolled back) and about 20 minutes
  on 2026-12-03 (dashboards, fixed). Both were found through Sentry, fixed
  the same day, and now have a guard test.

## 8. Recommended changes

In order. Details, effort and acceptance criteria are in Deliverable 7.

1. Before the demo: send one real invitation and confirm it arrives within
   a minute (the dry run set passwords, so email was not checked).
2. Done 2026-12-14: impersonation is on the company Activity log. A
   production query found the start and end rows for demo company #10;
   the 2026-12-10 note missed them because they were labelled with the raw
   event name. Since v1.22.0 they read "Support sign-in started / ended",
   and every change made meanwhile names the support person.
3. Done: the read-only write-path gap (CR-10) closed in v1.21.15.
4. Add the two-connection last-seat test.
5. Run the 17-step billing lifecycle locally (CR-3 second script) and the
   local browser check; then mark the SAAS packages "done".
6. Finish the currency acceptance (re-post the DRC test invoice after the
   rate fix; exercise a base-currency change after posting in a browser).
7. Done in v1.22.0: the small demo findings U137, U138, U140, U141, U142.
8. After the demo: design partners / resellers (CR-8).

## 9. Investor-readiness assessment

| Question | Answer |
|---|---|
| Does the product do what the demo claims? | Yes. All ten steps passed on production, 2026-12-10, using released features only |
| Is client data separated? | Yes, at the application layer, with tests on every known path. No cross-company read gap is open |
| Can DEKA bill clients? | Built and tested; not yet used for a real client |
| Is it safe to scale to many paying clients now? | Close to it: the read-only gap is closed (v1.21.15); the seat race still needs its two-connection test |
| Can partners resell it? | Not yet (planned) |

**Verdict: investor-ready for the demo, with conditions.**

1. The invitation email is checked before 17 December.
2. Met: the read-only gap (CR-10) closed in v1.21.15, before any paid subscription.
3. The billing lifecycle script and the browser check are run and recorded
   within two weeks of the demo.
4. The first paying client goes through platform billing, so the billing
   system has real-world evidence, not only tests.

## Sources

`docs/planned/01-comprehensive-review-plan.md`, `docs/investor-demo.md`,
`docs/completed/saas-administration-billing-audit-plan.md`,
`docs/change-log.md`, `docs/ux-findings.md`, `docs/handover-actions.md`,
and the protected decisions in `AGENTS.md`.
