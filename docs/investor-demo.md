# Investor demo, 17 December 2026 (CR-9)

Plan: `docs/planned/01-comprehensive-review-plan.md`, CR-9. Brief:
`docs/completed/comprehensive-review-brief.md`, Deliverable 8.

Rule from the brief: every step uses a feature that is built and in
production. Nothing is mocked. Where a step leaves a record that cannot be
deleted (a posted invoice or payment), the script says so and shows the
screen instead of creating one.

## 1. Before the day

| # | Check | Who | When |
|---|---|---|---|
| 1 | Dry run of the whole script on production with a throwaway company, timed with a stopwatch; fill the "Dry run" column of the scorecard | Presenter, with Claude reading along | By 2026-12-12 |
| 2 | Invitation emails arrive (Gmail and one company mailbox), within one minute | Presenter | Dry run |
| 3 | Sentry: no new errors after the dry run | Claude | Dry run day |
| 4 | Presenter accounts: the Super Admin login, and a mailbox you can open on the screen for the new administrator | Presenter | By 2026-12-12 |
| 5 | Pick the demo company's name, country (Ghana, Zambia or DRC) and the plan to show (Growth recommended: it includes Inventory, so step 6 can add a module not in the plan) | Presenter | By 2026-12-12 |
| 6 | Browser: zoom 110 %, notifications off, one tab per role (Super Admin; private window for the new administrator) | Presenter | Day |
| 7 | After the demo: cancel the demo company's subscription and archive its users, so it is never invoiced | Presenter or Claude | 2026-12-17 |

## 2. Script (ten steps, about 12 minutes)

Times are targets; the dry run replaces them with measured ones.

| Step | What the audience sees | Where (exact screen and buttons) | Proves | Target |
|---|---|---|---|---|
| 1 | A new company created from one form | Super Admin: Settings → Companies → New company. Type the name, choose the country (currency fills in), administrator email, account type Commercial, choose the plan (its modules tick themselves), Create. (A Test account hides the plan, so the demo uses Commercial; see checklist item 7) | Company created with minimal input | 60 s |
| 2 | The first administrator exists already | The company's edit page: "Administrators" shows the person, "Pending invitation" until they accept; "Users and logins" lists them | Automatic first Company Admin | 10 s |
| 3 | The administrator signs in | Private window: open the invitation email, choose a password, land on the company's dashboard with its own menu | Company Admin can log in | 60 s |
| 4 | The administrator invites a colleague | As the administrator: Settings → Users → Add user, choose a ready-made role (e.g. Accountant), send | Company Admin invites a user; seats counted | 45 s |
| 5 | The subscription | Super Admin: choose **All companies** in the company switcher, open Settings in the menu, press the **Billing** tab at the top of the page (beside the Settings tab), then Subscriptions: the demo company's row: plan, period, next invoice date, status. On the company page: Billing panel (test or commercial, seats used / limit). The amount comes from the plan's price (Billing → Plans → the plan → Add price); a new subscription is Billing → Subscriptions → New Subscription: company, plan price, billing anchor | Subscription assigned | 30 s |
| 6 | Switch on one more module | Super Admin: the company's edit page, Modules: tick one not in the plan (e.g. Logistics), Save. The administrator's window: refresh, the new menu appears | Module enabled per company | 30 s |
| 7 | Extra operating currencies | Company edit page: "Additional currencies", add USD (and ZAR or CDF), Save. As the administrator: New invoice offers exactly those currencies, with today's rate | Per-company currencies | 45 s |
| 8 | Billing and payment status | As the administrator: Company billing (subscription and its status, seats used, unapplied credit, invoices). Then the Super Admin: Settings, the **Billing** tab at the top, Invoices and Payments, read only | Billing reviewed | 60 s |
| 9 | Support access, with consent and a record | Super Admin: the company's edit page, Users and logins → the colleague from step 4 → Impersonate: own password and a reason, Start impersonation. A banner shows the end time; the menu is the colleague's own | Authorised impersonation | 45 s |
| 10 | Back to the Super Admin, with an audit trail | Banner: End impersonation. Back on the Super Admin dashboard. In the administrator's window, Settings → Activity log shows: company created, administrator invited and accepted, user added, module granted, impersonation started and ended by name | Secure return; everything audited | 45 s |

