# Water Factory: benchmark, audit and implementation plan

Status: **built, reviewed and merged into develop 2026-12-16** (5e9d40b74, 552053728), unreleased: it ships with v1.24.0, held until the investor demo is over. *Superseded:* "code built 2026-12-14, uncommitted on `feature/water-factory`".
Decisions D-WF-1..9 answered by the user on 2026-12-14 (§14): delivery-only,
materials-only cost, perpetual pilot, Mobile Money verified by a cashier by
hand, the maker may release, shortages owed by the driver, standard QC list,
no offline, film in kg. WF-0 production proof and the Blue Springs Water
shop-floor pilot stay with the owner. See §15.

Evidence labels used throughout:

- **documented**: a vendor or framework page says so (link and access date given)
- **code-confirmed**: read in this repository (path and symbol given)
- **runtime-verified**: observed running (only the production checks in §9)
- **unverified**: not checked; stated as an assumption

## 1. Executive recommendation

Build an **optional Water Factory workspace** (new plugin `water-factory`,
switched on per company like Fleet) on top of Manufacturing, Inventory,
Logistics, Sales and Accounts. The workspace owns only three screens and the
records that are specific to a water factory (a shift report, a QC checklist,
a truck closeout). Every rule that another manufacturer would also need goes
into the module that owns it:

| Generic rule | Belongs in |
| --- | --- |
| A lot can be on hold, released or rejected, and a held lot never leaves stock | Inventory |
| A manufactured product's cost comes from the components it consumed | Inventory valuation (+ Manufacturing) |
| Backward and forward lot trace report | Inventory |
| Shipment stops carry delivered, short, damaged and returned quantities, linked to stock moves | Logistics (its WP-17 and WP-24) |
| A vehicle can hold stock (van stock location) | Inventory + Fleet |
| Driver cash handover with shortage, pending vs verified Mobile Money | Accounts |
| Wholesale and volume prices | Products price lists (plan 09, PL-5/PL-6) |

**Main gaps** (all code-confirmed, §4):

1. Lots have no quality state, and nothing on any outbound path can block a
   lot except expiry.
2. A manufactured bag is valued at the bag's own average/product cost, not at
   the film and packaging it consumed, so "cost per bag" does not exist in the
   ledger today.
3. Logistics does not move stock and its proof of delivery records no
   quantities, so partial delivery, returns and damage cannot be tied to
   shipments.
4. Nothing exists for driver cash, a van stock location, or a pending Mobile
   Money state; customer payments have no idempotency key.

**MVP** (pilot at Blue Springs Water): shift production with actual film use
and rejects, component-based cost per bag, batch hold/release with a dispatch
gate on every outbound path, lot trace, truck loading from released lots,
delivery-only closeout (partial delivery, saleable returns, damage), cash and
Mobile Money recorded on the existing invoices. **Van sales** is a priced
branch (§7, WP-9), built only if the factory confirms its drivers sell from
the truck. **Offline** is deferred (§5.4).

**Not possible for the 2026-12-17 investor demo.** What can be shown with
configuration only is in §8.

## 2. Benchmark (accessed 2026-12-14)

Sources:

- S1 Smart POS Go, sachet water: https://smartposgo.com/solutions/sachet-water-business-software-ghana
- S2 Smart POS Go, production and recipe costing: https://smartposgo.com/solutions/production-recipe-costing-software-ghana
- S3 Smart POS Go, delivery notes and waybills: https://smartposgo.com/solutions/delivery-note-waybill-software-ghana
- S4 Smart POS Go, offline POS: https://smartposgo.com/solutions/offline-pos-ghana
- E1 ERPNext Batch: https://docs.frappe.io/erpnext/user/manual/en/batch
- E2 ERPNext Quality Inspection: https://docs.frappe.io/erpnext/user/manual/en/quality-inspection
- `batch-wise-inventory` returned 404; Smart POS Go pricing was not fetched.

Everything in the benchmark column is **documented** marketing or manual text.
Nothing on the vendor side was tested by us.

