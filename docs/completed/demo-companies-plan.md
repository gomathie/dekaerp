# Demo companies: tech and retail shop, then a service or logistics firm

> **Moved to completed 2027-01-02.** VOLTA TECH HUB (#7) and MERU (#8) filled in production beside NORTHSTAR (#10).

Status: P1 and P2 built, P3 code done (2026-12-30, branch `feature/demo-profiles`,
unreleased). P3's production step (owner creates VOLTA TECH HUB LTD and runs
it) and P4/P5 (service profile) are open. Decisions taken (owner, 2026-12-29:
"plan a tech and retail shop demo, then a logistic or service company").

Built (2026-12-30): profile contract `App\Support\Demo\Profiles\DemoProfile`
(+ `AbstractDemoProfile`), `WaterProfile`, `TechProfile`; new generic sections
`pricelists`, `imports`, `retail`, `stock`, `messages`. Differences from the
plan: the promotion SMS stays a draft (sending would text invented numbers;
marking it sent would bypass `MessageSender`); `imports` waits until a Super
Admin switches the company to perpetual valuation. Each profile has its own
demo login (`demo.volta@<host>` for tech).

Production run for VOLTA (owner): create the company (commercial, GHS,
Ghana), upload the logo; `php artisan demo:populate --company=<id>
--profile=tech --grant-as=<Super Admin email>`; switch Inventory > Settings >
Stock valuation to perpetual; run `--only=imports` again; set the
`demo.volta@` login's password from Users and logins. Builds on `demo:populate` (company #10,
NORTHSTAR GROUP LTD, a water and distribution business).

P4/P5 worktree handoff: incomplete and unverified. The service profile is
registered, and contains projects, time entries, invoices, expense receipts,
retainers, letters and draft reminder follow-ups. Invoice lines identify their
source timesheet by number because the project module has no native billing
link or billed-status workflow. The focused isolation/idempotency test passed
before the latest changes; those changes need verification. Do not run this
as a finished demo or mark P4/P5 done.

Continuation: a snapshot passed 5 tests / 98 assertions, including the Hours
unit. Later receipt-cleanup and tax-conflict changes and the new water and
receipt regression tests remain unverified. The merge with the newer tech
profile also needs tests. The test database was dropped; before release,
recreate a local isolated test database and run the service, tech and water
demo test files by path. Owner production setup remains pending.

## Why separate companies, not NORTHSTAR branches

Only DEKA staff may switch companies (`CompanyContext::canSwitchCompanies()`,
protected decision of 2026-10-29). A visitor's demo login stays in one company,
so branches under NORTHSTAR would never be seen. One company per business type
also gives each prospect a focused demo and keeps each company's figures
believable (laptop sales do not distort a water business's overview).

## What each demo shows

| | NORTHSTAR (#10, live) | Tech and retail shop (D1) | Service firm or logistics firm (D2) |
| --- | --- | --- | --- |
| Sells | water, dispensers, office goods | laptops, phones, accessories, repairs | hours, contracts / transport |
| Shows off | water factory, gate sales, fleet, procedures | serial numbers, barcodes, retail vs wholesale price lists, landed costs on imports, stock counts, repairs | see D2 below |

### D1: tech and retail shop

**VOLTA TECH HUB LTD**, Accra,
GHS, one shop and one warehouse.

- **Products:** about 40 items in nested categories (Laptops, Phones,
  Accessories, Networking, Repairs), real-looking barcodes, phones and laptops
  tracked by **serial number**, accessories by quantity.
- **Purchases:** imports from two foreign suppliers in USD, with **landed
  costs** (duty and freight) spread over the received goods; local restocking
  in GHS.
- **Sales:** walk-in sales through direct sale (Paid now, cash and Mobile
  Money), a **retail and a wholesale price list** (resellers get the
  wholesale one), quotations for corporate buyers, a few credit notes and
  returns of faulty units.
- **Inventory:** reorder minimums with items under them (Replenishment shows
  them), one stock count with a difference, a transfer from the warehouse to
  the shop.
- **Repairs:** a "Repair (labour)" service plus parts used; a procedure "How to
  book a phone repair".
- **Customer messages:** one promotion SMS already sent.
- **People:** 8 employees, time off, attendance.
- Not shown: POS. A real POS is plan 07 and not built; direct sale stands in.

### D2: service firm (recommended) or logistics firm

Recommendation: **service firm first.** NORTHSTAR already shows fleet,
logistics shipments, trips and vehicle costs, so a logistics demo repeats much
of it, while a service firm shows modules no demo has yet.

Service firm **MERU ADVISORY LTD**, Nairobi, Kenya, KES:
projects with tasks and stages, timesheets billed to clients, recurring
monthly retainers, time off and attendance, letters (engagement letters on the
letterhead), procedures, expenses with receipts, aged receivables with
reminders.

Logistics firm, if chosen instead: shipments across many states, rate cards
and zones, route planning (Geoapify demo key or none), tracking links,
returns, trailers, papers expiring, driver phone use, vehicle costs and fleet
utilisation reports. GPS stays on the sample platform: never a real client's
GPS account.

## How it is built

1. **Profiles.** `demo:populate --company=<id> --profile=water|tech|service`
   (default `water`, so #10 is unchanged). Move NORTHSTAR's lists out of
   `DemoData` into `Demo\Profiles\WaterProfile`; each profile class supplies
   its customers, suppliers, products, employees, vehicles, the modules to
   grant and the sections to run. Shared sections (contacts, accounting,
   sales, purchases, people, letters, bank, time off) read the profile; new
   sections (serials, price lists, landed costs, projects and timesheets) are
   added once and used by any profile.
2. **Same guards as #10:** every record through the module's own services, one
   transaction per section, idempotent (a second run adds nothing), nothing
   written to any other company, a demo login that is Company Admin of that
   company only, no platform role.
3. **Account type:** commercial, like #10. A test company turns read-only when
   its test ends, which would freeze a public demo.
4. **Tests:** one test file per profile, run with `--only` sections so a run
   stays under an hour; each asserts the counts, another company untouched,
   and a second run adding nothing.
5. **Production:** a Super Admin creates the company, uploads its logo, grants
   the modules; then `php artisan demo:populate --company=<id> --profile=tech`
   and sets the demo login's password. Nothing runs automatically.

## Steps

| Step | What | Depends on |
| --- | --- | --- |
| P1 | Profiles: move NORTHSTAR data to `WaterProfile`, add `--profile`; #10 output unchanged (its test still green) | five-sections work merged |
| P2 | Tech profile data and new sections: serial numbers, price lists, landed costs, stock count, transfer, repairs | P1 |
| P3 | D1 tests, docs, release; owner creates the company and runs it | P2 |
| P4 | Service profile: projects, tasks, timesheets billed, retainers | P1 |
| P5 | D2 tests, docs, release; owner creates the company and runs it | P4 |

## Decisions (owner, 2026-12-29)

1. D1 is **VOLTA TECH HUB LTD**; D2 is a **service firm, MERU ADVISORY
   LTD** (Nairobi, Kenya, KES; renamed from KORLE CONSULTING LTD, owner 2026-12-30). Logos are made the same way as NORTHSTAR's.
2. The logistics-firm option is not built.
3. Demo logins are handed out by DEKA staff only, never listed on the landing
   page.