Talking points per step (one line each) go in the presenter's notes after the
dry run.

## 3. Scorecard

"Before" is the 2026-11-12 baseline (CR-1, production, read-only). "Measured"
is the 2026-11-14 production run (CR-3, v1.10.0). The dry run on v1.18.44 or
later fills the last column.

| Measure | Before | Measured 2026-11-14 | Dry run |
|---|---|---|---|
| Create company: required fields | 3 of 22, 8 sections open | 5 to fill (name, country, currency, administrator, type or plan) | 5 filled; Ghana filled in GHS |
| Create company: actions and time | not measurable: plan on another screen, two trips | ~13 actions, saved in 9.7 s, plan blocked (no plans existed) | fill 8.4 s + save 13.0 s = 21.4 s |
| Plan chosen on the same form | No | Built (v1.18.44 ticks its modules) | Growth ticked exactly its 10 modules (database checked) |
| Administrator created automatically | Email only, no name, no status | Yes, with "Active" setup status (CR-7) | Yes, listed under Administrator |
| Administrator first sign-in | not measured | 13.5 s incl. forced password change | 13.1 s to "Choose your own password"; then Overview |
| Ready-made roles offered to the administrator | 1 (Company Admin) | 8 templates (after v1.11.1/v1.11.2) | 8; colleague added in 14.6 s; seats 2 / 10 |
| Impersonation | not available | Password + reason, banner with end time, audited | started 16 s, ended 13 s; colleague refused Users; start and end logged |
| Currencies a company can use | 1 | Company currency + additional list (GHS, USD, ZMW, ZAR, CDF active) | GHS + USD + ZAR in one save; New invoice shows those three chips |
| Time from "New company" to the administrator's first screen | not measurable | not measured end to end | about 35 s of system time (21.4 s + 13.1 s), plus typing |

### Dry run, 2026-12-10 (v1.20.1, production, Claude driving)

*Demo company (owner, 2026-12-14): use #10 for the 17 December demo.*
Read-only production check the same day: commercial, active Growth
subscription, next billing run 2027-01-09, 3 members; it stays writable
through the demo.

Company #10 "DEKA Demo Ghana (dry run)", Ghana, Growth. All ten steps passed;
no new Sentry errors. Cleaned up the same night: subscription set to cancel at
period end (9 Jan 2027, nothing invoiced), both users archived. Email was
skipped (passwords set), so checklist item 2 is still open.

Notes for the presenter (each one changes what you click on the day):

- Step 3: the first sign-in lands on Profile with "Choose your own password";
  press "Update Password" (top right), then Overview opens.
- Step 4: "Add user" starts on "Send invitation" with no role chosen
  (v1.22.0); the form will not send until a role is picked.
- Step 5: Billing → Subscriptions shows only the company in the switcher.
  Switch to **All companies** first, or the list says "No subscriptions yet".
- Step 6: ticking Logistics grants it (Employees comes with it); since
  v1.22.0 the confirmation says it must still be enabled. The administrator
  sees only Configuration until Logistics → Configuration →
  Settings → **Enable Logistics** → Confirm. Then Operations, Fleet,
  Finance and Reporting appear. Show both, or enable it before the demo.
- Step 7: the Additional currencies list shows the code beside the name and
  finds "USD" by its code (v1.22.0). EUR is active in production since
  2026-12-14. The Currencies section is on the Super Admin's form
  only.