| Workflow | Benchmark evidence | DEKA today | DEKA evidence | Action | Priority |
| --- | --- | --- | --- | --- | --- |
| Setup, starter products | S1: "9 common sachet & bottled water items to tick" (e.g. "Sachet water (bag)", "(bag, wholesale)") | No starter set; Blue Springs Water has 0 products | runtime-verified (§9) | Build (setup step in the workspace) | P1 |
| Bag/sachet units | Not documented | Units in one category convert (`UOM::computeQuantity`, factor stored as double); rounding defaults to UP | code-confirmed: `support/src/Models/UOM.php`, migration `2026_03_18_000001` | Configure (Bag = 30 Units); pass HALF-UP where we convert | P0 |
| Wholesale prices | S1: "Yes, with wholesale prices"; tiers not documented | Plan 09 PL-3..PL-8 built on this branch: screens, contact assignment, invoice and quotation fill-in, API | code-confirmed: `PriceResolver`, `DocumentPriceList`, Sales/Invoices Configuration Price lists | Reuse (plan 09 finished) | P1 |
| Film and packaging usage | S1: "Rolls and packaging off stock, bags on" | BOM lines and actual consumed quantity per component on the order | code-confirmed: `manufacturing/src/Models/BillOfMaterialLine.php`, `Order::setQuantities`, components repeater in `ManufacturingOrderResource` | Reuse; stock film in kg | P0 |
| Partially used rolls | Not documented | Fractional consumption works within one unit category; roll→kg across categories throws | code-confirmed: `UOM::computeQuantity` | Configure (film in kg; a roll is a lot with its weight) | P0 |
| Actual yield, rejects | S2: "Enter what was actually made… breakage included"; separate rejects not documented | Produced quantity editable; no scrap or reject on a manufacturing order | code-confirmed: `ProductionRecorder::record`; no MO scrap action | Extend (shift report records rejects; film consumed includes them) | P0 |
| Cost per bag | S2: from "real prices you paid" plus "labour or power per batch" | Finished goods valued at their own average/`product.cost`; component roll-up is display only | code-confirmed: `inventories/src/Services/StockValuation.php` (production is neither supplier nor customer → `ADJUSTMENT` at `$average`); `BillOfMaterial::getComponentCost` | Extend Inventory valuation | P0 |
| Batch/lot | E1: batch per item, required on every transaction, auto-series, expiry | Lots, auto-named on manufacturing output (`generateLot`), expiry, FEFO | code-confirmed: `inventories/src/Models/Lot.php`, `Order::generateLot`, `ProductionRecorder::stampProducedQuantity` | Reuse | P0 |
| Quality hold/release | E2: inspection "before Delivery", rejected → "Stop or Warn"; E1: "A disabled Batch cannot be used"; Smart POS Go: not documented | None: no lot state; only expired lots are skipped by automatic reservation, and validation does not check even that | code-confirmed: `ProductQuantity::planReservation`, `TransferValidator::assertReadyToComplete` | Build (Inventory lot state + gate) | P0 |
| Lot traceability | E1 (batch on every transaction) | Backward only by joins (`producing_lot_id` → raw move lines); forward via the Moves history filter; no report; `Move.order_finished_lot_id` never written | code-confirmed: `inventories/.../Reporting/Resources/MoveResource.php` | Build report in Inventory | P1 |
| Waybill, partial delivery | S3: delivery notes "straight from your sales", "what is left to deliver … as many trips as you need"; "Does it move stock? No" | Waybill PDF per shipment; inventory deliveries support backorders; the two are not linked | code-confirmed: `logistics/.../PrintWaybillAction.php`, `InventoryManager::createBackorder`; Logistics makes no Inventory call | Extend (Logistics WP-17) | P0 |
| Proof of delivery | S3: "Send the driver a link; the receiver signs on screen"; no driver account | One-time link: name, ID, photo, signature, GPS; no quantities; runs as the issuer; token hashed | code-confirmed: `logistics/src/Services/StopLinkService.php`, `StopLinkController.php`, 34 tests in `StopLinks/StopLinkTest.php` | Extend (add delivered quantities) | P0 |
| Cash, MoMo, credit | S1: MoMo "through Paystack, plus cash, bank and customer credit, all in one sale"; S4: offline "record MoMo" | Cash, Bank, Mobile Money journals per company; MoMo is a reference only; statement import can match payments by amount | code-confirmed: `PaymentWaysProvisioner::MOBILE_MONEY_CODE`, `BankReconciliation::suggestions()` (reference not used to match) | Extend (pending vs verified) | P0 for van sales, P1 otherwise |
| Distributor balances | S1: "Who owes, with reminders" | Aged receivable, partner ledger, reminders; `credit_limit` column unused (string) | code-confirmed: `accounting/.../AgedReceivable.php`, `accounts/src/Services/InvoiceReminders.php` | Reuse; credit limit later | P2 |
| Van sales, closeout | Not documented (S1: drivers "record deliveries … by link") | None: no truck location, no driver cash | code-confirmed (searched van sale, truck stock, handover, shortage) | Build (branch) | P0 if van sales |
| Offline | S4: till sales queue on the device, "each sale has its own ID, so it can never be saved twice"; credit, cash-up and signatures offline not documented | Online only; mobile app plan 10 plans offline POD later; no service worker | code-confirmed; `docs/planned/10-mobile-app-plan.md` | Defer | P3 |

Two things the benchmark does **not** show, and which we must not assume: that
Smart POS Go's offline till covers driver signatures (S4 covers till sales
only), and that "take MoMo" means a verified payment (S1 routes it through
Paystack, S4 only "records" it offline).

## 3. Starting state (production, view-only, 2026-12-14)

- Blue Springs Water (company 21): test account, 2 members, 15 module grants
  (accounting, accounts, barcode, contacts, employees, fleet, inventories,
  invoices, logistics, maintenance, manufacturing, payments, products,
  purchases, sales), **0 products, 0 manufacturing orders**. runtime-verified
  (read-only SQL).
- A second test company, Blue Springs Company (19), holds 21 grants and is also
  empty. The pilot uses company 21 only.
- Not checked: whether the company admin role can create, confirm or post
  anything; whether Logistics and Fleet are switched on in their company
  settings (the grant alone is not enough, `LogisticsAccess::enabledFor`);
  whether the company is periodic or perpetual (default periodic,
  `CompanySetting::isPerpetual`). These are WP-0 checks.

## 4. Repository audit

### 4.1 Manufacturing and Inventory (code-confirmed)

- **Units.** `support/src/Models/UOM.php` (`unit_of_measures`, global, no
  company). `computeQuantity()` throws across categories and rounds **UP** by
  default; `ProductionRecorder` uses HALF-UP. A bag of 30 is a "bigger" unit of
  ratio 30 in the Unit category, or a product packaging (`Packaging::qty`).
- **Bills of materials.** `manufacturing/src/Models/BillOfMaterial.php`
  (`consumption` flexible/warning/strict), lines with `quantity` decimal(15,4)
  and unit, by-products with `cost_share`. No scrap or yield field.
- **Manufacturing orders.** `manufacturing/src/Models/Order.php`, workflow
  `manufacturing/src/Services/OrderWorkflow.php`, production
  `ProductionRecorder::record()`:
  `consumeComponents` → `stampProducedQuantity` (stamps `producing_lot_id` on
  finished move lines) → `produceOutput`. Planned vs actual per component
  (`product_uom_qty` vs `quantity`), consumption warning in `DoneAction`.
  `complete()` always calls `record(..., cancelBackorder: true)`; the backorder
  and split tables have no models. Confirm/done follow the `update` permission.
  Work centers, work orders and productivity logs with loss types exist
  (`WorkCenter`, `WorkCenterProductivityLog`, `WorkCenterLossType`); no shift
  concept.
- **Valuation.** `inventories/src/Services/StockValuation::recordMove()` runs
  from `Move::saved` for perpetual companies only. Consumption to the
  production location and output from it are both `ADJUSTMENT` layers: out at
  average/FIFO cost (Dr Cost of goods, Cr Stock), in at the finished product's
  **own** average or `product.cost` (Dr Stock, Cr Cost of goods). No work in
  progress, labour or overhead; `cost_share` unused by valuation. Periodic
  companies post nothing.
- **Lots.** `inventories/src/Models/Lot.php`: name, expiry dates, no state.
  Manufacturing auto-names the output lot (`Lot::getNextSerial`); the order form
  has no lot field. Expired lots are skipped by `planReservation()` unless named.
- **Every way stock leaves** (all must respect a hold): transfer validate
  (`ValidateAction` → `TransferWorkflow::complete` → `MoveCompleter::complete`),
  barcode (`barcode/src/Livewire/Operation.php::validateOperation`), the
  Inventory API (`inventories/routes/api.php`: validate, return, scraps
  validate, quantities apply), `OrderFromInvoice::validateDeliveries`,
  `PickBatches::validate`, `Scrap::validate`, `Inventory::createReturn`,
  `StockCounts`, and manufacturing `Inventory::completeMoves`. The two shared
  choke points are **reservation** (`MoveReserver` / `planReservation`) and
  **move completion** (`MoveCompleter`, `Inventory::completeMoves`, and
  `Scrap::validate`, which writes quants directly).
