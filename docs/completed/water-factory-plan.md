# Water Factory: benchmark, audit and implementation plan

Status (2026-12-29): one plan for the whole module (owner: "water factory gate rather into the water factory plan"). Part 1, the first plan (WF-1 to WF-12), is built and in production. Part 2, the gate flow (GF-1 to GF-13), is shipped. The Blue Springs setup (Part 2 §11a) was done by hand in production on 2027-01-02 and its seven findings shipped in v1.26.4. *Completed 2027-01-02.* Appendix A is the factory's own workflow.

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
| Offline | S4: till sales queue on the device, "each sale has its own ID, so it can never be saved twice"; credit, cash-up and signatures offline not documented | Online only; mobile app plan 10 plans offline POD later; no service worker | code-confirmed; `docs/planned/05-mobile-app-plan.md` | Defer | P3 |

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

## Part 2: the gate flow (GF-1 to GF-13)

Merged here from `01-water-factory-gate-plan.md` on 2026-12-29; text unchanged, headings moved down one level.


Status: **shipped** GF-1 to GF-13 (v1.25.4 to v1.25.15, 2026-12-21 to 2026-12-22); left: the Blue Springs setup with the owner (§11a). *Was:* planned (written 2026-12-21, not started). Owner: Mathias.

Source: the factory's own workflow, written down by the owner in
[Appendix A](#appendix-a-the-factorys-own-workflow-owner-2026-12-21) ("this is the
workflow for blue spring. We need to build or adjust what we have to fit the
workflow. Build what we do not have, and make sure we can make inputs in web
or on mobile."). That document is the requirement; this plan says how DEKA
meets it. Where the two differ, the workflow document wins, except where a
protected decision in `AGENTS.md` says otherwise, and then this plan says so.

Builds on plan 11 (Part 1 (this document, above),
WF-1..WF-12, merged 2026-12-16). Nothing built there is removed: plan 11's
flow becomes the "standard" set-up, this plan adds the "gate" set-up, and a
company switches on the parts it uses.

### 1. Goal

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

### 2. Decisions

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

### 3. What exists and what changes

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

### 4. Settings (per company)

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

### 5. Records (new tables, all `company_id`, `BelongsToCompany`)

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

### 6. How each step works

#### 6.1 Shift start: material issue (office to operator)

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

#### 6.2 Bagger register and waste (operator)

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

#### 6.3 Shift end: bag return and bag check (operator to office)

- The system shows the **expected return**: bags issued − finished − waste.
- The office counts what comes back and enters it. Save moves the counted
  bags from the Production floor back to the store and writes the bag check.
- A difference (short or over) creates a row on the **differences list**
  (§6.7). Nothing is forced to balance.

#### 6.4 Gate sale and loading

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

#### 6.5 Security collections and handover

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

#### 6.6 Factory day close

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

#### 6.7 Differences and decisions (manager)

- One list: bags short or over, finished water short or over, money short.
- A manager writes one off with a reason (expense or stock adjustment) or
  charges it to a person (employee receivable, the same account plan 11 uses
  for driver shortages). Each decision is final and recorded with who and
  when; a reversal is a new decision row.
- Permission `decide_differences_water_factory_day`. Open differences show
  on the Overview's Needs attention for managers.

#### 6.8 Baggers and their pay

- Configuration › **Baggers**: add, edit, archive. Fields as in §5.
  Permission `manage_baggers_water_factory_shift` (Factory manager and
  Company Admin by default).
- Report **Bagger output**: per bagger and period: bags finished, and for
  per-bag baggers the amount (bags × rate), printable as a list to pay from.
  Fixed-pay baggers show output only. No payroll link (payroll is plan 08).

### 7. Roles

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

### 8. Phone (API)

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

#### 8a. Agreed with the app agent (2026-12-21, chat 04:20 and 04:35)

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

### 9. Work packages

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

### 10. Rules to record (four places each)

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

### 11. Acceptance scenarios (each a Pest test)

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

### 11a. Blue Springs Water pilot checklist (GF-12)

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

### 12. Later (not in this plan)

From the workflow's §12, still to confirm with the factory:

- Partial film rolls and roll returns (film is issued and returned by whole
  roll until then).
- Extra bag allocations during a shift beyond spoiled-bag exchanges.
- Several operators handing over within one shift.
- Who may correct money records after the day is closed.

### 13. Handoff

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

## Appendix A: the factory's own workflow (owner, 2026-12-21)

Merged here from `water-factory-plan.md` on 2026-12-29 (owner: "2 water factory plan, since it's the same module merge them"). The owner's text, unchanged; headings moved down one level.

this is the workflow for blue spring. We need to build or adjust we we have to fit the workflow
Build what we do not have, and make sure we can make inputs in web or on mobile.

## Blue Water Factory — Operations Workflow

**Purpose:** Operational blueprint for the Blue Water factory management module in DEKA ERP.

**Scope:** Daily material issuance, sachet water production, bagger output, packaging waste, sales, loading, and end-of-day reconciliation.

The quantities in the worked examples are illustrative, not actual factory records.

### 1. Operational roles

| Role | Responsibilities |
|---|---|
| Cashier | Issues film rolls and outer packaging bags to operators, receives payments, issues invoices, receives unused packaging bags at day-end, and follows up on loading without invoices. |
| Machine operator | Fits rolls on machines, allocates outer bags to baggers, replaces spoiled bags, records individual production, counts and records daily waste, and returns unused bags to the cashier. |
| Bagger | Packs water sachets into assigned outer bags, surrenders spoiled bags to the operator for replacement, and makes unused bags available for counting at the end of the shift. The bagger does not record waste. |
| Driver | Pays for water, obtains an invoice when the cashier is available, and presents it to the loader. When the cashier is absent, pays security and proceeds to loading. |
| Security | Receives payments on behalf of the cashier when the cashier is unavailable; subsequently hands over payments for verification. |
| Loader | Loads water and records the actual quantity loaded, with or without an invoice. |
| System | Calculates reconciliation balances, flags discrepancies and outstanding invoices, and maintains records of production and dispatch. |

### 2. Complete operational flow

```mermaid
flowchart TD
    A[Cashier issues film rolls and outer bags] --> B[Operator receives materials]
    B --> C[Operator fits film rolls and allocates outer bags]
    C --> D[Baggers pack water sachets]
    D --> E{Outer bag spoiled?}
    E -->|Yes| F[Bagger surrenders spoiled bag to operator]
    F --> G[Operator records waste and issues replacement]
    G --> D
    E -->|No| H[Finished water available on factory floor]
    D --> I[At shift end: operator counts unused assigned bags]
    I --> J[Operator records each bagger output]
    J --> K[At day end: operator totals production and counts waste]
    K --> L[System calculates expected unused outer bags]
    L --> M[Operator returns unused outer bags to cashier]
    M --> N[Cashier confirms actual return and system checks variance]
    H --> O[Driver arrives to buy water]
    O --> P{Cashier available?}
    P -->|Yes| Q[Cashier receives payment and issues invoice]
    Q --> R[Driver presents invoice to loader]
    P -->|No| S[Security receives payment]
    S --> T[Driver proceeds without invoice]
    R --> U[Loader records actual quantity loaded]
    T --> U
    U --> V[Update finished goods stock]
    U --> W{Invoice missing?}
    W -->|Yes| X[Notify cashier of pending invoice]
    X --> Y[Verify payment and link invoice to existing load]
    W -->|No| Z[Loading transaction linked to invoice]
    V --> AA[Daily finished goods reconciliation]
    J --> AA
    N --> AB[Daily closing report]
    AA --> AB
    Y --> AB
    Z --> AB
```

Production and sales/loading may run concurrently. Finished water can be loaded during the day; staff do not have to wait until production closes.

### 3. Daily material issuance

#### Start of the day

1. Cashier issues film rolls and empty outer packaging bags to the operator.
2. Record the quantities issued, operator, cashier, and business date.
3. Operator receives the materials.
4. Operator installs film rolls on the sachet-filling machines.
5. Operator allocates empty outer bags to each bagger.

Example daily issue:

| Material | Quantity |
|---|---:|
| Film rolls | 10 (variable) |
| Empty outer packaging bags | 5,000 |

Film rolls and outer bags are separate stock items. The reconciliation described below concerns outer bags; roll consumption, partial roll returns, and roll wastage require a separate confirmed workflow.

### 4. Bagger production and spoiled bag replacement

#### Standard assignment

- Operator issues an assigned quantity of empty outer bags to each bagger.
- Bagger packs sachets into those bags.
- At the end of the shift, the operator counts unused bags and records the bagger's actual output.

#### Spoiled bag exchange

1. Bagger takes any spoiled outer bag to the operator.
2. Operator receives the spoiled bag and records the waste.
3. Operator issues a new outer bag as a one-for-one replacement.
4. Bagger resumes production.

**Replacement bags do not increase the assigned production target.** They increase the amount of packaging consumed. The operator is responsible for recording and counting waste, not the bagger.

At the end of the day, the operator counts the total wasted outer bags and records the daily waste total. Individual exchange records, if captured, must be reconciled to that total rather than added to it a second time.

#### Formulas

- Bagger output = Assigned bags − Unused assigned bags returned
- Packaging consumed = Finished bags produced + Spoiled outer bags
- Physical bags supplied to bagger = Assigned bags + Replacement bags

These formulas assume one-for-one replacement of spoiled bags and no other unresolved losses. Actual physical shortages must be investigated, not silently treated as production.

#### Example — Kofi

| Description | Bags |
|---|---:|
| Assigned | 500 |
| Spoiled and surrendered | 5 |
| Replacement bags received | 5 |
| Total physically supplied | 505 |
| Unused returned | 50 |
| Actual finished water bags | 450 |
| Total packaging consumed | 455 |

The physical accountability is **505 = 450 + 5 + 50**.

#### Example daily production register

| Bagger | Assigned bags | Unused assigned bags returned | Finished bags |
|---|---:|---:|---:|
| Kofi | 500 | 50 | 450 |
| Isaac | 500 | 0 | 500 |
| Other baggers (combined example) | 3,700 | 150 | 3,550 |
| **Total** | **4,700** | **200** | **4,500** |

The 200 unused bags from bagger assignments are only part of the operator's final unused balance. The operator also retains unallocated packaging from the daily issue.

### 5. Sales, payment and loading

#### Route A — Cashier available

1. Driver visits the cashier.
2. Cashier receives payment and issues an invoice.
3. Driver presents invoice to loader.
4. Loader verifies the invoice and records the actual quantity of water loaded.
5. The loading transaction is linked to the invoice.
6. Finished goods stock is reduced by the quantity actually loaded.

#### Route B — Cashier unavailable

1. Driver pays the available security officer.
2. Driver proceeds to loading without an invoice.
3. Loader records the actual quantity loaded using the **Without invoice** option.
4. Finished goods stock is still reduced by the quantity actually loaded.
5. System flags the loading record as **Pending invoice** and reminds the cashier.
6. When the cashier becomes available, security hands over the payment.
7. Cashier verifies the payment and issues an invoice linked to the original loading record.
8. Pending invoice status is resolved without creating a duplicate loading transaction or deducting stock again.

#### Recommended loading record fields

- Business date and loading time
- Driver or customer
- Vehicle registration, if applicable
- Actual quantity loaded (finished water bags)
- Loader
- Loading option: With invoice / Without invoice
- Invoice reference, when available
- Payment amount and payment reference, when captured
- Payment recipient (cashier or security)
- Invoice status
- Payment verification status
- Notes

Invoice status and payment verification status should remain independent. A missing invoice does not mean payment was not received.

### 6. End-of-day packaging reconciliation

1. Operator records the final output of each bagger for the day.
2. Operator totals daily finished production.
3. Operator physically counts all wasted outer bags and records total waste.
4. System calculates the expected unused bags to return.
5. Operator counts and returns all unused bags, including unallocated bags and bags returned by baggers.
6. Cashier counts and confirms the quantity actually returned.
7. System calculates shortage or surplus.

#### Formulas

- Total production = Sum of all bagger finished outputs
- Expected unused return = Total outer bags issued by cashier − Total production − Total packaging waste
- Return variance = Actual unused bags returned − Expected unused return
- Total outer packaging consumption = Finished production + Packaging waste

A negative variance is a shortage; a positive variance is a surplus. Zero means the packaging account is fully reconciled.

#### Worked example

| Description | Bags |
|---|---:|
| Total empty outer bags issued | 5,000 |
| Total finished water produced | 4,500 |
| Total wasted outer bags | 80 |
| Total packaging consumed | 4,580 |
| Expected return | 420 |
| Actual unused return | 420 |
| Discrepancy | 0 |

**Core rule: 5,000 = 4,500 + 80 + 420.**

For the bagger register example, 4,700 bags were assigned, 80 used as replacements, and 220 remained unallocated. At day-end, the 220 unallocated bags plus 200 unused bags returned by baggers total 420 bags available for return.

### 7. End-of-day finished goods reconciliation

Packaging reconciliation is separate from finished water inventory reconciliation.

Track the opening balance, finished bags produced, actual bags loaded under both loading options, and remaining finished goods on the floor.

#### Formulas

- Total loaded = Loaded with invoices + Loaded without invoices
- Expected closing stock = Opening stock + Production − Total loaded
- Floor variance = Actual physical floor count − Expected closing stock

If the factory separately records finished water losses, returns, or other stock adjustments, include those in expected closing stock with the correct sign. Packaging waste must not be deducted again from finished water stock.

#### Worked example

| Description | Finished bags |
|---|---:|
| Opening stock from previous day | 500 |
| Produced today | 4,500 |
| Total available | 5,000 |
| Loaded with invoices | 3,500 |
| Loaded without invoices | 500 |
| Total loaded | 4,000 |
| Expected remaining on floor | 1,000 |
| Physical floor count (example) | 1,000 |
| Stock variance | 0 |

The verified closing balance becomes the next day's opening balance, subject to any approved stock adjustments.

### 8. Daily closing report

| Metric | Example |
|---|---:|
| Film rolls issued | 10 |
| Outer bags issued | 5,000 |
| Finished water produced | 4,500 |
| Packaging waste | 80 |
| Outer packaging consumed | 4,580 |
| Expected unused return | 420 |
| Actual unused return | 420 |
| Packaging discrepancy | 0 |
| Opening finished stock | 500 |
| Loaded with invoices | 3,500 |
| Loaded without invoices | 500 |
| Total loaded | 4,000 |
| Expected closing stock | 1,000 |
| Actual floor stock | 1,000 |
| Finished stock discrepancy | 0 |

In addition, report:

- Individual bagger production outputs.
- Each outstanding loading transaction awaiting an invoice.
- Payments received by security and their handover/verification status.
- Packaging shortages or surpluses.
- Finished goods stock shortages or surpluses.

### 9. Suggested DEKA ERP module structure

| Module section | Purpose |
|---|---|
| Material issuance | Cashier issues and operator receives production materials. |
| Bagger allocations | Assigned outer bags per bagger and shift. |
| Production records | Daily individual outputs and total finished production. |
| Waste and replacements | Operator-owned spoiled bag records and replacement handling. |
| Material reconciliation | Daily outer bag issue, production, waste, expected return, confirmed return, and variance. |
| Sales and invoicing | Customer payment and invoice records. |
| Loading/dispatch | Actual bags loaded with or without invoices. |
| Pending invoices | Follow-up queue for loading records without invoices. |
| Security payment handover | Recommended record of payments collected by security and verified by cashier. |
| Finished stock reconciliation | Opening balances, production, dispatch, closing counts, and variances. |
| Reports | Daily production and loading reports, packaging waste, unreconciled transactions, and inventory balances. |

#### Suggested records

- Daily production session / business day
- Material issue and material return
- Bagger allocation and production output
- Operator waste record (and optional replacement exchange events)
- Finished goods stock movement
- Invoice and payment
- Loading record
- Security payment collection and handover
- Daily packaging reconciliation
- Daily finished goods reconciliation

### 10. Business rules and recommended controls

#### Confirmed operating rules

1. Cashiers issue film rolls and outer packaging bags to operators.
2. Operators install film rolls and distribute outer bags to baggers.
3. Bagger output is derived from assigned bags minus unused assigned bags.
4. Spoiled bags are surrendered to the operator and exchanged one-for-one.
5. The operator records and counts daily packaging waste.
6. Replacement bags do not change the assigned bagger production target.
7. Operator records daily output and waste, then returns unused outer bags to the cashier.
8. Drivers normally pay the cashier and obtain invoices.
9. Security can collect payment when the cashier is absent.
10. Loaders record actual loaded quantities regardless of invoice availability.
11. Loading without an invoice triggers a reminder to the cashier.
12. Daily reporting includes production, loaded quantities, and remaining finished stock.

#### Proposed implementation controls

- Use separate stock units for film rolls, empty outer bags, and finished water bags.
- Count each finished goods movement once: production adds stock and dispatch deducts stock.
- If production is recorded during the day, end-of-day approval must reconcile existing entries rather than post the same quantity twice.
- Link later invoices to existing loading records, without duplicate stock or payment postings.
- Track invoice and payment status independently and reconcile security payment handovers.
- Prevent waste double-counting when individual replacement records and the daily operator waste count coexist.
- Validate non-negative whole-number bag quantities; flag discrepancies instead of forcing a balanced result.
- Preserve timestamps, responsible users, and a history of corrections.
- Keep unresolved issues visible across business days rather than silently discarding them at closing.
- Restrict data entry and approvals by role.

### 11. Acceptance scenarios

| Scenario | Expected result |
|---|---|
| Bagger receives 500 bags, returns 50 unused | Output equals 450 finished bags. |
| Same bagger exchanges 5 spoiled bags | Output remains 450; packaging consumption is 455. |
| Cashier issues 5,000; output 4,500; waste 80 | Expected unused return equals 420 outer bags. |
| Cashier confirms only 410 returned | Packaging shortage equals 10 bags. |
| Driver loads 100 bags with invoice | Finished stock decreases by 100, linked to invoice. |
| Driver loads 100 bags without invoice | Finished stock decreases by 100; pending invoice appears. |
| Cashier later issues invoice for that load | Existing loading is linked; no second reduction in stock. |
| Opening stock 500; production 4,500; loading 4,000 | Expected closing floor stock equals 1,000 bags. |

### 12. Items for later confirmation

These are outside the validated outer-bag workflow and should be agreed before implementation:

- Film-roll consumption, partial rolls, and roll returns.
- Whether additional non-replacement bag allocations may be made during a shift.
- How finished production is recorded before daily closing when loading takes place concurrently.
- Handling other finished-water losses, returns, or stock adjustments.
- How multiple operators/shifts hand over materials and production records.
- Detailed cashier/security cash handover, approval and correction permissions.

---

**Design principle:** Every outer bag issued must be accounted for as finished output, packaging waste or unused return. Every finished water bag and every loading transaction must also be accounted for independently.
