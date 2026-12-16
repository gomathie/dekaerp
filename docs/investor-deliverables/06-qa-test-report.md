# Deliverable 6: QA test report, company onboarding and administration

Prepared 2026-12-14 against production v1.21.12, updated for v1.22.0 (2026-12-15). Requirement: comprehensive
review brief, Deliverable 6. Executed tests (Part A) and proposed tests
(Part B) are kept strictly apart.

## Evidence rules

- A test is **executed** only when a dated record exists. The records used
  are:
  - `docs/planned/01-comprehensive-review-plan.md` (CR-3, CR-6, CR-10).
  - `docs/investor-demo.md` §3 (dry run).
  - `docs/ux-findings.md`.
  - `docs/change-log.md` (dated verification lines).
- **Manual production runs:**
  - Who and what: a Super Admin drove the browser on production, against
    throwaway test companies (#7, #8, #9, #10). Real clients were never
    touched.
  - Timings: measured with a stopwatch or browser timing.
  - Screenshots: none are attached to this report.
- **Automated tests:**
  - These are Pest feature tests running against a local PostgreSQL test
    database in the Sail container.
  - A pass count is quoted only where `docs/change-log.md` or the plan
    recorded it, with its date.
  - Where no count was recorded, the row says "covered by test; no recorded
    count". It does not claim a pass.
- **Severity scale:**
  - Critical: data integrity or isolation at risk.
  - High: a core step is blocked.
  - Medium: works with a workaround.
  - Low: cosmetic or wording.
  - None: no defect.

## PART A: EXECUTED TESTS

## A1. Production acceptance run, CR-3 (2026-11-14, v1.10.0)

Setup:

- Throwaway Test company #7, 14-day trial, GHS + USD, all 19 modules.
- Two users: an administrator and an accountant. Passwords were set on the
  forms, so **no email was sent**.

Evidence: plan §CR-3 run table, and `docs/ux-findings.md` U21 to U30.

| ID | Objective | Steps executed | Expected | Actual | Result | Severity | Recommended fix |
|---|---|---|---|---|---|---|---|
| CR3-01 | Super Admin can sign in | Sign in | Dashboard | Dashboard in 11.4 s | PASS | None | |
| CR3-02 | Create a company with minimal input | Create company: country, currency, admin password, Test type, modules | Company saved, admin created | ~13 actions, saved in 9.7 s. Country did not visibly change the preset USD | PASS | Low (U21; later found to be a ~5 s round trip, not a bug) | None needed |
| CR3-03 | Plan chosen on the same form | Look for a plan | Plan selectable | No plans existed in production; a Test account hides the plan anyway | BLOCKED | Medium (data) | Create plans (done 2026-12-03); empty-state hint (U25, done) |
| CR3-04 | Setup status visible | Companies list | "Active" once the admin can sign in | "Active" | PASS | None | |
| CR3-05 | Administrator first sign-in with forced password change | Private window, sign in, change password | Clear prompt, password changed | Worked in 13.5 s; no explanation shown | PASS | Low (U26, U27) | Banner and sign-out notice (done 2026-11-14) |
| CR3-06 | Users list isolation | As administrator, open Users | Only own company's users | Only own company's users | PASS | None | |
| CR3-07 | Administrator assigns a ready-made role | Add user, pick a role template | All 8 templates offered | **First run: FAIL.** Only "Company Admin" offered, and the menu showed 5 of 19 granted modules. The administrators' business role lacked template permissions | PASS after hotfixes v1.11.1 + v1.11.2 (rechecked the same day: 8 templates, 13 modules) | High (at the time) | Done: `erp:sync-permissions` gives the business role every template permission; test `RoleTemplateTest` |
| CR3-08 | Second user created with Accountant role | Super Admin creates user | User active | Created | PASS | None | |
| CR3-09 | Least privilege | Sign in as accountant | Sales, Invoices, Accounting only | As expected; Users and Companies answered 403 | PASS | None | |
| CR3-10 | Impersonation start | Users and logins → Impersonate, password + reason | Banner with end time, target's permissions | As expected | PASS | None | |
| CR3-11 | Impersonation end | End impersonation | Session restored | Restored | PASS | None | |
| CR3-12 | Activity log | As administrator, open Activity log | User created, modules granted, impersonation start/end | All shown; subject read "User #6" | PASS | Low (U30, done) | |
| CR3-13 | Base currency control | Company edit page | "Change base currency" for Super Admin | Present | PASS | None | |
| CR3-14 | Billing lifecycle | Not run | | Not run on purpose: posted platform invoices and payments are immutable | NOT RUN | | See B6 |
| CR3-15 | Currency list for Ghana/Zambia/DRC | Check active currencies | GHS, USD, EUR, ZMW, ZAR, CDF usable | Only GHS, USD, ZMW active | PARTIAL, since resolved | Medium (configuration) | ZAR and CDF active by the dry run; EUR activated in production 2026-12-14. All six now usable |
| CR3-16 | Invoice currency follows the company list | New invoice | GHS default; GHS and USD only | As expected; ZMW excluded | PASS | None | |
| CR3-17 | Ghana chart template | Accounting setup | Ghana accounts and taxes | Ghana tax and payroll accounts, VAT pairs, 16 distribution lines | PASS | None | |

## A2. Currency acceptance on production, CR-6 (2026-12-03 to 12-04, in progress)

Setup: test companies #8 (Zambia: ZMW + USD, ZAR) and #9 (DRC: CDF + USD),
created from the company form.

Evidence: plan §CR-6; change log 2026-12-03 (v1.18.36) and 2026-12-04
(v1.18.37 to v1.18.39); `docs/ux-findings.md` U123 to U127 and the
2026-12-04 section.

| ID | Objective | Steps executed | Expected | Actual | Result | Severity | Recommended fix |
|---|---|---|---|---|---|---|---|
| CR6-01 | A new company is ready to invoice | Create #8 and #9 from the form | Chart of accounts, journals, taxes | **None created**: company events from the form reached no plugin | FAIL, fixed v1.18.36 (with production repair migrations) | **Critical** | Done; test `CompanyModelEventsTest` |
| CR6-02 | Trial days field | Create with Test type, days empty | Clear error | Submit did nothing, no message | FAIL, fixed v1.18.44 (starts at 14) | Medium (U123) | Done |
| CR6-03 | Modules ticked on create | Create without ticking modules | Usable company | Company with no modules | FAIL, fixed v1.18.44 | Medium (U124) | Done; test `OnboardingPlanTest` |
| CR6-04 | USD invoice in a ZMW company | Post USD invoice #433 in #8 | Booked at the day's rate | Posted; rate ~0.1 % off (4-decimal storage) | PASS with defect, fixed v1.18.38 (12 decimals) | Medium | Done; test `CurrencyRatePrecisionTest` |
| CR6-05 | USD invoice in a CDF company | Post USD invoice #434 in #9 | Booked at the real rate | Rate stored as 0, booked 1:1, no warning | FAIL | **Critical** (wrong books) | Done: 12-decimal rates (v1.18.38); refuse to confirm with no rate (v1.18.40). #434 cancelled |
| CR6-06 | Rate source for own currency | Post invoice #435 in #9 | Correct conversion | Shared rate rows mixed in; USD 100 booked as about 519 million CDF | FAIL, fixed v1.18.39 | **Critical** | Done: own currency is rate 1, company rows first. #435 cancelled |
| CR6-07 | Re-test after fixes | Post USD invoice #436 in #9 | Correct conversion | Rate 0.000435; USD 100 booked as 229,885.06 CDF | PASS | None | |
| CR6-08 | Free-text item on invoice | Type an item that is not a product | Line without a product | Server error (DEKAERP-2N) | FAIL, fixed v1.18.37 | High | Done |
| CR6-09 | Currency chips | New invoice in #8/#9 | Choice of permitted currencies | Only the company currency (the "ask currency" switch was off) | FAIL, fixed v1.18.43 | Medium | Done: a company with its own list is always asked; test `SaleCurrencyQuestionTest` |

Open in CR-6: post an invoice **in every permitted currency** in each test
company (see B5).

## A3. Investor-demo dry run (2026-12-10, v1.20.1, production)

Setup: test company #10, Ghana, Growth plan. Passwords were set, so **no
email was sent**. Cleaned up the same night: subscription set to cancel at
period end (nothing invoiced), users archived.

Evidence: `docs/investor-demo.md` §3; change log 2026-12-10; U136 to U144.
No new Sentry issue was recorded after the run.

| ID | Objective | Steps executed | Expected | Actual | Result | Severity | Recommended fix |
|---|---|---|---|---|---|---|---|
| DR-01 | Create company from one form | Name, Ghana, admin email, Commercial, Growth, Create | Company with plan modules | Fill 8.4 s + save 13.0 s. GHS filled. Growth ticked exactly its 10 modules (database checked) | PASS | None | |
| DR-02 | First administrator exists | Company page | Listed under Administrator | Listed | PASS | None | |
| DR-03 | Administrator signs in | Private window | Own dashboard | 13.1 s to "Choose your own password", then Overview | PASS | None | |
| DR-04 | Administrator invites a colleague | Add user, role, submit | User added, seat counted | Added in 14.6 s; seats 2/10. Role defaults to Standard Employee | PASS | Low (U137) | Empty, required role |
| DR-05 | Subscription visible | Billing → Subscriptions | Company's subscription | "No subscriptions yet" until switched to All companies | PASS with workaround | Low (U139) | Say which company is shown |
| DR-06 | Add a module outside the plan | Modules: tick Logistics | New menu for the client | Granted; client saw only Configuration until Enable Logistics | PASS with note | Low (U141) | Hint after grant |
| DR-07 | Extra currencies | Add USD and ZAR | New invoice offers exactly those | GHS, USD, ZAR chips. List shows names only | PASS | Low (U142) | Show ISO codes |
| DR-08 | Billing review | Company billing, then staff billing lists | Status, seats, credit, invoices | Shown. "Switch to commercial" offered on a commercial company | PASS | Low (U140) | Hide once commercial |
| DR-09 | Impersonation | Impersonate colleague with password and reason | Banner, colleague's menu | Started in 16 s; colleague refused Users | PASS | None | |
| DR-10 | End and audit | End impersonation; check logs | Back to staff; events recorded | Ended in 13 s. The note said start/end were only in the security log; a production query on 2026-12-14 found both rows on company #10's Activity log, labelled with the raw event name | PASS (note corrected) | Low | Labels and the support person's name added in v1.22.0 (`ActivityLogTest`, `TenantImpersonationTest`) |
| DR-11 | Module isolation | Client menu without Logistics/Attendance | No such menus | Logistics → Configuration and Attendance settings visible (no other company's data) | FAIL, fixed v1.21.0 | Medium (U136) | Done; tests `PluginEntitlementTest` (logistics), `SettingsPageTest` (attendances) |

Other dry-run findings, all Low: U138 (Resend/Revoke shown with no pending
invitation) fixed in v1.22.0; U143 (repeated old notifications) part fixed
in v1.22.0; U144 (empty invoice date) open.

## A4. Later production findings (2026-12-11)

| ID | Objective | Actual | Result | Severity | Fix and evidence |
|---|---|---|---|---|---|
| PR-01 | Create a Test company after picking a plan | Create rolled back silently: the hidden plan was still sent and refused | FAIL, fixed v1.21.3 | High | Only visible fields are submitted; `OnboardingPlanTest` "creates a test company when a plan was picked before switching to test" |
| PR-02 | A deleted company's invitation stops working | After deleting test company #16, its pending link still opened the password page (HTTP 200) | FAIL, fixed v1.21.5 | **Critical** (account in a deleted company) | Invitations revoked on delete, plus a backfill migration; `InvitationLifecycleTest` |

## A5. Automated tests (Pest feature tests)

Each row is a test file named in the project's protected decisions. "Last
recorded run" quotes `docs/change-log.md` or the plan. It is the last
recorded focused run, not a claim about today's code.

| ID | Test file (plugin) | Objective | Last recorded run |
|---|---|---|---|
| AT-01 | `CompanyAdministratorInvitationTest` (security) | Invitation flow; new user signed in with a fresh session | 53 passed, 170 assertions (2026-11-27, v1.18.0 release check) |
| AT-02 | `CompanyAdministratorPasswordTest` (security) | Password only for members; never re-points another tenant's user | With AT-01: 62 passed, 1 failed (factory phone format, test data), 195 assertions (2026-11-03). Re-run count after the fix not recorded |
| AT-03 | `TenantImpersonationTest` (security) | Who may impersonate, targets, password/reason, 60-minute end | 17 passed, 74 assertions (2026-11-10; again 2026-11-23) |
| AT-04 | `AccountTypeOnboardingTest` + `CompanyOnboardingTest` + `CountryCurrencyDefaultTest` (security) | Test/commercial choice, staff only, rollback on refusal, country → currency | 14 passed, 53 assertions (2026-12-05, v1.18.44) |
| AT-05 | `OnboardingPlanTest` (platform-billing) | Plan on the create form ticks its modules; refusals | 8 passed, 29 assertions (2026-12-11, v1.21.3) |
| AT-06 | `CompaniesListTest` (platform-billing) | Companies list columns and tabs, staff only | 5 passed, 44 assertions (2026-12-11) |
| AT-07 | `AdministrationScreensTest` (platform-billing) | Billing screens, Settings opens Companies | 15 passed (2026-12-10, v1.21.1) |
| AT-08 | `CompanyProvisioningStatusTest` (+ `MultiCompanyAdminTest`) (security) | Setup status rules | 46 passed, 147 assertions (2026-12-11) |
| AT-09 | `CompanySwitcherTest` (support) | Only staff switch company; All companies mode | First run 6 passed, 1 failed (fixture); filtered re-run 1 passed, 21 assertions; Tenancy folder 20 passed, 69 assertions (2026-11-09) |
| AT-10 | `CrossCompanyWriteTest` (support) | No writes into a company the user is not a member of | 5 passed, 11 assertions (2026-11-16, v1.11.3) |
| AT-11 | `SeatCapacityTest` (security) | Seat counting incl. pending invitations | Covered by test; no recorded count |
| AT-12 | `RoleTemplateTest` (security) | Eight templates; business role holds their permissions | 6 passed, 30 assertions (2026-12-07 and 2026-12-10) |
| AT-13 | `CompanyModelEventsTest` (security) | Company form fires the events every plugin listens to | With three related files: 64 passed, 220 assertions (2026-12-03, v1.18.36) |
| AT-14 | `CurrencyRatePrecisionTest` (accounts) | 12-decimal rates; own currency rate 1; no posting without a rate | 8 passed, 21 assertions (2026-12-05, v1.18.40); in a set of 37 passed, 156 assertions (2026-12-04, v1.18.38) |
| AT-15 | `SaleCurrencyQuestionTest` (accounts) | Currency chips and confirmed rate | 13 passed, 120 assertions (2026-12-05, v1.18.43) |
| AT-16 | `InvitationLifecycleTest` (security) + `MigrationRegistrationTest` | Revocation on company delete | 10 passed, 44 assertions (2026-12-11, v1.21.5) |
| AT-17 | `ActivityLogTest` (security) | Activity log scope and access | 7/7 (2026-11-13); with two other files 13 passed (2026-11-30) |
| AT-18 | `OverdueExtensionTest` (platform-billing) | Company-admin 10-day extension, once per invoice | 6 passed (2026-11-10); with a related file 11 passed, 80 assertions (2026-11-09 entry) |
| AT-19 | `PanelMiddlewareTest` (support) | Customer-portal entitlement guard registered | 3 passed, 10 assertions (2026-11-30, CR-10) |

**Whole-suite runs recorded:**

| Suite | Result | Date |
|---|---|---|
| SecurityFeature | 222 passed, 960 assertions | 2026-11-30 (v1.18.7) |
| PlatformBillingFeature | 126 passed, 656 assertions | 2026-11-30 (CR-10) |
| PlatformBillingFeature | 136 passed, 719 assertions | 2026-12-11 |
| SecurityFeature (CR-10 branch) | 217 passed, 1 failed (a test mock, then fixed and passed alone) | 2026-11-30 |

Not completed: the full SecurityFeature re-run, SupportFeature and
PluginManagerFeature on the CR-10 branch. Their totals are recorded as
pending in the plan.

## PART B: PROPOSED TESTS (NOT YET EXECUTED)

None of these has been run. No result is claimed.

| ID | Objective | Preconditions | Steps | Expected | Why it matters / source |
|---|---|---|---|---|---|
| PT-01 | **Concurrent last seat** | Company with seat limit N and N−1 seats used; two database connections | Two invitations (or invite + accept) for the last seat at the same moment | Exactly one succeeds; the other gets the seat message; used seats never exceed N | CR-10 open gap. The service takes a row lock, but no two-connection test exists |
| PT-02 | **Read-only write-path inventory** | A company made read-only (expired trial, or overdue past grace) | For each write path, attempt a write: model saves, bulk query updates, quiet saves, queued jobs, imports, API | Every tenant write refused, or documented as safe | Done by inventory and hotfix v1.21.15 (CR-10); pinned by `SubscriptionReadOnlyEnforcementTest` |
| PT-03 | **Browser acceptance, local** | Local Sail + Mailpit, empty test database | Run the brief's 15-step journey and negative list: onboarding, seats, module grants, billing screens, grace and extensions, trial expiry, impersonation, role assignment | Each step PASS with screenshot | CR-10 item 5. Production runs (A1, A3) do not replace it |
| PT-04 | **Invitation email delivery** | Mailbox you can open (one public webmail, one company domain); real mail settings | Create a company with no password; time the email; open the link; accept | Email within 1 minute; names the company and inviter; link works once; resend renews it | Demo checklist item 2. Never executed: CR-3 and the dry run both set passwords instead |
| PT-05 | **CR-6 invoice per currency** | Test companies #8 and #9 with accounting set up | Post one invoice in each permitted currency (ZMW, USD, ZAR; CDF, USD) and one base-currency change after posting | Correct conversion at 12 decimals; base change asks for confirmation and is audited | CR-6 acceptance still open. Only USD was posted (A2) |
| PT-06 | **CR-3 second script: billing lifecycle** | Local installation only (records are immutable) | Plan → subscription → invoice → overdue → grace → read-only → extension → payment → clears; credit and reversal | Matches the protected billing rules | CR3-14 not run in production by design. Covered today by platform-billing feature tests |
| PT-07 | **CR-7 setup status in a browser** | Companies in each state: Active, Invited, Expired, No administrator, Closed | Open the list and the Needs attention tab; Resend on an expired one | Correct badge; Resend moves Expired to Invited | Built 2026-11-13, never seen in a browser |
| PT-08 | **Impersonation on the Activity log** | Company with an impersonation event | Open Activity log as Company Admin | Rows appear, or the gap is documented | Settled 2026-12-14 by a production query: rows present; labelled and attributed in v1.22.0 |
| PT-09 | **Open dry-run issues re-check** | After fixes for U137 to U144 | Repeat demo steps 4, 5, 6, 7, 8 | Issues gone | U137, U138, U140 to U142 fixed in v1.22.0; U143 part fixed; U144 open. Steps still to repeat on production after v1.22.0 |
| PT-10 | **Full suites on one database each** | Separate test database per suite | Run SecurityFeature, SupportFeature, PluginManagerFeature, PlatformBillingFeature | Zero failures, counts recorded | CR-10 totals pending |

## Limits of this report

- No screenshots, screen recordings or Sentry exports are attached. The
  evidence is the dated written record named in each row.
- The production runs used passwords set by staff, so the email path
  (invitation delivery, link from a real inbox) has never been exercised
  end to end (PT-04).
- Automated counts are from focused runs on separate test databases. They
  were not re-run for this report, and code has changed since several of
  those dates.
- Timings are single measurements on production, not averages.

## Summary

| | Count |
|---|---|
| Manual production checks recorded | 17 (CR-3) + 9 (CR-6) + 11 (dry run) + 2 (later) = 39 |
| Of which failed at first and fixed since | 11 (CR3-07, CR6-01, 02, 03, 05, 06, 08, 09, DR-11, PR-01, PR-02); CR6-04 passed with a precision defect, also fixed |
| Critical defects found by these runs | 4 (CR6-01, CR6-05, CR6-06, PR-02), all fixed and pinned by tests. The Critical read-only write-path gap (PT-02) was closed by the CR-10 inventory and hotfix v1.21.15 (`SubscriptionReadOnlyEnforcementTest`) |
| Not run or partial | CR3-03 blocked, CR3-14 not run, CR3-15 partial |
| Proposed tests not executed | 10 |