- **Bugs found on the way** (outside this plan's scope, recorded so they are not
  lost): `Scrap::validate` creates the destination quant without `lot_id`;
  `Sale\Services\Invoicer::createInvoiceLine()` bills the full ordered quantity
  under the "ordered quantities" policy even when part was already invoiced
  (no parent-category fallback either). Neither is verified by a test.

### 4.2 Quality (code-confirmed: absent)

No quality plugin, inspection, hold, quarantine or release record (searched
quality, inspection, quarantin, qc_, on_hold, is_blocked). The only "Quality
Control" is a receipt location for 3-step receipts (`Warehouse::qc_stock_location_id`).
A printed batch number on a bag is not traceability: today a lot can be named
on the output, but nothing stops it from being sold before it is checked.

### 4.3 Logistics and Fleet (code-confirmed)

- Shipments, lines (`quantity`, optional `product_id`), trips, stops, events,
  charges, expenses; states in `ShipmentState` / `TripState`; writes only
  through `ShipmentWorkflow::transition()`, `DispatchService`,
  `DeliveryService`.
- The October proof-of-delivery link is `StopLinkService::issue()` (64-char
  token, SHA-256 stored, TTL per company, one live link per stop) and
  `StopLinkController` (`GET/POST logistics/pod/{token}`, throttled). It
  records recipient, ID, photo, signature and GPS through
  `DeliveryService::completeDelivery()` and writes back to the stop and
  shipment (DELIVERED when no open delivery stop remains). **No quantities.**
  Known open item: the token is in the URL path (Logistics plan, WP-5b correction).
- `ShipmentFromOrder` creates a draft shipment only for logistics service
  lines; goods lines are not copied. Logistics never touches Inventory
  (WP-17, todo). Return shipments are WP-24 (todo).
- Drivers (`fleet/src/Models/Driver.php`) have no login (decision D6); no
  driver role template; only "Logistics Manager".

### 4.4 Sales and Accounts (code-confirmed)

- Source of truth: **stock** is Inventory moves and quants; **receivables**
  are posted customer invoices (`accounts_account_moves`) and their receivable
  lines; **money** is `accounts_account_payments` posted to Cash, Bank or
  Mobile Money journals. The workspace must not keep a second ledger of any of
  these.
- Pre-invoiced delivery already exists: `OrderFromInvoice` makes the order on
  invoice confirm and validates only fully reserved steps; short stock stays
  open as a backorder.
- Payments: `QuickPayment` (Record payment, Paid now, one payment across
  invoices, unused credit, refund). Mobile Money is a BANK-type journal
  (`PaymentWaysProvisioner`); its transaction id is the free-text memo.
  `BankReconciliation::matchPayment()` turns an in-process payment paid against
  an imported statement line (matching on amount, not reference).
- No idempotency key or unique reference on customer payments;
  `confirmAndPay()` locks only for vendor bills. Patterns to copy:
  `PlatformPayments::post()` (unique `(company_id, idempotency_key)`, same
  amount returns the existing row), reminders' `deduplication_key`.

### 4.5 Access (code-confirmed)

- Two gates: company grant (`PluginEntitlement`, `company_plugin`) and role
  permission (Shield). A per-company switch adds a third (`FleetAccess`
  pattern). Gate in `canAccess`/`canViewAny`/policies/services, never in
  `Plugin::register()`.
- Role templates: `RoleTemplateProvisioner::TEMPLATES`; Company Admins assign
  only templates they hold (`MultiCompanyAdminService::scopeAssignableRoles`).
- Approval template: `inventories/src/Services/MaterialRequests` (permission
  `approve_inventory_material::request`, company and entitlement re-checked in
  the service, `decided_by`/`decided_at`, row lock).
- Audit: `HasLogActivity` (chatter) and the company Activity log.
- Seeing a module is not completing its workflow: confirm, done and validate
  follow `update`, so anyone who may edit a manufacturing order may also
  finish it, and anyone who may edit a transfer may validate it. The workflow
  needs explicit abilities for release and closeout approval.

## 5. Architecture

### 5.1 Options

| Option | For | Against |
| --- | --- | --- |
| A. Extend Manufacturing only | Fewest new parts | Dispatch, closeout and cash are not manufacturing; every other manufacturer would see water screens; no per-company switch |
| **B. Optional workspace plugin on existing modules** | Generic rules land in their owner modules and help every manufacturer; the workspace is small (3 screens, 3 tables); per-company switch like Fleet; companies without it see nothing new | Touches four modules; needs strict "one rule, one place" discipline |
| C. Standalone water domain | Fast first screen | A second stock, receivables and payment ledger; duplicates Inventory and Accounts; every later fix done twice |

**Choose B.** The audit shows the heavy parts (lots, consumption, deliveries,
invoices, payments, POD) exist and the missing pieces are generic. A water-only
module would have to re-build them or bypass them.

### 5.2 The workspace plugin

- `plugins/systems365/water-factory`, template **Fleet** (provider, Shield
  config, `CompanySetting`, `WaterFactoryAccess` with `enabledFor` =
  grant + company switch, `CompanyProvisioner::enable()`).
- Depends on `manufacturing`, `inventories`, `logistics`, `fleet`, `sales`,
  `accounts`. Switching it on refuses unless those are granted and Logistics is
  on for the company.
- Added to `switched_on_per_company` in `plugin-manager/config/plugin-manager.php`.
- Navigation: one cluster "Water factory" with Shift production, Batch release,
  Loading and closeout, Setup; one Overview card through
  `DashboardCardRegistry` (bags produced today, held lots, open closeouts).
- Role templates added to `RoleTemplateProvisioner::TEMPLATES`: Production
  operator, QC approver, Storekeeper, Dispatcher, Cashier, Factory manager
  (each mapped to existing permissions plus the new abilities below). Drivers
  keep no login (D6); they act through links.

### 5.3 What goes where