- Step 10 (corrected 2026-12-14): the impersonation start and end are on
  the company's Activity log page; the dry-run note missed them because
  they showed the raw event name. Since v1.22.0 they read "Support sign-in
  started / ended", and every change made meanwhile shows the colleague
  and the support person by name. Filter the log by "Support sign-ins".

Found in the dry run and fixed since (not demo blockers): a company without
the Logistics or Attendance module saw their settings in its menu (fixed
v1.21.0); the company Billing panel offered "Switch to commercial" on a
company that already was (fixed v1.22.0). Details in `docs/ux-findings.md`.

### After the demo, 2026-12-18 (staff feedback)

The staff running the demo could not find four things. All four were in
production; the guide sent them the wrong way. Checked on production as
the test admin the same day (company #21):

- **Billing is not inside the Settings list.** The menu's Settings opens
  Companies; Billing is the second tab at the top of that page. The guide
  wrote "Settings → Billing", which reads as an item in the Settings list.
  Steps 5 and 8 now say "the Billing tab at the top".
- **Subscriptions looked empty.** The list shows only the company in the
  switcher. Blue Springs Water (#21) has no subscription, so it said "No
  subscriptions". Choose **All companies** first (already a dry-run note,
  now in step 5 itself).
- **How much to pay.** The amount is not typed on a subscription. It is the
  plan's price (Billing → Plans → the plan → Add price; a price cannot be
  edited, only replaced and deactivated). New Subscription then picks the
  company, the plan price and the billing anchor.
- **"Switch Fleet on" was missing.** The button (Fleet → Configuration →
  Settings, top right) shows only when one company is chosen in the
  switcher, and only while Fleet is off. With All companies chosen there is
  no company to switch; on company #10, Fleet was already on, so the button
  read "Switch Fleet off".

The Help guide now covers these: a Super Admin article "Plans,
Subscriptions and What a Company Pays", and a "Switch Fleet on" section in
the Fleet booking article.

## 4. What is not shown, and why

- **A posted platform invoice or payment.** They cannot be deleted (database
  backstop), so creating one for a demo company leaves it forever. Step 8 shows
  the screens and a real paying client read only. The 17-step billing
  lifecycle is covered by `platform-billing` tests and by CR-3's second
  script (still to run locally).
- **Partners / resellers (CR-8).** Not built; planned after the demo. If
  asked: a Multi-Company Admin already manages an assigned set of companies.

## 5. The other seven deliverables (status)

| # | Deliverable | Source material | Status |
|---|---|---|---|
| 1 | Executive audit report | Plan §1-§2, CR-1, CR-3, `docs/change-log.md` | Final 2026-12-14: `docs/investor-deliverables/01-executive-audit-report.md` |
| 2 | Benchmark report | CR-2 (Pilot, Odoo, ERPNext, sources cited) | Final 2026-12-14: `02-benchmark-report.md` |
| 3 | Current vs proposed workflow | CR-1 baseline, CR-4, this script | Final 2026-12-14, with AS-IS and TO-BE diagrams: `03-current-vs-proposed-workflow.md` |
| 4 | Technical architecture | AGENTS.md multi-company facts, SaaS plan, CR-6, D-CR-4 | Final 2026-12-14: `04-technical-architecture.md` |
| 5 | UI/UX specification | CR-4, CR-7, `docs/ux-findings.md` | Final 2026-12-14: `05-ui-ux-specification.md` |
| 6 | QA test report | CR-3 table, test suites named in the protected decisions | Final 2026-12-14, executed and proposed kept apart: `06-qa-test-report.md` |
| 7 | Prioritised backlog | `docs/planned/README.md`, CR-8, CR-3 second script | Final 2026-12-14: `07-prioritised-backlog.md` |

The deliverables were written from the plans and records, then checked against production and git on 2026-12-14. The two records that disagreed are settled: impersonation start and end are on the company Activity log (production query, company #10; labelled and attributed since v1.22.0), and the customer-portal entitlement check first shipped in hotfix v1.18.5 on 2026-11-30.
