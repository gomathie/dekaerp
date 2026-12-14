# Deliverable 3: Current vs proposed onboarding workflow

DEKA ERP, investor demo of 17 December 2026. Written 2026-12-14 against
v1.21.12; production is v1.22.0 since 2026-12-15.

Brief: `docs/completed/comprehensive-review-brief.md`, Deliverable 3. Sources:
`docs/planned/01-comprehensive-review-plan.md` (CR-1 baseline, CR-3 run, CR-4,
CR-5, CR-7) and the scorecard in `docs/investor-demo.md`.

## 1. The three measurements

Every number below comes from one of these. Nothing else was timed.

| Name | Date | Version | What it was |
|---|---|---|---|
| Baseline (CR-1) | 2026-11-12 | before CR-4 | Production, Super Admin, read only: the New company form was opened and counted, nothing submitted |
| Run (CR-3) | 2026-11-14 | v1.10.0 | Production, a throwaway test company, the whole journey clicked through |
| Dry run | 2026-12-10 | v1.20.1 | Production, a throwaway demo company, the ten demo steps, stopwatch; cleaned up the same night |

"TO-BE" was the proposal in November. Most of it is now built and in
production; section 4 says which parts are not.

## 2. AS-IS (baseline, 2026-11-12)

```mermaid
flowchart TD
    A["Super Admin opens New company"] --> B["One page: 8 sections, 22 fields, all open"]
    B --> C["Type name, pick currency by hand, pick account type"]
    C --> D["Optional: administrator email and password"]
    D --> E["Save: company exists, no plan"]
    E --> F["Second trip: billing screen, create the subscription"]
    F --> G["Administrator signs in"]
    G --> H["Administrator can assign only one role: Company Admin"]
    H --> I["Colleague added with Company Admin or nothing"]
```

What made it slow or fragile (baseline findings):

- **No plan on the form.** The company was not commercially complete until a
  second screen was used.
- **No administrator name.** The account was named from the e-mail address.
- **Currency not taken from country.** Country sat in another section.
- **Everything open at once.** 19 of 22 fields were optional.
- **One role to give.** A new administrator could not hand out a narrower
  role such as Accountant.
- **One currency per company.**

## 3. TO-BE (proposed November, now largely built)

Solid boxes are in production. Dashed boxes are still planned.

```mermaid
flowchart TD
    A["Super Admin opens New company"] --> B["Name, country, administrator email, Commercial, plan"]
    B --> C["Country fills currency; plan ticks its modules"]
    C --> D["Create: company, administrator, plan, modules and accounting set-up in one save"]
    D --> E["Setup status: Invited or Active"]
    E --> F["Administrator opens invitation or uses set password"]
    F --> G["Chooses own password, lands on own dashboard"]
    G --> H["Add user: pick one of 8 ready-made roles"]
    D --> I["Super Admin: add a module or extra currencies"]
    I --> G
    G --> J["Support: View as user, with password and reason"]
    J --> K["End session, back to Super Admin, logged"]
    P["Partner creates a client company within its price list"] -.-> B
    class P planned
    classDef planned stroke-dasharray: 5 5
```

How each TO-BE step stands today:

| TO-BE step | State | Evidence |
|---|---|---|
| Plan on the create form | In production | Built 2026-11-12 (CR-4); used in the 2026-12-10 dry run |
| Plan ticks exactly its modules | In production | Built v1.18.44; dry run: 10 of 10 modules, database checked |
| Country fills currency | In production | Dry run: Ghana filled GHS |
| Company, administrator and plan in one transaction | In production | Built (CR-4, SAAS-07); a refusal rolls the company back |
| New company gets its accounting set-up | In production | Fixed v1.18.36 after a CRITICAL defect found 2026-12-03 |
| Setup status and "Resend invitation" | In production | Built 2026-11-13 (CR-7); "Active" seen 2026-11-14 |
| First sign-in with forced own password | In production | Measured 2026-11-14 and 2026-12-10 |
| 8 ready-made roles | In production | Hotfixes v1.11.1 and v1.11.2; 8 offered 2026-12-10 |
| Extra currencies per company | In production | Built (CR-6); 3 currencies in one save, 2026-12-10 |
| View as user, end, return | In production | Built (SAAS-15); measured 2026-12-10 |
| Activity log of every step | In production | Company changes, users, modules, and support sign-in start and end, on the company's Activity log. Since v1.22.0 those rows read "Support sign-in started / ended", and any change made meanwhile names the DEKA support person. The 2026-12-10 note that they were missing was wrong: they were there under the raw event name |
| Invitation e-mail arrives within a minute | Not verified | The dry run set passwords; the e-mail check is still open |
| Partners / resellers create companies | Planned | CR-8, after the demo (owner decision) |
| Language and timezone from country | Not built, on purpose | No column for them yet; nothing reads them |
| Per-company editable copy of each role | Not built, on purpose | Shared templates chosen; per-company copy only if a client asks |