| Piece | Module | New or reused |
| --- | --- | --- |
| Lot quality state (`quality_state`: none, held, released, rejected) and the gate | Inventory: column on `inventories_lots`, `LotQuality` service, checks in reservation and move completion | New, generic |
| Lot release record (who, when, checklist result, reason) | Inventory: `inventories_lot_quality_decisions` (append-only) | New, generic |
| Production cost from components | Inventory `StockValuation` + Manufacturing: output layer valued at consumed component value ÷ produced quantity | Extend |
| Trace report | Inventory reporting page | New, generic |
| Stop quantities, partial delivery, returns, damage | Logistics: `logistics_stop_lines` linked to inventory moves (WP-17 / WP-24 subset) | New, generic |
| Van stock location | Inventory location per vehicle, `fleet` vehicle gets `location_id` | New, generic |
| Driver cash handover, pending Mobile Money | Accounts: `accounts_cash_handovers`, payment `verification_state` | New, generic |
| Shift report, QC checklist template and results, truck closeout | Water factory | New, specific |

### 5.4 Offline

Recommend **no offline in the pilot**. The proof-of-delivery link and closeout
work online; Ghanaian routes around the factory are assumed to have mobile
data most of the day (unverified; WP-0 asks). If the pilot shows dead zones,
offline goes through plan 10 (mobile app), which already decides that money
is never written offline (MA-D6). Then: a client-generated id per submission,
unique per company; a visible "waiting to send" state; a server that answers
an already-received id with the stored result; and Mobile Money captured
offline is always "pending", never verified.

## 6. Workflows, screens and roles

### 6.1 Shift production (operator, supervisor)

- Screen: Water factory → Shift production → New shift. Fields: date, shift
  (morning/afternoon/night, company list), machine/line (a work center),
  operator(s), finished product (Sachet water, bag of 30), good bags, rejected
  sachets, film used (kg), packing bags used, other components from the BOM,
  downtime (minutes and reason from `WorkCenterLossType`), notes.
