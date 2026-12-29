# Water factory, gate flow: implementation plan

Status: **shipped** GF-1 to GF-13 (v1.25.4 to v1.25.15, 2026-12-21 to 2026-12-22); left: the Blue Springs setup with the owner (§11a). *Was:* planned (written 2026-12-21, not started). Owner: Mathias.

Source: the factory's own workflow, written down by the owner in
[01-water-factory-workflow.md](01-water-factory-workflow.md) ("this is the
workflow for blue spring. We need to build or adjust what we have to fit the
workflow. Build what we do not have, and make sure we can make inputs in web
or on mobile."). That document is the requirement; this plan says how DEKA
meets it. Where the two differ, the workflow document wins, except where a
protected decision in `AGENTS.md` says otherwise, and then this plan says so.

Builds on plan 11 ([../completed/water-factory-plan.md](../completed/water-factory-plan.md),
WF-1..WF-12, merged 2026-12-16). Nothing built there is removed: plan 11's
flow becomes the "standard" set-up, this plan adds the "gate" set-up, and a
company switches on the parts it uses.

## 1. Goal

Blue Water (the Blue Springs Water test company today; TRACE365 recommended
them after the investor demo) runs its factory in DEKA the way the factory
actually works:

1. The office hands out film rolls and outer bags each shift and takes the
   unused bags back. Every bag is accounted for: **issued = finished +
   waste + returned**, and a difference is shown, never hidden.
2. The operator records what each bagger finished, and the spoiled bags.
3. Drivers buy at the gate. The loader records what actually went on the
   vehicle, with or without an invoice. A load without an invoice stays on a
   "waiting for invoice" list until the office attaches one, and stock goes
   out once.
4. When the office is away, security takes the money on a phone and hands it
   over later; the office checks it.
5. At the end of the day the floor is counted, and one closing report shows
   bags, finished water, loads, money and every difference.
6. Every step can be entered on the web **and** on the phone.

The same factory also delivers with its own trucks (owner, 2026-12-21), so
plan 11's loading, trips and driver close-out stay on for them.

## 2. Decisions

Answered by the owner on 2026-12-21:

| # | Question | Decision |
|---|---|---|
| D-GF-1 | Who issues materials and takes payments? | Not a fixed "cashier". **Duties are permissions**: any staff role (admin assistant, office staff, cashier) can be given "issue and receive materials" next to "record invoices and payments". One person often does both. |
| D-GF-2 | Baggers | Baggers are **people the admin adds and removes** in the factory's own list. They do not need a DEKA login; the operator records for them. |
| D-GF-3 | Set-up | Built so a company can be set up **the Blue Water way or the plan 11 standard way**, part by part. |
| D-GF-4 | Quality hold | Stays available as an option (per product). Blue Water's flow has none, so it is off for them. Other suggestions may be added, but the factory's own flow comes first. |
| D-GF-5 | Own trucks too? | **Both gate and own trucks** for Blue Water. |
| D-GF-6 | Bagger pay | **Some per bag, some fixed**: a setting per bagger. |
| D-GF-7 | Security money | **Security records it on a phone**, with an account that can do only that. The office checks it at handover. |
| D-GF-8 | Shifts | **Two or more shifts a day.** Each shift has its own material issue, bagger register and bag return. The day closes once. |
| D-GF-9 | Film | **Whole rolls issued; stock and cost stay in kg** from each roll's weight (plan 11 D-WF-9). Partial rolls later. |
| D-GF-10 | Buyers | **Mostly regulars, some walk-ins.** Regulars are customers with their own price. Walk-ins go on the company's walk-in customer (the one direct sales already use; GF-1 reuses it rather than adding a "Gate cash sale" contact), with the driver's name and vehicle on the load. |
| D-GF-11 | Credit | **Chosen customers may load before paying.** Everyone else pays first. |
| D-GF-12 | Shortages | **Flagged; a manager decides**: write it off with a reason, or charge it to a person. It stays open until decided. |
| D-GF-13 | Batch on a load | (Owner, 2026-12-21.) A load whose stock is not yet recorded takes the **newest batch** of the product and may take it below zero, with the usual warning (A-GF-2). |
| D-GF-14 | Vehicles at the gate | (Owner, 2026-12-21.) **Any vehicle**, the company's or not: every driver drives in and loads, with or without invoice. A gate load records the registration as typed; it never needs a Fleet vehicle. |
| D-GF-15 | Drivers at the gate | (Owner, 2026-12-21: "the driver concept should be back in the plan".) A gate driver is a **known person**, not only a typed name: `water_factory_gate_drivers` (name, phone, usual customer, last vehicle), picked or created while typing, per company. A driver who is also a company Fleet driver is linked to that record, so plan 11's trips, cash handover and shortages keep working for them. Every gate sale and load names the driver. *Amended the same day (owner):* a gate driver is the customer's messenger, so a load without an invoice or a shortage is owed by **the customer** he loaded for, never by the driver; the driver is only recorded. (Plan 11's own truck drivers keep WF-8.) The loader or the cashier may add a new driver, offline too; the phone is optional; picking a driver fills in his usual customer, which can be changed. The vehicle stays typed text (D-GF-14). |
| D-GF-16 | Security without a smartphone | (Owner, 2026-12-21.) A security man may have no smartphone. He phones an operator or supervisor, who records the collection **for him** on their own screen or phone: `collected_by` is the security man (chosen from the company's gate security people, or typed if he has no account), `recorded_by` is the person who entered it, and the source is "reported by phone". The money stays his, held until the office counts it at handover, exactly as if he had entered it himself. Recording for someone needs `record_for_others_water_factory_gate::collection` (Cashier, Factory manager, a supervisor role); security's own phone records only for himself. The handover list marks these rows so the office confirms the amount with him in person. |
| D-GF-17 | Water factory stays its own module | (Owner, 2026-12-21.) Not merged into Manufacturing: it reaches Sales, Accounts, Logistics and Fleet, and per-company grants and plans need it separate. Instead a **business type** is chosen at Manufacturing/company setup ("What does your company make?"); sachet water switches Water factory on, applies its flow parts through `FlowSetup` and the factory role templates, and may show its screens under Manufacturing. Code stays two plugins. Package GF-13. |

Calls made while writing the plan (the owner may change any):

| # | Call | Why |
|---|---|---|
| A-GF-1 | A gate load is a **sales order**: the load is its delivery, the invoice is made from the order. | DEKA's normal order, deliver, invoice path already counts stock once, reports sales once (`DirectInvoices` leaves order invoices out) and handles a load smaller than what was paid (the rest stays "to deliver"). No new stock or revenue rule. |
| A-GF-2 | A load may go out before the shift's production is recorded; stock may then go below zero with the usual warning. | Negative stock is a warning, not a refusal (protected decision, UF-044i). Loading during the day is the factory's rule (§2 of the workflow). The floor count shows the truth. |
| A-GF-3 | Production goes into stock when the operator submits the shift's bagger register. | One posting per shift, through plan 11's `ShiftService`. The day's closing only checks and never books production again. |
| A-GF-4 | Security's money is a **gate collection** record, not yet a payment. It becomes a payment when the office counts and accepts it. | Security is not an accounting holder; money nobody has counted must not reach the books. Same idea as the driver handover (WF-8). |
| A-GF-5 | Bag shortages and finished-water shortages share one **differences list** and one decision step. | One rule for "manager decides" (D-GF-12). |
| A-GF-6 | Every phone step goes through the same service as the web, with `Idempotency-Key` through `IdempotentWrites`. | Protected decision (mobile API). A double tap must not issue bags or load twice. |

## 3. What exists and what changes

| Workflow need | Today (plan 11) | This plan |
|---|---|---|
| Material issue and return | Shift records materials **used** only | New: issue and return records per shift, with a bag check |
| Bagger output | One total per shift (`good_bags`) | New: bagger register lines; the shift total is their sum |
| Spoiled bags | `rejected_sachets` (sachets, not bags) | New: packaging waste count per shift, optional exchange entries |
| Production posting | `ShiftService::submit()` makes the order and lot | Kept. Gate mode feeds it from the register (finished bags; bags used = finished + waste) |
| Quality hold | Every lot held until released (`requires_release`) | Kept as an option per product; off for Blue Water |
| Loading | Trip-based (`Loading` page, `StopLoading`) | Kept for trucks. New: gate loading |
| Invoices and payments | Standard invoices, `DriverCollections`, MoMo verify | Reused. Gate invoice made from the gate order |
| Waiting for invoice | — | New list and reminder |
| Security money | — | New: gate collections and handover |
| Day closing | Per trip (`CloseoutService`) | Kept for trucks. New: factory day close with floor count |
| Reports | `FactoryReports` | Extended: daily closing report, bagger output and pay, differences |
| Phone | Shifts and batches API | New endpoints for every new step |

## 4. Settings (per company)

`water_factory_company_settings` gets switches, each read only through
`CompanySetting::forCompany()`. **Never** the default-company fallback store.

| Setting | Standard (plan 11) | Blue Water |
|---|---|---|
| `gate_sales` | off | on |
| `truck_deliveries` | on | on |
| `bagger_register` | off (one total per shift) | on |
| `material_check` (issue, return, bag check) | off | on |
| `security_collections` | off | on |
| `day_close` (floor count and closing report) | off | on |
| Quality hold | per product (`requires_release`) | off on their products |
| Walk-in customer | — | the company's existing walk-in customer (`WalkInCustomer`, the direct sale's own), prepared when gate sales go on |

Water factory › Configuration › **Settings** offers two **presets**, "Standard: deliveries with quality
check" and "Gate sales (Blue Water)", that fill these switches; each switch
can still be changed afterwards. A preset never removes data; switching a
part off hides its screens and API answers 403 with the module's message.

## 5. Records (new tables, all `company_id`, `BelongsToCompany`)

Child rows take their parent's company (`InheritsParentCompany`). Numbers
are quantities of whole bags unless noted; validation refuses negatives and
fractions of a bag.

| Table | Holds |
|---|---|
| `water_factory_baggers` | name, phone (optional), `employee_id` (optional), `pay_basis` (per_bag / fixed), `rate_per_bag` (money, per_bag only), `is_active`, timestamps. Removing a bagger archives them; their past lines stay. |
| `water_factory_days` | one row per company and business date: state (open / closed), opening finished stock, floor count, expected closing, variance, closed by and when. Unique `(company_id, business_date)`. |
| `water_factory_material_issues` | shift id, material product, quantity (rolls or bags), kg for film (from the roll lots), issued by, received by (operator), the inventory transfer id, `submission_key`. |
| `water_factory_material_returns` | shift id, product, quantity counted by the office, counted by, transfer id, `submission_key`. |
| `water_factory_bagger_lines` | shift id, bagger id, bags assigned, unused bags returned, finished (computed, stored), optional exchange count. Unique `(shift_id, bagger_id)`. |
| `water_factory_bag_checks` | shift id: issued, finished, waste, expected return, actual return, variance. Written once when the return is confirmed; never edited, a correction is a new row that points to the one it replaces. |
| `water_factory_gate_loads` | day id, customer, driver name, vehicle registration, product, quantity loaded, loader, loaded at, sales order id, delivery id, invoice id (nullable), invoice state (waiting / linked), payment state (unpaid / paid / on credit / with security), notes, `submission_key`. |
| `water_factory_gate_collections` | load id (nullable), amount, currency, method (cash / Mobile Money with reference), collected by (security user, or typed name when he has no account), recorded by, source (own phone / reported by phone, D-GF-16), collected at, state (held / handed over / short), handover id, `submission_key`. |
| `water_factory_handovers` | who handed over, office person who counted, expected, counted, difference, at. |
| `water_factory_differences` | kind (bags short or over, finished water short or over, money short), source row, quantity or amount, state (open / written off / charged), decided by, decision reason, person charged, accounting entry id. |
| `water_factory_credit_customers` | customer id, allowed by, at. A customer listed here may load before paying (D-GF-11). |

Shift (`water_factory_shifts`) keeps its meaning. In gate mode `good_bags` is
the sum of the bagger lines and `packing_used` is finished plus waste; a new
`packaging_waste` column holds the operator's count.

## 6. How each step works

### 6.1 Shift start: material issue (office to operator)

- Screen: Water factory › Today › Shift › **Issue materials** (web), and the
  phone's "Issue materials".
- The office picks the operator, film rolls (by lot, so kg is known) and
  the number of outer bags. Save makes **one internal transfer** from the
  store to a **Production floor** location (Setup creates it under the
  company's warehouse) and validates it. Stock of film and bags moves; nothing
  is consumed yet.
- Who: permission `issue_materials_water_factory_shift`. The Cashier and an
  "Office staff" template get it; any role can be given it (D-GF-1).
- Several issues per shift are allowed (more rolls in the afternoon); the bag
  check adds them up.

### 6.2 Bagger register and waste (operator)

- Screen: Shift › **Bagger register**: one row per active bagger the operator
  adds to the shift: assigned, unused returned, finished (computed:
  assigned − unused), optional spoiled exchanges. Below it, the shift's
  **packaging waste** count.
- Exchanges are information only. The waste count is the one that is used,
  so a waste is never counted twice (workflow §4 and §10). If the exchanges
  add up to more than the waste count, the screen warns.
- **Submit shift** calls `ShiftService::submit()` with finished = sum of
  lines, film used in kg (rolls issued minus rolls returned, by roll weight;
  partial rolls later, D-GF-9), bags used = finished + waste. That makes the
  manufacturing order, the lot and the stock, exactly as plan 11 does,
  consuming from the Production floor location. Quality hold follows the
  product's own switch.
- Reversing a shift stays plan 11's rule (refused once any of the lot left).

### 6.3 Shift end: bag return and bag check (operator to office)

- The system shows the **expected return**: bags issued − finished − waste.
- The office counts what comes back and enters it. Save moves the counted
  bags from the Production floor back to the store and writes the bag check.
- A difference (short or over) creates a row on the **differences list**
  (§6.7). Nothing is forced to balance.

### 6.4 Gate sale and loading

Route A, office present:

1. The office opens **Gate sale**: customer (regular or the walk-in customer
   with the driver's name and vehicle), product, quantity, price from
   `PriceResolver`. Save makes a confirmed sales order, the invoice from it
   (`Invoicer::createInvoice()`), confirms the invoice and records the
   payment (`QuickPayment` rules), unless the customer is on the credit
   list and the office chooses "on credit".
2. The loader sees the order on **Loading at the gate**, enters the quantity
   actually loaded, and saves. That validates the order's delivery for that
   quantity: stock goes out once. Less than paid: the rest stays "to deliver"
   on the order (the driver can collect it later). More than paid: refused;
   the office must add to the sale first.

Route B, office away:

1. The loader chooses **Load without invoice**: customer or walk-in
   driver and vehicle, product, quantity loaded. Save makes a confirmed
   sales order for exactly that quantity and validates its delivery. Stock
   goes out once. The load shows **Waiting for invoice**.
2. If security took money, the load points to that gate collection.
3. The office gets a reminder (database notification and the Overview's
   "Needs attention") for every load waiting for an invoice.
4. The office opens the load and presses **Make invoice**: the invoice is
   made from the load's order, so no second delivery and no second stock
   movement. If a gate collection is attached and already accepted at
   handover, it pays the invoice.

The gate product's invoicing policy is "ordered quantity", set by Setup, so
both routes invoice what the order says. Invoice state and payment state are
separate fields on the load, as the workflow asks (§5).

Credit: a load for a customer on the credit list may be invoiced and left
unpaid. For anyone else an unpaid load stays on the waiting list and on the
closing report.

### 6.5 Security collections and handover

- Security has the **Gate security** role template: it can record a
  collection (amount, cash or Mobile Money with reference, which driver or
  load) and see its own collections of today. Nothing else.
- The office's **Handover** screen lists security's held collections,
  takes the counted total, and accepts them. Accepting turns each collection
  into a received payment in the office's cash journal (Mobile Money: a
  pending payment the office verifies, plan 11's `verifyMomo()` rule) and
  pays the load's invoice if it has one; otherwise the money waits as the
  customer's unused credit and pays the invoice when it is made.
- Counted less than recorded: a money difference on the differences list,
  never a change to the customer's invoice.

### 6.6 Factory day close

- **Day** page: opening finished stock (yesterday's counted closing),
  production of every submitted shift, loads with and without invoice, truck
  loads (plan 11 trips) if trucks are on, expected closing, and the
  **floor count** entered by the operator or manager.
- Closing is refused while a shift of the day is still open. Loads waiting
  for an invoice do not block closing; they carry over and stay listed
  (workflow §10: unresolved items stay visible across days).
- A floor difference goes to the differences list. The counted figure is
  the next day's opening.
- Closing writes nothing to stock except, if the manager decides it, the
  stock count adjustment for the difference (through `ProductQuantity`
  counts, as stock counts work today).

### 6.7 Differences and decisions (manager)

- One list: bags short or over, finished water short or over, money short.
- A manager writes one off with a reason (expense or stock adjustment) or
  charges it to a person (employee receivable, the same account plan 11 uses
  for driver shortages). Each decision is final and recorded with who and
  when; a reversal is a new decision row.
- Permission `decide_differences_water_factory_day`. Open differences show
  on the Overview's Needs attention for managers.

### 6.8 Baggers and their pay

- Configuration › **Baggers**: add, edit, archive. Fields as in §5.
  Permission `manage_baggers_water_factory_shift` (Factory manager and
  Company Admin by default).
- Report **Bagger output**: per bagger and period: bags finished, and for
  per-bag baggers the amount (bags × rate), printable as a list to pay from.
  Fixed-pay baggers show output only. No payroll link (payroll is plan 08).

## 7. Roles

Plan 11's templates stay. Changes, all through
`RoleTemplateProvisioner`, adding only:

| Template | Adds |
|---|---|
| Cashier | issue and receive materials, gate sale, make invoice for a load, handover |
| Office staff (new) | the same as Cashier; for companies where an admin assistant does the job (D-GF-1) |
| Production operator | bagger register, waste count, submit shift, floor count |
| Loader (new) | gate loading only (with and without invoice) |
| Gate security (new) | record a gate collection only |
| Factory manager | everything above, close the day, decide differences, manage baggers |

The first install tops existing templates up the way plan 11 does
(`afterPermissions()`, not `endWith`). Business Administrator gets all of
it (protected decision "Business role covers the role templates").

## 8. Phone (API)

Under `admin/api/v1/water-factory/`, each behind its own permission and the
company's switch, each write with `Idempotency-Key` through
`IdempotentWrites`, each answer with the record as stored:

| Endpoint | For |
|---|---|
| `GET days/today`, `GET days/{date}` | the day with its shifts, loads, collections and differences |
| `POST shifts/{id}/issues`, `POST shifts/{id}/returns` | material issue and return |
| `GET baggers`, `PUT shifts/{id}/bagger-lines`, `POST shifts/{id}/submit` | register and submit |
| `POST gate/sales`, `POST gate/loads`, `POST gate/loads/{id}/invoice` | Route A, Route B, invoice later |
| `GET gate/loads?filter[invoice]=waiting` | waiting for invoice |
| `POST gate/collections`, `GET gate/collections?mine=1` | security |
| `POST handovers` | office accepts security's money |
| `POST days/{date}/close` | floor count and close |
| `GET differences`, `POST differences/{id}/decide` | manager |

`GET /me` gets **one capability flag per duty**, registered by water-factory
in `AppCapabilities`, so a loader-only or security-only phone opens straight
on its duty: `materials`, `bagger_register`, `gate_sale`, `gate_loading`,
`invoice_waiting`, `gate_collections`, `handover`, `day_close`,
`differences`. The API reference (Scribe) documents every endpoint.

### 8a. Agreed with the app agent (2026-12-21, chat 04:20 and 04:35)

Added to the table above, decided by the Lead while the owner was away
unless marked:

- **Loading a paid sale:** `GET gate/sales?filter[to_load]=1` (customer,
  invoice, bags paid, bags loaded so far, paid or on credit) and
  `POST gate/sales/{id}/loads` (bags, vehicle). `POST gate/loads` stays Route B.
- **One bagger at a time:** `PUT shifts/{id}/bagger-lines/{bagger_id}`
  answers the stored line with `finished` worked out by the server. No
  whole-list replace (an older copy on a phone would wipe other lines).
- **Waste and figures:** `PUT shifts/{id}/waste`; `GET shifts/{id}` gives
  every figure the screens show (finished, bags used, film kg, expected
  return). The phone computes nothing.
- **Opening a shift:** `POST shifts` (shift name), explicit. A shift belongs
  to the business day it was opened in, also past midnight. `days/today`
  answers the newest **open** day, not the calendar day.
- **Old "Record production":** `POST water-factory/shifts` answers 403 with
  a message where the bagger register is on, and the old flag stays false
  there, so the app hides it.
- **Price before saving:** `GET gate/quote?customer_id&product_id&quantity`
  (price from `PriceResolver`, total, and whether "on credit" may be offered).
- **Offline (owner, 2026-12-21: "yes allow loads and security money
  offline"):** only `POST gate/loads`, `POST gate/sales/{id}/loads` and
  `POST gate/collections` may wait on the phone. Each takes `loaded_at` /
  `collected_at` from the phone (not in the future, at most 72 hours old)
  and the business day from that time; a replayed `Idempotency-Key`
  returns the stored record; a refusal is a 422 in words the loader can act
  on. Security's record stays a record, not a payment, until the office
  accepts it online at handover. Gate sale, make invoice, handover, day
  close and differences stay online only.
- **Late records:** a load or collection that arrives for a day already
  closed is **accepted** and put on the differences list as "recorded after
  closing" for the manager (Lead's call: the water left the gate; refusing
  would lose the record, not undo the load).
- **Lists:** waiting loads and security's collections are paged and sorted
  with `id` last; security sees its held money from earlier days too.
- **Home:** `attention` gets ids for loads waiting for an invoice, money
  held by security, open differences and a bag return due.

## 9. Work packages

Each package ships with its tests, change-log entry, CHANGELOG line, and
the four-place record for every new rule. Estimates are working days.

| # | Package | Depends on | Done when | Days |
|---|---|---|---|---|
| GF-1 | Part switches, the two presets on Settings, Production floor location, walk-in customer, gate product invoicing and quality hold. Each later package adds the permissions and role templates of its own screens (§7), so no permission exists without a screen | — | A company set to each preset reads exactly those parts; other companies unchanged | 2-3 |
| GF-2 | Baggers list and Configuration screen | GF-1 | Add, edit, archive; another company's bagger refused | 1-2 |
| GF-3 | Material issue and return (transfers), bag check, differences rows for bags | GF-1 | Scenario 3 and 4 (§11) | 3-4 |
| GF-4 | Bagger register, waste count, shift submit through `ShiftService` | GF-2, GF-3 | Scenarios 1 and 2; stock and cost as plan 11 | 3-4 |
| GF-5 | Gate sale (Route A) and gate loading | GF-1 | Scenario 5; less loaded than paid leaves "to deliver" | 3-5 |
| GF-6 | Load without invoice (Route B), waiting list, reminder, make invoice later | GF-5 | Scenarios 6 and 7 | 3-4 |
| GF-7 | Gate collections, Gate security role, handover, money differences | GF-6 | Collection becomes one payment; short count is a difference, never an invoice change | 3-4 |
| GF-8 | Factory day, floor count, close, carry-over | GF-4, GF-6 | Scenario 8; closing never books production twice | 2-3 |
| GF-9 | Differences decisions (write off, charge person) | GF-3, GF-7, GF-8 | Each decision posts once; reversal is a new row | 2-3 |
| GF-10 | Daily closing report (screen and PDF), bagger output and pay report | GF-8 | Figures equal the records; per-bag pay = bags × rate | 2-3 |
| GF-11 | Phone API for every step, capability flags, Scribe docs; note to the app agent | GF-3..GF-9 | Each endpoint's test, including a replayed `Idempotency-Key` and another company's id | 4-6 |
| GF-12 | Guide pages, Blue Springs Water set-up with the owner, pilot checklist (§11a) | all | A full day run on the test company, web and phone | 2-3 |
| GF-13 | Business type at setup (D-GF-17): one question, a list of types, sachet water switches Water factory on with its flow parts and roles; menu placement under Manufacturing | GF-1 | Choosing sachet water grants and sets up the module once; other types change nothing | 1-2 |

Total about 30 to 45 working days. GF-1 to GF-4 give the factory floor its
records first; GF-5 to GF-7 the gate; GF-8 to GF-10 the closing.

## 10. Rules to record (four places each)

Each gets a why-comment, a pinned test, a change-log entry and a line in
`AGENTS.md` protected decisions when built:

- Every bag issued is finished, waste or returned; a difference is a
  differences row, never a forced balance.
- The waste count is the one used; exchange entries never add to it.
- Production goes into stock once per shift, through `ShiftService`.
  Closing a day never posts production.
- A gate load is a sales order; its delivery is the only stock movement; an
  invoice made later comes from that order and moves no stock.
- Invoice state and payment state of a load are separate.
- Security's money is not a payment until the office accepts it at handover.
- Differences are decided by a manager, once, with a reason; a shortage is
  never charged to a customer.
- Every switch is read through `CompanySetting::forCompany()`.

## 11. Acceptance scenarios (each a Pest test)

From the workflow's §11, plus the gate and shift rules:

| # | Scenario | Expected |
|---|---|---|
| 1 | Bagger assigned 500, returns 50 unused | Finished 450 |
| 2 | Same bagger exchanges 5 spoiled bags | Finished stays 450; bags used 455 |
| 3 | Office issues 5,000; finished 4,500; waste 80 | Expected return 420 |
| 4 | Office counts 410 returned | Bag shortage 10 on the differences list |
| 5 | Driver pays, loads 100 with invoice | Stock −100 once, load linked to the invoice |
| 6 | Driver loads 100 without invoice | Stock −100 once; load waiting for invoice; office reminded |
| 7 | Office later makes the invoice for that load | Invoice linked; stock not moved again |
| 8 | Opening 500, production 4,500, loads 4,000 | Expected floor 1,000 |
| 9 | Two shifts in one day, each with its own issue and return | Two bag checks; one day close sums both |
| 10 | Security records GHS 300; office counts 280 | Payment 280; money difference 20; invoice unchanged |
| 11 | Customer on the credit list loads | Invoice made, unpaid, not a problem; another customer unpaid is listed |
| 12 | Phone submits the same issue twice with one key | One transfer |
| 13 | A user of another company sends a shift, load or bagger id | Refused as not found |
| 14 | Company on the standard preset | No gate screens; plan 11 behaviour unchanged (its tests stay green) |

## 11a. Blue Springs Water pilot checklist (GF-12)

Done with the owner on the test company first, then on Blue Springs
Water. Each line is ticked by a person, not by a test.

1. **Module and parts.** Water factory granted and switched on; Setup:
   gate sales on, truck deliveries as Blue Water uses them, bagger
   register on, material check on (production floor location set),
   security collections on, day close on.
2. **Accounting.** Accounting set up; a cash journal for the gate and the
   office; the company's write-off account set on the company page (GF-9
   refuses without it).
3. **Products and price.** Sachet bag price; bag and film products with
   cost; film rolls as lots with their weight.
4. **People and roles.** One user each: Production operator, QC approver,
   Cashier (or Office staff), Loader, Gate security, Factory manager. Add
   the GF-7/GF-10 rights to any role made before v1.25.7.
5. **Baggers.** Each bagger added, per-bag with a rate or fixed.
6. **Credit list and drivers.** Credit customers listed; regular drivers
   added with their usual customer.
7. **Phone.** Each person signs in on the app; `/me` shows the right flags.
8. **One full day.** Issue materials, shifts with baggers, bag check, QC
   release, gate sale paid and on credit, a load without invoice made
   into an invoice, security money recorded (once for a guard by phone),
   handover with one short count, day closed with a floor count, every
   difference decided, closing report and bagger pay printed.
9. **Check.** Stock on hand, cash in the journal and the closing report
   agree with what was counted on paper that day.

## 12. Later (not in this plan)

From the workflow's §12, still to confirm with the factory:

- Partial film rolls and roll returns (film is issued and returned by whole
  roll until then).
- Extra bag allocations during a shift beyond spoiled-bag exchanges.
- Several operators handing over within one shift.
- Who may correct money records after the day is closed.

## 13. Handoff

- 2026-12-21: plan written. Owner answered D-GF-5..D-GF-12 in two rounds of
  questions; D-GF-1..D-GF-4 from the owner's message the same day. A-GF-1..6
  are the writer's calls. Not started.
- 2026-12-21: **GF-1 built** (see `docs/change-log.md`). Changes to this
  plan made while building, owner away ("make best decisions"):
  the presets live on Water factory › Configuration › Settings (that page
  already holds the company's factory settings and its permission; Setup
  stays the starter catalogue); the walk-in customer is reused instead of a
  new "Gate cash sale" contact (one rule, one place); permissions and role
  templates move to the package that builds each screen; two refusals were
  added: both sales paths off ("the factory needs a way to sell its
  water"), and security collections without gate sales.
- 2026-12-21: **GF-2 built**. Changes: a removed bagger is soft deleted
  (Remove / Restore) instead of an `is_active` flag, which gives the same
  "archive, keep past lines" result with Filament's own trashed filter;
  `employee_id` is left out until payroll (plan 08) needs it; the
  permissions are the resource's own (`<affix>_water_factory_bagger`)
  instead of one `manage_baggers_water_factory_shift`, so a role can be
  given "see baggers" without "remove baggers".
- 2026-12-21: **GF-3 built**. Issue and return go through
  `WaterFactory\Services\MaterialCheck`, one internal transfer per call
  (store to Production floor and back), permission
  `issue_materials_water_factory_shift` (Cashier and Factory manager
  templates). Calls made: film is issued and returned by whole roll (the
  lot's quantity where it lies); issue only while the shift is a draft,
  return only after submit (the bag check needs finished and waste); a
  count above what the floor holds is kept as counted but only what the
  floor holds moves, and the manager's decision adjusts the rest (GF-9);
  a recount is a new bag check naming the one it replaces and marks the
  old open difference "replaced"; a recount after a decision is refused.
  Until GF-4, "finished" is the shift's `good_bags` and "waste" its new
  `packaging_waste` column; GF-4 feeds both from the bagger register and
  moves the shift's consumption to the floor.
- 2026-12-21: **GF-4 built**. The register is `BaggerRegister` (one line
  per shift and bagger, saved again gives the same result) on the shift
  page; recording uses the shift's own `update` right (the operator records
  for the baggers), so no new permission. Submit recomputes the total from
  the lines inside its lock, so a typed or forged total is ignored. With the
  material check on, the manufacturing order takes **every** component from
  the Production floor, labels included: a company that uses labels must
  issue them too (call made; Blue Water's workflow lists only film and
  bags). Film used stays the operator's kg figure (D-GF-9, partial rolls
  later); the rolls not used go back with "Receive returned bags".
- 2026-12-21: **GF-5 built**. Sale through `GateSales` (order, invoice,
  payment through existing services; walk-in customer when none is chosen),
  loading through `GateLoading` (oldest batch first, newest batch below zero
  with a warning when short, D-GF-13; vehicle as text, D-GF-14). Credit list
  under Configuration › Credit customers (owner: screen in GF-5). New Loader
  role template (owner); Cashier sells, Loader and Factory manager load.
  Call made: a product with no sale price is refused, since a zero invoice
  cannot be paid. Existing roles need the new rights added by hand.
- 2026-12-21: **D-GF-15 added** (owner). New package **GF-5b, gate drivers**:
  table and model, pick-or-create on Sell and Load (suggest after 3
  letters), optional link to a Fleet driver of the same company, the
  driver's open loads (without invoice) on the driver page and in Needs
  attention. Gate sales and loads get `gate_driver_id` (the typed name
  stays for old rows). GF-11's vehicle suggestions return the driver too.
- 2026-12-21: **D-GF-16 added** (owner): security without a smartphone
  phones an operator or supervisor, who records the collection for him
  (`collected_by` him, `recorded_by` them, source "reported by phone").
  Built in the security collections package; the API `POST
  gate/collections` takes an optional `collected_by` only with the
  record-for-others right.
- 2026-12-21: **D-GF-15 amended** (owner answers): the customer owes, not
  the gate driver; loader and cashier may add drivers (offline too); phone
  optional; a driver fills in his usual customer. GF-11: driver search
  (`GET gate/drivers?filter[search]=`, 3+ characters) and a load or sale may
  carry `driver: {name, phone}` instead of `gate_driver_id`, so a queued
  offline load creates the driver once (the load's own key replays it).
- 2026-12-21: **GF-5b built and shipped** (v1.25.5). Driver search for
  the web Sell form uses the same `GateDrivers::search()` GF-11 will expose.
- 2026-12-21: **GF-6 built and shipped** (v1.25.6). Make invoice offers
  paid or on credit; a load paid through security's money is GF-7.
- 2026-12-21: **GF-7 built and shipped** (v1.25.7). Gate security template
  added; existing Cashier and Factory manager roles need the collection rights
  added on the Roles screen.
- 2026-12-21: **GF-8 built and shipped** (v1.25.7, with GF-7). Closing
  writes no stock; the count is the next day's opening.
- 2026-12-21: **GF-9 built and shipped** (v1.25.9). Permission is Shield's
  `decide_water_factory_difference` (not the plan's earlier name). Reversal
  of a decision is not built yet.
- 2026-12-21: **GF-10, GF-11, GF-12 built and shipped** (v1.25.9, with
  GF-9). GF-12's Blue Springs set-up with the owner (§11a) is still to do.
- 2026-12-22, GF-13 (v1.25.10): Manufacturing › Settings › Business type. Sachet water switches the factory on (standard flow, or the parts chosen earlier) only where the plan holds Water factory; never grants, never tops up role templates; another type switches nothing off. Menu placement under Manufacturing not done (the plan said "may"; it would move every factory user's menu). Test: `BusinessTypeTest` 6 passed.