## 4. Numbers: before and after

| Measure | AS-IS (baseline 2026-11-12) | Run 2026-11-14 (v1.10.0) | Dry run 2026-12-10 (v1.20.1) |
|---|---|---|---|
| Screens to a commercially complete company | 2 trips: company form, then billing | Plan field built; blocked, no plans existed yet | 1 form |
| Fields to fill on the form | 3 required of 22, 8 sections open | 5 to fill | 5 filled |
| Manual actions to create the company | Not measurable (two trips) | About 13 actions | Not counted |
| Time to create the company | Not measurable | Saved in 9.7 s | Fill 8.4 s + save 13.0 s = 21.4 s |
| Plan chosen on the same form | No | Built | Yes; 10 of 10 modules ticked |
| Administrator created automatically | E-mail only, no name, no status | Yes, setup status "Active" | Yes, listed under Administrator |
| Administrator first sign-in | Not measured | 13.5 s incl. forced password change | 13.1 s to "Choose your own password" |
| Roles a new administrator can give | 1 | 8 (after the hotfixes) | 8; colleague added in 14.6 s; seats 2 of 10 |
| Currencies a company can use | 1 | Base plus an extra list | GHS + USD + ZAR in one save |
| Support access | Not in the baseline walk-through | Password + reason, banner, audited | Start 16 s, end 13 s; logged |
| "New company" to the administrator's first screen | Not measurable | Not measured end to end | About 35 s of system time (21.4 s + 13.1 s), plus typing |

Notes on reading the table:

- Times are system time from a stopwatch on production, one run each. They are
  not averages.
- The save took 13.0 s in the dry run against 9.7 s on 2026-11-14. That save
  now also starts the plan, grants its modules and sets up accounting. It is
  one run each, so no trend is claimed.
- "Support access: not in the baseline walk-through" means it was not part of
  the 2026-11-12 count. The code existed from 2026-11-10 (SAAS-15).

## 5. Dependencies

| The step | Needs |
|---|---|
| Plan on the form | At least one active plan (four created in production 2026-12-03) and a Commercial account; a Test account hides the plan |
| Modules from the plan | The plan's modules installed; dependent modules come with them |
| Currency from country | The country's currency active in the currency list |
| Administrator sign-in | Either the invitation e-mail arriving, or staff setting a password and handing it over |
| Ready-made roles | The administrator's business role holding every template permission (fixed by v1.11.1 and v1.11.2) |
| Extra module, e.g. Logistics | After the grant, the administrator still presses "Enable Logistics" in its settings before its menus appear (open finding) |
| Seats | A free seat under the plan's limit; pending invitations count |
| View as user | The Super Admin's own password and a reason; the target is an active member of that company |

## 6. What is still open

1. **Invitation e-mail check.** Confirm arrival within one minute in a public
   mailbox and a company mailbox. Not yet done.
2. **Partners / resellers (CR-8).** Planned after the demo.
3. **Small screen fixes from the dry run.** "Add user" starts on Standard
   Employee, so the role is easy to leave unchanged; a granted module needs a
   second "Enable" step; the billing panel offers "Switch to commercial" to a
   company that already is. Recorded, open, not demo blockers.
4. **Billing lifecycle in a browser.** Covered by automated tests; not run in
   production on purpose, because posted invoices and payments cannot be
   deleted.