- On save as draft nothing moves. On **Submit**, one transaction:
  1. creates (or reuses, by the shift's key) a manufacturing order for the BOM
     and good bags, sets actual component quantities from the shift, assigns a
     new lot `BSW-YYMMDD-<line>-<shift>` held for QC;
  2. completes it through `OrderWorkflow::complete()` (no new stock code);
  3. stamps the shift with the order and lot.
- Units and rounding: film in kg (2 decimals), packing bags and labels in
  units; bags in whole numbers; sachets → bags only for display (HALF-UP,
  never `computeQuantity`'s default UP).
- Rejects: rejected sachets are waste, not stock. The film they used is in
  "film used", so it is already in the cost; the shift stores the count for
  yield. Yield = good sachets ÷ (good + rejected sachets).
- Cost per good bag = value of all components consumed (film, packing bags,
  labels, and any treatment chemicals in the BOM) ÷ good bags. Labour, power
  and overheads are **not** included in the MVP (decision D-WF-3); the report
  says so.
- Statuses: draft → submitted → (corrected by reversal only). Correction:
  a submitted shift cannot be edited; a manager reverses it (unbuild-style
  return moves) with a reason, and a new shift is entered.
- Permissions: `create_water_factory_shift` (operator), `submit_…`,
  `reverse_…` (manager).

### 6.2 Batch release (QC approver)

- Every manufactured lot of a product flagged "requires release" starts
  **held**. A held lot cannot be reserved or leave internal stock.
- Screen: Batch release → list of held lots → record checks. The checklist is
  per company (Setup) and is **not** hard-coded until the factory provides
  its actual checks (D-WF-2). Typical entries: seal test, fill volume, TDS,
  pH, clarity, micro sample sent.
- Decisions: **Release** (all required checks pass), **Reject** (stock moved to
  scrap with the reason), **Hold** again. Each decision is a row in
  `inventories_lot_quality_decisions` (user, time, result, reason, checklist
  values); the lot's state is the latest row. Approver must hold
  `release_inventory_lot` in that company and be a member (repeat in the
  service; `Gate::before` skips policies). The person who submitted the shift
  may release its lot (D-WF-5, user 2026-12-14: small factories have one
  person for both); the decision row records who made and who released it,
  and the batch list shows "released by the maker" so a manager can see it.
- Reverse a release: QC approver or manager, with a reason, only while the lot
  has stock on hand; returns it to held. If some of the lot has already left,
  the screen offers the trace (forward) instead of a reversal.
- Dispatch gate: `LotQuality::assertMayLeave($lot)` in reservation
  (`planReservation` skips held/rejected lots even when named) and in
  completion (`MoveCompleter`, `completeMoves`, `Scrap::validate` allowed
  only for rejected), so every entry point in §4.1 is covered by two shared
  places, not per screen. Refusal throws before any move is written.
- Trace: backward (lot → shift → order → component lots and purchase
  receipts) and forward (lot → move lines → deliveries/sales → customers and
  quantities), exportable.

### 6.3 Truck loading and closeout (dispatcher, storekeeper, cashier, manager)

**Delivery-only branch (MVP).**

1. Invoices are made first (existing invoice form, price lists once PL-6
   ships); `OrderFromInvoice` makes the order and delivery.
2. Dispatcher builds a trip (existing) and **loads** it: picks the deliveries;
   the storekeeper confirms lots (released only) and quantities. Stop lines
   are created from the delivery's move lines.
3. The driver gets the existing proof-of-delivery link; the page now also
   shows each stop line with "delivered" pre-filled to the loaded quantity,
   plus short and damaged.
4. Submitting validates the delivery for the delivered quantity and leaves a
   backorder for the rest (`InventoryManager::completeTransfer(op, false)`);
   damaged goods go to scrap from the truck; the POD row stores the delivered
   quantities. The invoice is untouched: no new invoice, not marked paid.
5. **Closeout** (end of trip): undelivered goods back to stock (returns
   transfer), money collected recorded against the invoices (cash, Mobile Money
   pending/verified), the driver's cash handed over, shortage shown.

**Van-sales branch (if confirmed).** Each truck gets an internal stock location
(`WH/Trucks/<registration>`). Loading is an internal transfer to it (released
lots only). Sales on the route are customer invoices delivered **from the
truck location**, made through a driver link (online) with a client id per
sale. Closeout moves saleable returns back, scraps damage, and settles money.

**Money (both branches).**

- Cash from customers: a payment into a per-driver "cash in transit" cash
  journal, posted (it settles the invoice).
- Mobile Money **verified**: payment posted in the Mobile Money journal. A
  reference typed by the driver is **pending**: a draft payment with the
  reference, which does not reduce the receivable. It becomes verified when a
  cashier confirms it by hand (D-WF-7, user 2026-12-14) after checking the
  company's MoMo account: a separate ability `verify_mobile_money_payment`,
  re-checked in the service, recorded with who, when and the reference, and
  the same reference may not be verified twice in that company. A statement
  match (`BankReconciliation`) remains possible later and uses the same
  verification step.
- Credit: the invoice simply stays open (receivable).
- Handover: the cashier counts the driver's cash; DEKA transfers it from the
  in-transit journal to the main cash journal. Any difference is a **driver
  shortage** (expense or employee receivable, D-WF-6), never customer debt.

## 7. Data changes

| Table | Purpose | Key rules |
| --- | --- | --- |
| `inventories_lots.quality_state` (+ index) | Current state, default `none` (existing lots unaffected) | Written only by `LotQuality` |
| `inventories_lot_quality_decisions` | Append-only history | `company_id` from the lot (`InheritsParentCompany`); never updated |
| `inventories_valuation_layers` (no schema change) | Output of a manufacturing order valued from its consumed layers | Computed in `StockValuation` under the product lock; recomputed, not posted twice |
| `logistics_stop_lines` | stop, move_line, product, lot, loaded, delivered, short, damaged, returned | quantities ≥ 0; delivered + short + damaged + returned = loaded |
| `fleet` vehicles `location_id` | Van stock | Only internal locations of the vehicle's company |
| `accounts_cash_handovers` (+ lines) | Driver, trip, expected cash, counted cash, difference, journal entry ids, `idempotency_key` | Unique `(company_id, idempotency_key)`; posted once |
| `accounts_account_payments.verification_state`, `verified_by_id`, `verified_at`, `idempotency_key` | pending / verified (by a cashier, D-WF-7); replay guard | Unique `(company_id, idempotency_key)` where not null; pending payments stay draft; one verified payment per Mobile Money reference per company |
| `water_factory_company_settings` | Switch, lot prefix, checklist template, shifts list | Never the fallback settings store |
| `water_factory_shifts` | Shift report → manufacturing order and lot | Unique `(company_id, shift_key)` |
| `water_factory_qc_results` | Checklist values per lot decision | Child of the decision |
| `water_factory_closeouts` | Trip closeout summary pointing at the records above | Unique per trip; submission key |

- **Atomicity.** Each submit is one database transaction, with the stock
  moves, the payments and the closeout row committed together or not at all;
  mail/SMS after commit.
- **Retries.** Every submission carries a key generated when the form opens;
  a second submit with the same key returns the stored result (pattern
  `PlatformPayments::post()`). Stock moves are created from the shift or
  closeout row, which exists once; invoices are never created by loading or
  delivery.
- **Corrections.** Nothing posted is edited: reversals with reasons (shift
  reversal, release reversal, closeout reversal that reverses its entries).
- **Backfill.** None: existing lots get `none`, which behaves as today; the
  hold applies only to products flagged "requires release".
- **Migrations** are registered in each plugin's `hasMigrations`, and any
  data step skips read-only companies (AGENTS.md).

## 8. Backlog

Estimates are agent-assisted developer days, including tests and docs.

| WP | Deliverable | Depends on | Acceptance | Effort | Confidence |
| --- | --- | --- | --- | --- | --- |
| WF-0 | Proof checks: company admin and a narrow role at Blue Springs Water (local copy or isolated test env) create a product with Bag unit, BOM in kg, an order, a lot, a delivery with backorder, a trip with POD link; perpetual vs periodic; ask the factory D-WF-1..8 | — | Written result per check | 1–2 | high |
| WF-1 | Workspace skeleton: plugin, switch, Shield, role templates, Setup with starter products (sachet bag, film kg, packing bag, label) | WF-0 | Switch on/off tests; other tenants unchanged | 2–3 | high |
| WF-2 | Lot quality state + gate in reservation and completion (Inventory) | — | Scenario A (hold part); all entry points in §4.1 refused | 3–5 | medium |
| WF-3 | Component-based output cost (Inventory/Manufacturing) | perpetual company | Cost per bag = consumed value ÷ good bags in the valuation layer and the entry | 3–5 | medium (touches valuation) |
| WF-4 | Shift production screen | WF-1, WF-3 | Submit creates one order and one held lot; replay does nothing | 3–5 | medium |
| WF-5 | Batch release screen, checklist, approval and reversal | WF-2 | Scenario D (approval); separation of duty | 2–4 | medium |
| WF-6 | Trace report backward/forward | WF-2 | Scenario A (trace part) | 2–3 | medium |
| WF-7 | Stop lines, loading from deliveries, POD quantities, partial delivery, returns, damage (Logistics WP-17/24 subset) | WF-2 | Scenario B | 5–8 | medium-low |
| WF-8 | Delivery-only closeout: cash in transit, pending MoMo with cashier verification, handover and driver shortage (owed by the driver), idempotency | WF-7 | Scenario C money part, on delivered invoices | 4–6 | medium |
| WF-9 | Van sales: truck location, sales from truck by link, closeout of stock. D-WF-1 remains delivery-only as the shop-floor default; the owner later asked for the van-sales code as well. | WF-7, WF-8, plan 09 PL-6 | Scenario C in full | 8–12 | low-medium |
| WF-10 | Reports: production per shift, yield, cost per bag, held lots, driver shortages, collections | WF-4..8 | Figures match the ledger | 2–3 | medium |
| WF-11 | Pilot rollout at Blue Springs Water, guide pages, monitoring | all above | Pilot checklist passed with the company's own role | 2–3 | medium |
| WF-12 | Offline driver capture (via plan 12). D-WF-8 remains "data OK, no offline" as the shop-floor default; the owner later asked for the duplicate-safe client-id path as well. | WF-8/9 | Duplicate-safe sync, visible pending | 15–25 | low |

Totals: **delivery-only ≈ 29–47 days** (WF-0..WF-8, WF-10, WF-11), the
approved scope. Priced but not in scope: van sales +8–12, offline +15–25.
Plan 09 PL-5/PL-6 (≈ 4–6) if wholesale prices must fill in by themselves.

**For the 2026-12-17 demo (configuration only, no code):** in a test company,
products with a Bag unit, a BOM with film in kg, a manufacturing order that
consumes actual film and produces a named lot, a delivery that leaves a
backorder, a trip with the proof-of-delivery link signed on a phone, the
invoice and a Mobile Money payment with its reference. Say plainly that QC
hold, cost per bag and closeout are the plan, not the product.

## 9. Rollout and regression

- Pilot: Blue Springs Water only, switched on by a Super Admin. All new
  Inventory, Logistics and Accounts behaviour is inert unless used: lots stay
  `none`, stop lines appear only on loaded trips, payments without a
  verification state behave as today.
- Regression suites to run per WP: Inventories, Manufacturing, Logistics,
  Fleet, Accounts, Sales, Support isolation, plus each plugin's
  `CompanyScopingInvariantsTest` and `PluginEntitlementTest`.
- Monitoring: Sentry for the new services; a daily check of held lots older
  than N days and closeouts left open.
- Rollback: switch the workspace off (screens disappear, records kept);
  Inventory gate is a no-op for lots in state `none`; migrations are additive.

## 10. Acceptance scenarios (each becomes a Pest test)

- **A.** A held lot cannot be loaded or dispatched through transfer validate,
  barcode, API, invoice delivery or pick batch; the attempt creates no move
  and no valuation layer. A released lot traces back to its film and packing
  lots and receipts, and forward to each customer and quantity.
- **B.** Delivery-only: an invoice of 50 bags; deliver 30. The delivery is done
  for 30, a backorder of 20 stays open, the POD stores 30, the invoice count
  stays 1 and its payment state stays not paid.
- **C.** (The money part applies to the delivery-only scope, on delivered
  invoices; the stock part only if van sales is ever approved.) Van sales: load 100; sell 80 at GH₵5 (GH₵400). Return 17 saleable
  (stock +17) and 3 damaged (scrap 3, stock +0). Money: GH₵120 cash (posted),
  GH₵100 Mobile Money verified by a cashier (posted), GH₵60 Mobile Money pending (draft; the
  receivable still shows GH₵60), GH₵120 credit (open). The driver hands over
  GH₵110: handover shows a GH₵10 driver shortage; customer balances are
  unchanged by it. Replaying the closeout or a sale with the same key adds
  nothing.
- **D.** A company user without `release_inventory_lot` cannot release a lot,
  and one without `verify_mobile_money_payment` cannot verify a payment (the
  services refuse even if the screen is forged); a user of another company
  cannot see Blue Springs Water's shifts, lots, trips or closeouts.

## 11. What was actually checked

- Read: the four Smart POS Go pages and two ERPNext pages (one ERPNext page
  404).
- Read in code: Manufacturing, Inventory, Logistics, Fleet, Sales, Accounts,
  Accounting, Products, Security, Plugin Manager (paths above). The five
  claims the plan rests on were re-read directly: output valuation, order
  completion without backorder, validation without a lot-state check, no
  quantities on the POD page, and the "ordered quantities" invoice line.
- Production, read-only SQL: Blue Springs Water's grants, members, products
  and orders.
- **Not done:** no screen was opened as the company's own role, nothing was
  posted anywhere, no local workflow test was run for this plan. Those are WF-0.

## 12. What I would build first

WF-0, then WF-2 (lot hold and gate) and WF-3 (cost per bag): they are the two
things a water factory cannot run without, they are generic, and every later
screen depends on them. Then WF-4 and WF-5, which give the factory a working
morning: shifts, lots, release.

## 13. What DEKA can already reuse

Units and BOMs with actual consumption; manufacturing orders with lot output;
lots with expiry and FEFO; deliveries with backorders and returns; scrap;
trips, vehicles, drivers, dispatch checks; the proof-of-delivery link (hashed,
throttled, single use); the waybill PDF; invoices made first with their order
and delivery; Cash, Bank and Mobile Money journals; statement import and
matching; aged receivables and reminders; the price resolver; role templates
and the approval pattern of material requests; company isolation.

## 14. Decisions needed before implementation

All answered by the user on 2026-12-14.

| # | Decision | Answer | Effect on the plan |
| --- | --- | --- | --- |
| D-WF-1 | Drivers deliver pre-invoiced orders, or also sell from the truck? | **Deliver only** | WF-9 out of scope; delivery-only ≈ 29–47 days |
| D-WF-2 | The factory's QC checks and approver | **Start with a standard list** (seal test, fill volume, TDS, pH, clarity, micro sample sent); the factory edits it per company | WF-5 seeds this list in Setup |
| D-WF-3 | Cost per bag | **Materials only** | WF-3: consumed components ÷ good bags; labour, power and overhead not included, and the report says so |
| D-WF-4 | Perpetual valuation for the pilot | **Yes**, switch Blue Springs Water before its first shift | WF-0 includes the switch (`switchToPerpetual()`), done by a Super Admin; the company has no products yet |
| D-WF-5 | May the maker release a batch? | **Yes, allowed** | No separation-of-duty refusal; the decision row records maker and releaser, and the list flags it |
| D-WF-6 | Driver cash shortage | **Owed by the driver** | WF-8 posts the difference to an employee receivable for that driver, never to the customer |
| D-WF-7 | How Mobile Money is verified | **Cashier confirms by hand** | WF-8: `verify_mobile_money_payment` ability, who/when/reference logged, one verification per reference; a statement match can use the same step later |
| D-WF-8 | Mobile data on routes, offline? | **Data OK, no offline** | WF-12 out of scope |
| D-WF-9 | Film in kg or rolls | **kg** (each roll a lot with its weight) | Units as in §6.1 |

## 15. Handoff

- 2026-12-14: plan drafted from four code audits, the benchmark and the
  production read-only check. No code, migration, permission or production
  change was made.
- 2026-12-14: D-WF-1..9 answered by the user (§14); scope is delivery-only
  without offline. Waiting for implementation approval.
- 2026-12-14: implementation started on `feature/water-factory` from
  `develop` `88ac3cebe`. Test database `aureuserp_testing_wf`. No push, no
  merge, no production change.

### Decisions made while the owner was away (2026-12-14)

| # | Decision | Why |
| --- | --- | --- |
| A-WF-1 | Stay out of `security`, `platform-billing`, `plugin-manager`, `assistant`, `fleet`, and docs 01/03. | Another agent owns those files. |
| A-WF-2 | Held and rejected lots are skipped by reservation even when the lot is named. | Naming a held lot would otherwise send a batch QC has not released. Stricter than expiry on purpose. |
| A-WF-3 | Scrap of a held lot is refused. Scrap of a rejected lot is allowed. | Held stock stays until QC decides. Rejected stock leaves the shelf as scrap. |
| A-WF-4 | A count write-off of a held lot is refused. A rejected lot may be written off. | A count that removes held stock is stock leaving. Rejected stock may be destroyed. |
| A-WF-5 | `quality_state` is not fillable. Only `LotQuality` writes it. | A form or API payload must not release a held lot. |
| A-WF-6 | `requires_release` defaults to false. | Existing products and lots keep today's behaviour. |
| A-WF-7 | The quantity decrease is refused in `ProductQuantity` `saving`, and `applyCount()` checks before it writes. | `applyCount()` writes the new quantity first; a check only in `applyCountedDifference()` ran after the stock was already gone. |
| A-WF-8 | Manufacturing output is valued at consumed component layers ÷ good quantity. By-products take their `cost_share`; the finished product takes the rest. If no consumed value exists, the previous average is kept. | D-WF-3 materials only. A zero output would hide the goods from stock value. |
| A-WF-9 | Docker tests bind the worktree with a real `vendor` copy. A Windows junction is not visible in the container, and overlaying the main `vendor` made Composer resolve plugin helpers outside the worktree. | Tests must run this branch's code. |
| A-WF-10 | *Superseded 2026-12-14 (owner: do remaining plan items in code).* `water-factory` is on `switched_on_per_company`. Factory role templates live in `RoleTemplateProvisioner`. The workspace still gates on the grant plus its own switch. | The first prompt kept those files closed; later owner messages asked for the rest of the plan in code. |
| A-WF-11 | A held lot may return from internal stock to the production location while none of it has left. | Shift reverse is unbuild-style. Without this exception the held bag could not be corrected after submit. |
| A-WF-12 | Submit is replay-safe on `submission_key`. A second submit with the same key returns the stored shift and does not create a second order. | Operators retry when the network is slow. |
| A-WF-13 | Reject scraps remaining on-hand of the lot through Inventory scrap, after `LotQuality::reject()`. | Rejected stock leaves the shelf. The lot state is still written only by `LotQuality`. |
| A-WF-14 | Van stock mapping lives in Logistics (`logistics_vehicle_locations`), not on Fleet vehicles. | A-WF-1: Fleet files stay closed. Only an internal location of the vehicle's company is stored. |
| A-WF-15 | The cashier ability is Shield's generated `verify_mobile_money_account_payment`. | Shield names custom resource abilities `{affix}_{plugin}_{model}`, the plugin part being the namespace segment (`Account`), not the folder (corrected 2026-12-16: `..._accounts_payment` was never generated). The short name in §6.3 is not generated. |
| A-WF-16 | A pending Mobile Money payment cannot be posted. Confirm stays hidden. Only `DriverCollections::verifyMomo()` posts it, after the cashier check. | Confirm on a draft would otherwise settle the invoice without the cashier looking at the company's MoMo account (D-WF-7). |
| A-WF-17 | Driver shortage is a general-journal entry debiting the driver's receivable and crediting cash in transit. | Cash journals refuse expense-style entries. The customer invoice is not touched (D-WF-6). |
| A-WF-18 | Offline capture stores one row per `(company_id, client_id)` and returns the stored result. A Mobile Money reference captured this way is marked pending and is never verified. | Plan 10 MA-D6: money is never written as verified offline. |
| A-WF-19 | Guide articles for the factory live in `guide-water-factory.json`, loaded by `GuideLibrary`. | A re-import of the generated guide must not drop them. Support is not on the A-WF-1 stay-out list. |

### WF-0 owner production checklist (do not do from this branch)

1. Switch Blue Springs Water (company 21) to perpetual with `switchToPerpetual()` as Super Admin, before the first shift (D-WF-4).
2. Confirm Logistics and Fleet company settings are on, not only the module grant.
3. Confirm the company admin and a narrow role can create a product, BOM, order, lot, delivery with backorder, and a trip with a proof-of-delivery link.
4. Ask the factory to confirm D-WF-1..9 still stand on the shop floor.

### WF-2 built

**Why.** Lots had no quality state. Expired lots were skipped only when unnamed, and completion did not check even that.

**How.** `LotQuality` is the only writer of `inventories_lots.quality_state`. Decisions are append-only in `inventories_lot_quality_decisions`. Reservation skips held/rejected lots. `MoveCompleter` refuses them before quants are written. Scrap allows a rejected lot. `ProductQuantity` refuses a decrease of a held lot. Manufactured lots of a `requires_release` product start held.

**Benefit.** A held lot cannot leave through reservation, delivery completion, scrap, or a count write-off.

**Trade-off.** Existing lots stay `none` and behave as today. The maker does not need the release ability to put a manufactured lot on hold.

**Verification.** Database `aureuserp_testing_wf`. `LotQualityTest`: 17 passed / 31 assertions. `MigrationRegistrationTest`: 2 passed / 4 assertions. `LotExpiryTest`: 6 passed / 18 assertions. Pint `--dirty` passed.

**Rollback.** Drop the new columns and decisions table; lots without the gate behave as before.

### WF-3 built

**Why.** Finished goods were valued at their own average or `product.cost`, so cost per bag did not exist in the ledger.

**How.** `StockValuation` remains the only layer writer. An inbound manufacturing move (`order_id`) takes the consumed component layers of that order. Labour, power and overhead are not included.

**Benefit.** Cost per bag is consumed materials ÷ good bags, in the layer and the journal entry.

**Trade-off.** Periodic companies still record nothing. If components have no valued cost yet, the previous average is kept so output is not booked at zero.

**Verification.** Database `aureuserp_testing_wf`. `OutputCostTest`: 4 passed / 17 assertions. `StockValuationTest`: 9 passed / 42 assertions.

**Rollback.** Revert the manufacturing branch in `StockValuation::recordMove()`; receipts and deliveries are unchanged.

### WF-1 / WF-4 / WF-5 / WF-6 code written

**Why.** The factory needs a company switch, a shift that makes one held lot, a QC release screen, and a lot trace.

**How.** `water-factory` keeps the grant plus company switch. Settings live on `water_factory_company_settings` (lot prefix, shift names, checklist). `ShiftService` submits through `OrderWorkflow::complete()`. `BatchReleaseService` wraps `LotQuality` and stores checklist rows. Inventory `LotTrace` reads component lots and outbound move lines.

**Benefit.** A submitted shift creates one manufacturing order and one held lot. Replay does nothing. Reverse is refused after any of the lot has left. The maker may release; the list flags it.

**Trade-off.** Role templates and `switched_on_per_company` were added later the same day (A-WF-10 superseded).

**Verification.** Database `aureuserp_testing_wf`. `WaterFactoryModuleTest`: 11 passed / 40 assertions. Shift, batch-release and lot-trace mini runs are next.

**Rollback.** Drop the new water-factory tables and the Inventory lot-trace page; WF-2/WF-3 gates remain.

### WF-7 / WF-8 / WF-9 / WF-10 / WF-11 / WF-12 code written

**Why.** The owner asked for the rest of plan 11 in code, including van sales and offline capture that D-WF-1 and D-WF-8 had left out of the first prompt. Loading, closeout, reports, the pilot guide and duplicate-safe driver writes were still missing.

**How.** Logistics `StopLoading` writes stop lines from a delivery and refuses a held lot. The proof-of-delivery page shows delivered / short / damaged / returned. `DeliveryQuantities` completes the delivery for the delivered quantity and leaves a backorder. `CloseoutService` returns undelivered goods, records cash or pending Mobile Money, and hands cash over. `DriverCollections` keeps a typed MoMo reference as a draft until `verifyMomo`. Shortage is the driver's. Van sales use a hashed link, `PriceResolver`, and a truck location in `logistics_vehicle_locations`. `OfflineCapture` replays a client id. Factory reports read shifts, valuation layers, held lots, shortages and pending MoMo. The daily `water-factory:monitor` logs ids only. Guide articles are in `guide-water-factory.json`.

**Benefit.** A factory can load released lots, deliver part of an order, close the trip, verify MoMo by hand, sell from the truck, and retry a driver write without a second invoice. Other companies keep today's POD page when a stop has no load lines.

**Trade-off.** WF-0 production steps stay with the owner. Van sales and offline are in the product; D-WF-1 and D-WF-8 remain the shop-floor default until the factory asks to use them. Driver pages show a replay notice so a retry is not a second sale.

**Verification.** Database `aureuserp_testing_wf`. `OfflineCaptureTest`: 3 passed / 7 assertions. `StopLoadingTest`: 5 passed / 13 assertions. Remaining mini runs go here after each file.

**Rollback.** Drop the 2026-12-14 loading, collection and closeout tables and columns. Existing deliveries, payments and trips behave as before when those rows are absent.

### Left

Mini-run the remaining tests one file at a time. WF-0 production checklist and the Blue Springs Water shop-floor pilot stay owner-only. Local stand-in: water-factory `PilotChecklistTest`.

### Continue from here (2026-12-15 04:20 UTC+3)

Worktree: `dekaerp/.claude/worktrees/water-factory`. Branch
`feature/water-factory`. Last commits: WF-2 `f1ed9b26b`, WF-3 `782ee14b2`,
docs `1a1d26b6b`. Everything after that is uncommitted. User commits
manually. No push, merge, deploy, or production query from this branch.

Owner later asked to do every remaining plan item that can be coded,
including factory roles, `water-factory` on `switched_on_per_company`,
plan 09 PL-3..PL-8, driver replay notices, and a local WF-0/WF-11
stand-in. A-WF-1 stay-out of security / plugin-manager is superseded for
those files. Fleet files stay closed. WF-0 production proof and the Blue
Springs Water shop-floor pilot stay owner-only.

Code now in the tree: WF-1..WF-12; factory templates in
`RoleTemplateProvisioner`; cashier verify
`verify_mobile_money_account_payment`; closeout page
`page_water_factory_closeout_page`; plan 11 screens, assignment, invoice
and quotation fill-in, optional API `price_unit`, read-only price-lists
API, Scribe, guide article `admin-price-lists`; van-sale and stop-link
replay notices. VanSaleTest creates the foreign customer before
`actingAs`. Shared Customers location (`company_id` null) is accepted
for truck delivery.

Tests passed on `aureuserp_testing_wf`: `LotQualityTest` 17/31,
`MigrationRegistrationTest` 2/4 (before later 2026-12-14 migrations),
`LotExpiryTest` 6/18, `OutputCostTest` 4/17, `StockValuationTest` 9/42,
`WaterFactoryModuleTest` 11/40, `OfflineCaptureTest` 3/7,
`StopLoadingTest` 5/13.

`VanSaleTest` first run: 2 failed / 2 assertions (CrossCompanyException;
truck location). Patched. Two later reruns through `php artisan test`
died with `Maximum execution time of 300 seconds exceeded` before any
assertion (plugin install is slow on this bind mount). Do not use
`artisan test` for these mini-runs: it spawns Pest without the
`-d max_execution_time=0` override. Run Pest directly:

```
docker run --rm --network dekaerp_sail -e WWWUSER=1000 -e WWWGROUP=1000 -e LARAVEL_SAIL=1 -e DB_DATABASE=aureuserp_testing_wf -v "<worktree>:/var/www/html" -w /var/www/html sail-8.4/app php -d max_execution_time=0 vendor/bin/pest --compact <one-file>
```

One run per database. `aureuserp_testing_wf` was free after the 300s
deaths.

Not run yet, one file at a time: `ShiftProductionTest`,
`BatchReleaseTest`, `CloseoutTest`, `PilotChecklistTest`, `LotTraceTest`,
`DriverCollectionsTest`, `InvoicePriceListTest`, `QuotationPriceListTest`,
`PriceListResourceTest`, `PriceListTest`, invoice and order API files,
`StopLinkTest`, logistics `CompanyScopingInvariantsTest`,
`MigrationRegistrationTest` after the new migrations, `RoleTemplateTest`,
`InstallInBackgroundTest`, `GuideTest`. Then `php -l` later locale files
in Sail, Pint `--dirty --format agent`, skills-library check.

Handoff also in `docs/agent-reminders.md` (2026-12-15),
`docs/change-log.md` (2026-12-15), plan 09 PL-3..PL-8 handoff, and
`AGENTS.md` protected decisions for price lists PL-3..PL-8 and factory
roles/switch. Skills-library contribution check still due.

How to run: host PHP is too old. Sail, `DB_DATABASE=aureuserp_testing_wf`,
`WWWUSER=1000`. Worktree `vendor` is a real copy. `docker compose exec`
from this worktree may say pgsql is not running; query `dekaerp-pgsql-1`.
Another agent uses `aureuserp_testing_aiblocks`.

```
docker run --rm --network dekaerp_sail -e WWWUSER=1000 -e WWWGROUP=1000 -e LARAVEL_SAIL=1 -e DB_DATABASE=aureuserp_testing_wf -v "<worktree>:/var/www/html" -w /var/www/html sail-8.4/app php artisan test --compact <one-file>
```

Owner-only: WF-0 production checklist above, shop-floor pilot, PL-0 Zoho
look, commit / push / merge / deploy.

### 2026-12-16 review fixes (before merge)

Fixes listed in `docs/change-log.md` "Water factory review fixes before
merge" and in the AGENTS.md entry "Water factory loading and closeout"
(tightened 2026-12-16). Two real test failures found on the way and fixed:
`DriverCollectionsTest` crashed on `isInvoice() on null` (OwnershipScope
hid the invoice from the verifying cashier) and on a `company_id` column
`accounts_accounts` does not have. Full branch run on
`aureuserp_testing_wf`: see the change-log entry.

