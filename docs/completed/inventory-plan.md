# Inventory — Improvement Plan (Odoo / ERPNext comparison)

**Completed 2026-12-03** (user: "complete dashboard and inventory at
once"). I1 to I8, I10 and I11, FIFO and the company logo on the stock
prints are in production (v1.18.21 to v1.18.34).
- I9 (quality checks) and I12 were never started. They wait until a client
  asks.
- **HiTrace stays periodic** (user, 2026-12-03). HiTrace is an IT service
  company that sells goods rarely and wants its records to match as they
  are. It has no cost prices to enter, and its stock valuation is not
  switched on. Do not propose the switch again unless HiTrace asks.

Was planned #4. *Supersedes the "in progress" status below.*

Status: **in progress (2026-11-30).** *Superseded:* "decisions accepted (user,
2026-11-11); not started", and owned by another developer from 2026-11-13.
Inventory came back to this branch on 2026-11-30 (user). The user asked what Inventory
can adapt from Odoo or Frappe/ERPNext. Most customers come from another ERP
(see `docs/planned/06-logistics-plan.md` §6a), so gaps they notice first come first.

Read `AGENTS.md` first. Inventory is shared, high-traffic code: every change
needs InventoryFeature, AccountFeature and the Sales/Purchases suites green.

---

## 1. What DEKA Inventory already has (keep)

Inventory is modelled on Odoo and is already broad:

| Area | DEKA has |
| --- | --- |
| Structure | Warehouses, locations (with types and sub-locations), storage categories and capacities, routes and rules, putaway rules, per-company location provisioning |
| Operations | Receipts, deliveries, internal transfers, dropship, operation types, 1/2/3-step reception and delivery, backorders, scrap |
| Traceability | Lots and serials (`ProductTracking`), packages, package types and levels, packagings, expiration time on products |
| Planning | Reorder points (`OrderPoint`), replenishment screen, procurement groups, push/pull rules, make-to-order |
| Counting | Counted quantity and difference on stock quantities (`counted_quantity`, `inventory_diff_quantity`) — a physical count exists |
| Reporting | Moves analysis and stock quantities (Reporting cluster) |
| API | v1 API for products, lots, quantities, operations |
| Barcode | Separate barcode app |

## 1a. Progress (2026-12-02)

| Item | State |
| --- | --- |
| TRACE365: Goods received from the purchase order | Shipped v1.18.4; per-company default v1.18.6 |
| TRACE365: stock, cost and reorder minimum under Track inventory | Shipped v1.18.4; cost shown and create path tested v1.18.6 |
| TRACE365: purchase orders in one list | Shipped v1.18.4 |
| I3 dashboard | **Done 2026-12-01:** late and backorder figures on the Overview, late deliveries and receipts in Needs attention; one rule (`Operation::late()`, `openBackorders()`) for cards, lists and Overview. |
| I4 stock reports | **Done 2026-12-01:** Stock by warehouse, Stock ageing, Slow movers, Stock forecast in Inventory › Reporting, each with its own page permission, filters and export (`Inventory\Services\StockReports`). Valuation at historical cost waits for I1. Upstream #1654 still to review. |
| I1 stock valuation | **Mostly done (2026-12-02, v1.18.22 to v1.18.29):** average cost, layers and journal entries for receipts, deliveries, returns, counts and scrap; per-company switch (TRACE365 switched, opening dated 4 June); goods invoices always make their delivery; bills without an order receive their goods; bill price differences into stock value; bill shows its purchase order; Stock value report; gross margin on Sales by product. FIFO per product category (2026-12-02, §6.7, unreleased). Left: HiTrace switch (needs cost prices on 19 of 20 goods) |
| I2 landed costs | **Built 2026-12-02** (user decisions: entered from the supplier bill; shared by value; every shipment, i.e. purchase order, carries its own freight, duty and clearing). "Add to stock cost" on a posted bill, `Purchase\Services\LandedCosts`; reversed when the bill is reset or cancelled. Second slice (same day, user after the industry comparison): from an expense too (duty paid without a bill), split by value, quantity, weight or equally per charge (last method per charge product remembered), and a "Landed cost" tab on the purchase order with cost per unit. Not built: estimated landed cost before the bill (user left it out) |
| I7 lot dates | **Built 2026-12-02** (user decisions: earliest expiry first always for products with expiry dates; expired lots skipped when reserving, a named lot still allowed; Needs attention plus Expiring soon / Expired views). Lot dates from the product days (`Lot::fillExpiryDates()`), FEFO in `ProductQuantity`, expiry columns and section on lots |
| Shipped 2026-12-03 | *Supersedes the "not shipped" and "in progress" wording in the rows below:* I8 material requests, I6 batch picking, I10 prints and I11 lot/serial import are in production since v1.18.33. The company logo on the pick list and delivery slip follows in v1.18.34 through `PrintedDocument::logo()`, the same reader as every other print. Still open: I9 and I12, which wait until a client asks, and HiTrace's valuation switch |
| I10 prints | **Built 2026-12-03** (§8), on `feature/inventory-i10-prints`, not shipped. The pick list shows the shelf, the lot or serial and the expiry, in shelf order. The delivery slip shows the delivered lot and expiry when lots are already shown on the slip, and never an internal shelf. One method: `OperationPrintLines::rows()` |
| I5, I8, I6, I9 to I12 | Not started; order per INV-D1 (I7 was due before I1; I1 went first on TRACE365's need). *Assigned 2026-12-02 (user: "complete the inventory plan and the dashboard plan at once"; I9 and I12 left until a client asks):* I5 count sessions and I11 lot/serial import by Claude (main checkout); I10 prints moved 2026-12-03 to `feature/inventory-i10-prints` and are built (§8); I8 material requests and I6 batch picking by a second agent (worktree `feature/inventory-i8-i6`, test database `aureuserp_testing_wp22`); dashboards by a third (`feature/dashboards-db5-db7`, `aureuserp_testing_wp21`). Each ships as a hotfix when green |
| I5, I8, I6, I9 to I12 | I11 lot/serial import built 2026-12-03 on `feature/inventory-i11-lot-import`; 7 focused Pest tests passed with 24 assertions on `aureuserp_testing_wp24` (7 `.env` bootstrap warnings). I5, I8, I6 and I10 remain in progress on parallel worktrees; I9 and I12 remain deferred until a client asks. Each ships as a hotfix when green |
| I5, I8, I6, I9 to I12 | Not started; order per INV-D1 (I7 was due before I1; I1 went first on TRACE365's need). *Assigned 2026-12-02 (user: "complete the inventory plan and the dashboard plan at once"; I9 and I12 left until a client asks):* I5 count sessions, I10 prints and I11 lot/serial import by Claude (main checkout); I8 material requests and I6 batch picking by a second agent (worktree `feature/inventory-i8-i6`, test database `aureuserp_testing_wp22`); dashboards by a third (`feature/dashboards-db5-db7`, `aureuserp_testing_wp21`). Each ships as a hotfix when green. *Reassigned 2026-12-03 (user):* I10 prints to an agent (worktree `../dekaerp-prints`, branch `feature/inventory-i10-prints`, `aureuserp_testing_wp23`) and I11 lot/serial import to another (worktree `../dekaerp-lotimport`, branch `feature/inventory-i11-lot-import`, `aureuserp_testing_wp24`); Claude reviews, merges and ships |
| I5 decisions (user, 2026-12-02) | **I5-D1** a numbered count document (CNT/<year>/<5 digits> per company) for a warehouse or location: lines filled from stock, a counter per count, a printable count sheet, submit, then apply all differences at once; history kept. **I5-D2** ABC class worked out monthly from the last 12 months' delivered value (A top 80 %, B next 15 %, C rest), count frequency per class per company (defaults A 30, B 90, C 365 days), a manager may override a product's class. **I5-D3** applying differences needs its own permission ("Apply stock count"), separate from counting |
| I5, I9 to I12 | Not started on this branch. I5 count sessions, I10 prints and I11 lot import are another agent's package. I9 and I12 wait until a client asks |
| I8 material requests | **Built 2026-12-02** (§7). Approval is a separate permission and a person may approve their own request. On hand becomes an internal transfer; the shortfall becomes one draft purchase order when Purchases is available |
| I6 batch picking | **Built 2026-12-02** (§7). One warehouse, ready deliveries, any customers. Validating uses `TransferWorkflow`. No trip. Logistics reads `PickBatch::deliveries()` |

*Superseded 2026-12-02:* the product form's "value at cost" used to be
quantity times the cost field, with no layers. I1 now keeps layers and
journal entries for companies that record stock value as goods move.

## 2. Gaps against Odoo Inventory and ERPNext Stock

From knowledge of Odoo 17–19 Inventory and ERPNext v15 Stock, not re-read
this session; verify specifics before building.

| # | Odoo / ERPNext has | DEKA today | Value to customers | Size |
| --- | --- | --- | --- | --- |
| I1 | **Stock valuation**: FIFO or average cost per product category; valuation layers; automatic journal entries on receipt and delivery (Odoo); moving average / FIFO with a Stock Ledger and stock-in-hand account (ERPNext) | No valuation layers, no inventory value, no stock journal entries | Highest: finance cannot see stock value or cost of goods sold; customers from both ERPs expect it | Large |
| I2 | **Landed costs**: freight, duty and clearing added to item cost (Odoo Landed Costs, ERPNext Landed Cost Voucher) | None | High for importers (Ghana, Zambia, Congo); links to Logistics expenses | Medium (needs I1) |
| I3 | **Inventory dashboard**: operation cards (to receive, to deliver, late, backorders) | No dashboard or widgets in Inventory | High; also a section on the combined Overview | Small |
| I4 | **Stock reports**: stock ageing, valuation, forecasted / projected quantity, stock balance per warehouse, slow movers | Only moves and quantities | High | Medium (ageing/forecast small; valuation needs I1) |
| I5 | **Physical count workflow**: count sheets per location, assign counters, apply all differences at once, scheduled cycle counts by ABC class (Odoo); Stock Reconciliation (ERPNext) | Counted quantity per line, no count session or schedule | Medium-high | Medium |
| I6 | **Batch / wave picking**: group deliveries into one picking round | **Built 2026-12-02** on `feature/inventory-i8-i6`: one warehouse, reserved deliveries, any customers, one pick list. Validating uses `TransferWorkflow`. Not a trip (no vehicle or dock). Logistics reads `PickBatch::deliveries()` | Medium (warehouses with many small orders); overlaps Logistics WP-17 trip from several deliveries | Medium |
| I7 | **Lot dates**: best-before, removal and alert dates per lot, FEFO removal strategy, expiry alerts | Expiration time on product only | High for food, pharma, agro clients | Small-medium |
| I8 | **Material request** (ERPNext): internal request for stock that becomes a transfer or purchase | **Built 2026-12-02** on `feature/inventory-i8-i6`: approve permission, own request allowed, stock becomes an internal transfer, the shortfall a draft purchase order when Purchases is available. Reorder rules are unchanged | Medium; common for clients from ERPNext | Medium |
| I9 | **Quality checks** on receipt (Odoo Quality, ERPNext Quality Inspection) | None | Medium; optional per company | Medium |
| I10 | **Pick list / delivery slip PDF** with lots and locations | **Built 2026-12-03** on `feature/inventory-i10-prints` (§8). Existing prints extended: shelf, lot or serial and expiry on the pick list; delivered lot and expiry on the delivery slip; no internal shelf on the customer slip | Medium | Small |
| I11 | **Serial/batch import** at receipt (paste or file) | Check | Medium | Small |
| I12 | **Consignment / customer-owned stock** (Odoo owner on quants) | None | Low | Medium |

### I11 design before implementation (2026-12-03)

On an open receipt's View page, add an **Import lot/serial numbers** header
action. The action selects one tracked product move on that receipt, then
accepts either pasted rows or a CSV/XLS/XLSX file, plus a downloadable example
file. One shared column definition drives parsing and the template: `Number`,
`Quantity`, `Expiration date`. A number alone is valid; quantity defaults to 1
for serials and to 1 for lots. Lot quantities may be fractional where the
product UOM permits it. A typed supplier expiration date is passed through the
existing `Lot::fillExpiryDates()` path; if omitted, I7 derives dates from the
product settings. For serials, every row represents exactly one unit.

Paste accepts one number per line with optional quantity and date separated
by a tab or comma. Files use the same headings and columns. Cap both paths at
500 non-empty rows and 2 MiB per upload; determine file type from content,
read uploads from private temporary storage, and remove the temporary copy
after parsing. Escape row values in feedback, refuse spreadsheet formula
triggers, and validate the complete batch before any write. A refusal names
the receipt line and row; a valid batch writes all its move lines and lots in
one transaction or writes nothing. It never completes/validates the receipt.

Imports append to the line's existing tracking rows. Over-receipt quantities
are allowed, matching the existing ability to receive more than ordered, and
the success result reports how far the imported and recorded total exceeds
the receipt line quantity. Existing lot names for
the same product and company are reused. A duplicate serial in the pasted or
uploaded batch, or a serial already present in company stock, is refused.
Untracked products, completed/cancelled receipts and cross-company receipts
are refused by the service as well as the UI. The action is hidden when the
receipt is not editable; the service repeats company membership, Inventory
entitlement and receipt update permission checks.

**Decisions (user, 2026-12-03):** over-receipt is allowed and clearly
indicated in the result; imports append and preserve existing numbers.

### I11 status (2026-12-03)

Built on `feature/inventory-i11-lot-import`; no schema change. The receipt
view provides paste and CSV/XLS/XLSX import plus downloadable templates in all
seven locales. Imports append, preserve existing numbered rows, allow and
report over-receipt, honor supplier expiry dates and the I7 defaults, and
leave the receipt open. Seven focused Pest tests passed with 24 assertions
and no failures on `aureuserp_testing_wp24` (1,336.59 seconds); they emitted
seven warnings from the existing test bootstrap trying to read this worktree's
absent `.env`. Sail PHP 8.4 syntax checks passed on all 14 changed locale
files. The UI was reviewed in code but not browser-tested.

## 3. Recommended order

1. **I3** dashboard (small, visible) and **I4** ageing and forecast reports.
2. **I7** lot dates with FEFO and expiry alerts.
3. **I1** stock valuation, then **I2** landed costs: the largest and most
   valuable; needs Accounting design decisions (accounts per category,
   real-time vs periodic) and the `display_type` / journal rules in
   AGENTS.md.
4. **I5** count sessions and cycle counts.
5. **I8** material requests, **I6** batch picking. **Built 2026-12-02**
   on `feature/inventory-i8-i6` (§7). Not a trip; Logistics WP-17 still
   owns shipments and trips and reads `PickBatch::deliveries()`.
6. **I9** quality, **I10–I12** as clients ask.
5. **I8** material requests, **I6** batch picking (coordinate with
   Logistics WP-17).
6. **I9** quality, **I11–I12** as clients ask. **I10** prints are built
   on `feature/inventory-i10-prints` (§8), not shipped.

## 4. Rules any package must keep

- Per-company: every new row stamps the record's company
  (`InheritsParentCompany` from its parent), read parents scope-free.
- Module switch (`PluginEntitlement` for `inventories`) on pages, widgets,
  policies, API and services.
- A dashboard section on the combined Overview goes through
  `OverviewRegistry`; mobile rules from 2026-11-11 apply (two stats per row,
  lists hidden on phones).
- Valuation entries follow the AGENTS.md `Move` rules (explicit
  `display_type`, never count balancing lines as yours).

## 5. Decisions needed (user)

| ID | Question | Answer (user, 2026-11-11: recommendations accepted) |
| --- | --- | --- |
| INV-D1 | Order above? | **Accepted:** Yes: I3/I4, I7, I1/I2, I5, I8/I6, then the rest |
| INV-D2 | Valuation method default | **Accepted:** Average cost (AVCO) per category, FIFO selectable; matches both Odoo and ERPNext defaults for most SMEs |
| INV-D3 | Valuation entries | **Accepted:** Real-time (automatic journal entries) per company setting, periodic as the alternative |
| INV-D4 | Quality checks | **Accepted:** Later, as an optional module |
| INV-D5 | Material requests in Inventory or Purchases? | **Accepted:** Inventory (internal request), converting to transfer or RFQ |

## 6. I1 stock valuation: design (draft for approval, 2026-12-01)

**Why now (user, 2026-12-01):** goods bought for resale are expensed when the
bill is entered and never become stock value, so profit is wrong in any month
where stock grows or shrinks (buy 10,000, sell goods costing 4,000 for 6,000:
DEKA shows a 4,000 loss; the true result is a 2,000 profit with 6,000 of
stock). The user chose perpetual valuation, designed before it is built,
with guard rails shipped first (see `docs/change-log.md`, 2026-12-01).

### 6.1 Postings (standard perpetual, Odoo "automated" / ERPNext)

| Event | Debit | Credit | Amount |
| --- | --- | --- | --- |
| Goods received (receipt done) | Stock Valuation | Stock Interim (Received) | qty × unit cost (PO price) |
| Supplier bill posted for those goods | Stock Interim (Received) | Accounts payable | bill line |
| Price difference bill vs receipt | Price difference account (or stock, if still on hand) | Stock Interim (Received) | difference |
| Goods delivered (delivery done) | Cost of Goods Sold | Stock Valuation | qty × current average cost |
| Customer return / vendor return | reverse of the above at the original cost | | |
| Stock count adjustment | Stock Valuation / Inventory loss | the other | difference × average cost |
| Scrap | Scrap/loss expense | Stock Valuation | qty × average cost |

The accounts already exist in every company's chart (Stock Valuation, Stock
Interim Received/Delivered, Cost of Goods Sold). Category fields choose them;
company defaults fill the gaps.

### 6.2 Rules

- **Per company switch** (INV-D3): `automated` or `periodic`, default
  periodic for existing companies until their opening stock is valued; new
  companies with Inventory start automated.
- **Cost method** (INV-D2): AVCO per category by default, FIFO selectable.
  A valuation layer row per incoming move (qty, unit cost, remaining qty);
  outgoing moves consume layers (FIFO) or the running average (AVCO).
- **Goods lines on a bill** in an automated company post to Stock Interim
  (Received), not to an expense account, so the cost is not counted twice.
- **Never reprice the past:** layers and their journal entries are
  immutable; corrections are new entries. PeriodLock applies.
- **One builder** for valuation entries (`Account\Services\...` style, like
  `ExpenseEntry`), explicit `display_type`, record's company, scope-free
  parent reads (AGENTS.md rules).
- **Landed costs (I2)** later add to layer unit cost.

### 6.3 Opening balance per company

Value current on-hand quantities at product cost price, after the company
confirms or corrects costs on a review screen; post one opening entry
(Debit Stock Valuation, Credit an opening-balance equity account) dated on
the switch day; then switch the company to automated. Read-only production
inventory first (products, quantities, costs per company).

### 6.4 Rollout

1. Production inventory (read-only) and this design approved.
2. Layers + AVCO, receipts and deliveries, behind the company switch, tested
   on a production-shaped copy.
3. Bills via Stock Interim, price differences, returns, scrap, counts.
4. Opening-balance screen; switch TRACE365 and HiTrace with them present.
5. Reports: stock value at date (I4), gross margin by product.

### 6.5 Decisions (user, 2026-12-01)

- **Price difference goes into stock value** while the goods are on hand
  (the layer's unit cost is corrected); only the part already sold goes to
  Cost of Goods Sold. No separate price-difference account.
- **TRACE365 switches first**, HiTrace after it has run clean.
- Design approved as written above ("into stock value, TRACE365 first,
  continue").

### 6.6 Build decisions (agent, recommended options, user away 2026-12-01: "make recommended decisions")

| ID | Decision | Why |
| --- | --- | --- |
| I1-D1 | Average cost (AVCO) only in the first slice; FIFO later (INV-D2 keeps it selectable) | SMB default in Odoo and ERPNext; one method to prove first |
| I1-D2 | Per-company switch in Inventory's own `inventories_company_settings` (`periodic` / `perpetual`, `perpetual_since`), absent row = periodic | Never in CompanyAwareSettingsRepository (default-company fallback would switch every company) |
| I1-D3 | The three accounts (Stock Valuation, Stock Interim (Received), Cost of Goods Sold) are stored as ids on that row, chosen when switching, defaulted from the chart | Codes are recoded per country (ChartLocalizer); names and codes are not a safe lookup at posting time |
| I1-D4 | Valuation entries go to a per-company general journal "Inventory Valuation" (code STJ), created on switch | Accountants can read and reconcile stock movements apart from manual entries (Odoo practice) |
| I1-D5 | Receipt cost = the move's `price_unit` (purchase price in company currency), else the product's cost; product `cost` is updated to the new average on every valued receipt | Reports already value stock at `cost`; keeping it equal to the average keeps them right |
| I1-D6 | Deliveries, scrap and count differences are valued at the current average; count differences and scrap post against Cost of Goods Sold | Standard SMB treatment of shrinkage; no extra account to configure |
| I1-D7 | Only moves completed after `perpetual_since` are valued; the opening entry (6.3) values on-hand stock at that moment | Never reprice the past |
| I1-D8 | First production company: TRACE365 (4 goods, all costed, 2,725 at cost on 2026-12-01). HiTrace needs costs on 19 of 20 goods first | Read-only production check, 2026-12-01 |
| I1-D9 | A vendor bill for stocked goods without a purchase order, in a perpetual company, makes a confirmed purchase order on confirm and receives it when the company's "Goods received" default is on; no approval step; line price net of discount (2026-12-02) | Otherwise the goods never reach stock value and Stock Interim keeps the bill's amount for ever; mirrors the customer-invoice order rule |
| I1-D11 | Gross margin on Sales by product (§6.4 step 5): a row's cost is the ordered quantity × the unit cost its deliveries were booked at (delivery and customer-return layers of the order's company, net), else the product's current cost price; invoice lines without an order use the cost price; a line without a product has no cost and is left out of the margin totals (2026-12-02) | The booked cost matches Cost of Goods Sold in the ledger; sales before a company switched, and periodic companies, have no layers, so the cost price is the only figure there is |
| I1-D10 | Bill price differences (§6.5) are recomputed per purchase order line from the records: matched = min(received, billed) quantity; difference = matched × (bill price − receipt cost) in company currency, minus what is already recorded. Units still on hand (min(on hand, matched)) correct stock value and the average cost; the rest goes to Cost of Goods Sold. One `price_difference` layer (no quantity) and one three-line entry against Stock Interim per correction. Runs on bill post, cancel and reset, and on a receipt completed after its bill. Only bill lines booked to Stock Interim count (2026-12-02) | Running it again never posts twice, a reset bill takes its correction back, and a currency rate difference between receipt and bill is cleared too. With average cost the goods of one receipt cannot be told apart, so "still on hand" is the product's stock, capped at the matched quantity |

### 6.7 FIFO costing (INV-D2, user decisions 2026-12-02)

User: "continue with FIFO costing next"; answers: per product category,
may be changed while there is stock, goods out with no batch left at the
last cost and corrected on the next receipt, built generally (no client
switches yet; TRACE365 stays on average cost).

| ID | Decision | Why |
| --- | --- | --- |
| FIFO-D1 | `products_categories.cost_method` (`average`, `fifo`, null = follow the parent). No company setting: the company's root category decides for the company; nothing set anywhere = average | Odoo's place for it; categories are per company already; no second setting to keep in step |
| FIFO-D2 | A FIFO batch is an incoming layer with `remaining_quantity` / `remaining_value`; outgoing moves take from the oldest open batches. Only those two columns change after creation; quantity, unit cost and value stay immutable | The standard way (Odoo); the ledger figures still never change |
| FIFO-D3 | Changing a category to FIFO while there is stock: before the next movement a `fifo_start` layer (no quantity, no value, no entry) holds the stock on hand as one batch at its average cost; batches from an earlier FIFO period are closed | User: may change with stock; nothing in the past is revalued |
| FIFO-D4 | Goods out with no batch left: booked at the last batch's cost (else the product's cost) and kept as a negative remainder; the next batch covers it and a `cost_correction` layer moves the difference between stock value and Cost of Goods Sold | User: last cost, corrected on next receipt (Odoo) |
| FIFO-D5 | A customer return comes back at the cost its delivery went out at; other incoming movements without a purchase price at the current average | Undoes that sale's cost exactly |
| FIFO-D6 | Price differences and landed costs under FIFO go to the order line's / shipment's own open batches (in proportion to what is left of each); only what is gone from those batches is Cost of Goods Sold. Landed costs keep one layer per batch with the per-unit uplift as its unit cost, so a reversal takes back only what the batch still holds | With FIFO the goods of one receipt can be told apart, so "still in stock" is exact |
| FIFO-D7 | The product's cost price under FIFO is the open batches' value ÷ quantity | Reports that value stock at cost stay equal to the ledger |
## 7. I8 material requests and I6 batch picking (built, 2026-12-02)

Branch `feature/inventory-i8-i6`, worktree `dekaerp-requests`, test database
`aureuserp_testing_wp22`. INV-D5 already placed material requests in
Inventory. The five decisions below were accepted the same day (the
recommended option in each row) and this section is what was built. It is
not in production until the branch is merged and shipped.

Logistics WP-17 (gap G4) builds a shipment from one inventory delivery and a
trip from several. A pick batch is a warehouse walk, not a trip. This package
does not add a vehicle, a dock, a stop or a trip. Logistics reads a batch's
deliveries; it does not share a table with them.

### 7.1 I8 — material request

Someone asks for stock for a place. An approver turns what is on hand into
an internal transfer and, when the company has Purchases, what is short into
a purchase request (a draft purchase order, the RFQ). Reorder rules stay as
they are: they list a product, they do not raise this request.

**Tables** (company-scoped; child rows use `InheritsParentCompany`):

`inventories_material_requests`

| Column | Notes |
| --- | --- |
| `company_id` | The request's company. Stamped on create. Never taken from the session on a later save |
| `name` | `MR/<year>/<5 digits>`, per company. `SequenceService::ensure('inventories.material_request', $companyId)` before `next()`. Not fillable |
| `state` | `draft`, `submitted`, `fulfilled`, `refused`, `cancelled` |
| `warehouse_id` | Where the goods should come from. Must be that company's warehouse |
| `location_id` | Where they should arrive: an internal location of that company, not the same as the warehouse's stock location |
| `needed_on` | Optional date |
| `note` | Optional. Shown escaped |
| `requested_by` | The user who submitted it |
| `decided_by`, `decided_at` | Who approved or refused, and when |
| `refusal_reason` | Required to refuse. Not fillable from the form payload; set by the service |
| `operation_id` | The internal transfer this request produced, if any |
| `purchase_order_id` | The draft purchase order, if any. Nullable bigint, **no foreign key**: Purchases is optional (same guard as `purchases_order_operations`, which is created only when `purchases_orders` exists). Written only when Purchases is installed and granted to this company |

`inventories_material_request_lines`

| Column | Notes |
| --- | --- |
| `material_request_id` | Parent. Company copied from it |
| `product_id`, `uom_id` | The company's product (or a shared one) and its unit |
| `quantity` | Asked for. Positive |
| `transfer_quantity`, `purchase_quantity` | Filled when the request is fulfilled, from stock on hand at that moment |
| `description` | Optional line note, escaped |

**Statuses**

| State | Meaning | Who moves it |
| --- | --- | --- |
| Draft | Being written. Lines editable | Requester (create / update) |
| Submitted | Waiting for a decision. Lines locked | Requester submits. They can cancel it back |
| Fulfilled | The transfer and/or the RFQ exist. History | Approver. One action, inside one transaction |
| Refused | Will not be filled. Reason kept | Approver |
| Cancelled | Withdrawn before it was fulfilled | Requester, or approver |

A fulfilled or refused request is not edited and not deleted. Cancelling does
not cancel the transfer or the purchase order: those are their own documents
once they exist, so a fulfilled request cannot be cancelled.

**Stock split (I8-D2, built).** On hand is the product's quantity in
the source warehouse's internal locations, read through `ProductQuantity`
for that company. For each line, transfer quantity = min(asked, on hand),
purchase quantity = the rest. Lines for the same request become **one**
internal transfer (the warehouse's internal operation type, destination =
`location_id`) and **one** draft purchase order. The purchase order is not
sent and not confirmed: Purchases still confirms it. Its origin is the
request number. The transfer is confirmed and reserved through
`TransferWorkflow`, not a second completion path.

If nothing is on hand, there is no transfer. If nothing is short, there is
no purchase order. If Purchases is not installed, or this company is not
granted it, or the approver may not create a purchase order, the in-stock
part can still be transferred and the shortfall is left on the line with
`purchase_quantity` set and `purchase_order_id` empty. The screen says why
nothing was ordered. Inventory never confirms a purchase.

**Who may do what.** Shield resource permissions, registered in
`inventories/config/filament-shield.php` `resources.manage` (a plugin's
`custom_permissions` list is ignored). The policy repeats
`ChecksInventoryEntitlement`. The service repeats the module check for the
**record's** company, the permission, and that every product, location,
warehouse and (when used) vendor belongs to that company. Another company's
id is refused. `Gate::before` skips policies, so the service is the guard
that still runs.

| Action | Permission |
| --- | --- |
| See the list and a request | `view_any` / `view` `_inventory_material::request` |
| Write a draft and submit it | `create` / `update` |
| Delete a draft | `delete` (draft only) |
| Approve or refuse | `approve_inventory_material::request` |

**Screen.** Inventory › Transfers › Material requests (split resource:
form, infolist, table). List filters: status, warehouse, destination,
requester. Saved views: Draft, Waiting, Fulfilled, Refused. After approval
each line shows how much moved and how much was ordered. Approve asks for
the vendor only when a purchase order can be raised. User text is escaped.

**Accepted 2026-12-02** (the recommended option in each row)

| ID | Question | Decision |
| --- | --- | --- |
| I8-D1 | Does a request need approval, and by whom? | **Yes.** Submitting does not move stock. Fulfilling or refusing needs `approve_inventory_material::request`. A person who holds it may approve their own request, so a one-person warehouse is not blocked |
| I8-D2 | Stock covers only part of the request? | **Split it.** On hand becomes one internal transfer; the shortfall becomes one draft purchase order when Purchases is available and the approver may create one. Otherwise the shortfall stays on the request and is explained |
| I8-D3 | Location, department, or both? | **A stock location.** Warehouse (source) and destination location are required. An optional note can name a department or a person. No link to Employees' departments, so Inventory does not depend on that plugin |

### 7.2 I6 — batch picking

Group several deliveries of one warehouse into one picking round and one
combined pick list. Validating the batch validates each delivery through
`TransferWorkflow::complete()`. There is no second validate.

**Tables**

`inventories_pick_batches`

| Column | Notes |
| --- | --- |
| `company_id` | The batch's company |
| `name` | `PICK/<year>/<5 digits>`, per company. `SequenceService::ensure('inventories.pick_batch', $companyId)` before `next()`. Not fillable |
| `state` | `draft`, `in_progress`, `done`, `cancelled` |
| `warehouse_id` | One warehouse. Every delivery's operation type must belong to it |
| `user_id` | Optional picker |
| `scheduled_at` | Optional |
| `note` | Optional, escaped |

`inventories_pick_batch_operations`

| Column | Notes |
| --- | --- |
| `pick_batch_id`, `operation_id` | The delivery. Company copied from the batch |
| `open_operation_id` | Set to the delivery while the batch is open. Unique, so a delivery is in one open batch. Cleared with a query update when the batch is done or cancelled, so the membership hook does not put it back |

**Who may join.** An outgoing delivery (`OperationType::OUTGOING`) of this
company and this warehouse, not done and not cancelled, and not already in
an open batch. Receipts, internal transfers and dropships stay out: this is
a picking round for deliveries. I6-D2, built: only `assigned`
(stock reserved). A confirmed delivery that is still short is refused.

**Statuses**

| State | Meaning |
| --- | --- |
| Draft | Deliveries can be added and removed |
| In progress | Membership locked. The round has started. Deliveries are still validated one by one through the existing workflow |
| Done | Every delivery in the batch is done |
| Cancelled | No delivery was validated by this batch. Membership released |

**Validate.** `PickBatches::validate()` loads each delivery with
`withoutGlobalScopes()`, filtered by the batch's company and the pivot key,
and calls `TransferWorkflow::complete()` on that delivery. One delivery per
transaction. A delivery that cannot be completed (nothing picked, lot or
serial still to enter) is left as it is and named, the same way Goods
received leaves a receipt open. The others complete. The batch stays in
progress until every one of its deliveries is done, then it becomes done.
`OperationDone` still fires, so anything that already listens to a delivery
keeps working. The batch does not copy moves or stock.

**Logistics.** No trip, vehicle or dock column. The read Logistics WP-17
needs is `PickBatch::deliveries()`: scope-free, limited to the batch's
company, moves included. `operations()` stays company-scoped for the form.
A listener reads `deliveries()` by the batch, the way `ShipmentFromOrder`
reads an order. Inventory does not reference Logistics. A delivery may be
in an open pick batch and later on a trip: the two groupings answer
different questions (who walks, who drives) and neither blocks the other.

**Who may do what**

| Action | Permission |
| --- | --- |
| See batches | `view_any` / `view` `_inventory_pick::batch` |
| Build a draft | `create` / `update` |
| Delete a draft | `delete` |
| Start and validate | `validate_inventory_pick::batch` |

Validating also needs to be allowed to validate each of those deliveries
(`update` on the delivery). The service checks both. A batch of another
company is refused even for a super admin, because the service repeats the
company check.

**Screen.** Inventory › Operations › Pick batches (split resource). List
filters: warehouse, status, picker. The view lists the deliveries and a
combined pick list: grouped by product and source location, each row naming
the delivery and its customer. Actions: add deliveries (only eligible ones),
start, validate, cancel. The pick list is shown on the batch and in a print
view on that page. It is not its own Shield page. I10 owns the delivery-slip
PDF; this list is the batch's own so the round can be walked without waiting
for I10.

**Accepted 2026-12-02** (the recommended option in each row)

| ID | Question | Decision |
| --- | --- | --- |
| I6-D1 | May one batch mix customers? | **Yes.** Same warehouse, any customers. The pick list shows which delivery and which customer each quantity is for |
| I6-D2 | Which deliveries count as ready? | **Reserved only** (`assigned`). Short deliveries stay on the deliveries list until stock is reserved |

### 7.3 Shared build rules

- Migrations `2026_12_02_000005` (material requests) and `2026_12_02_000006`
  (pick batches) are registered in `InventoryServiceProvider::hasMigrations()`.
  The other inventory agent is adding `000003` (FIFO) and `000004` (count
  sessions) in the main checkout. This branch does not list those two. Keep
  all four lines when the lists meet. Support `Plugins/MigrationRegistrationTest`
  passed on this branch.
- Both screens are split Filament resources. Shield names the permissions
  from `resources.manage`, including `approve` and `validate`. The pick list
  is a view on the batch, not its own page, so there is no new
  `page_inventory_*` permission.
- Seven locales. User-entered notes are escaped on the way out.
- Services are the only writers of these tables' state changes. Forms do
  not mass-assign `state`, `name`, `company_id`, `operation_id` or
  `purchase_order_id`.

### 7.4 Handoff (2026-12-03)

Branch `feature/inventory-i8-i6`, worktree `dekaerp-requests`. The only
commit is `28f86b8afd` ("docs(inventory): record the material request and
batch picking design"). The implementation and the later doc updates are
uncommitted. Nothing is pushed or merged. No version bump.

**I8.** `MaterialRequest`, `MaterialRequestLine`, `MaterialRequestState`,
`MaterialRequests`, `MaterialRequestPolicy`, `MaterialRequestResource` and
its form, infolist, table and pages, `MaterialRequestFactory`, migration
`2026_12_02_000005`. Permission `approve_inventory_material::request`, plus
the usual view, create, update and delete names. Tests:
`inventories/tests/Feature/Workflows/MaterialRequestTest.php` (8).

**I6.** `PickBatch`, `PickBatchOperation`, `PickBatchState`, `PickBatches`,
`PickBatchPolicy`, `PickBatchResource` and its form, infolist, table and
pages, `resources/views/pick-list.blade.php`, `PickBatchFactory`, migration
`2026_12_02_000006`. Permission `validate_inventory_pick::batch`. The view
page also needs `view_any_inventory_pick::batch`. Tests:
`inventories/tests/Feature/Workflows/PickBatchTest.php` (7). Logistics reads
`PickBatch::deliveries()` and does not share a table.

Both migrations are listed in `InventoryServiceProvider::hasMigrations()`.
Shield entries are in `inventories/config/filament-shield.php`. Seven
locales each for the two enums, the two error files and the two Filament
resource files.

**Verification.** Database `aureuserp_testing_wp22`. Combined run of the two
workflow files and support `Plugins/MigrationRegistrationTest`: 16 passed,
1 failed, 64 assertions. The failure was the pick-batch page returning 403
because the test had not granted `view_any`. After that grant, the retest
"starts the batch from its page" passed: 1 test, 6 assertions. Pint fixed
`MaterialRequestLine`, `PickBatch` and `MaterialRequestTest`. `php -l` on
all 42 new locale files, no syntax errors. The screens were exercised by
those Livewire tests, not by a browser click-through.

**Outside this plugin.** `docs/change-log.md` (2026-12-02 entry),
`CHANGELOG.md` (Unreleased, user language), `docs/planned/README.md`
(inventory row), and `docs/planned/06-logistics-plan.md` (G4, WP-17, O7: this is a
warehouse walk, not a trip). `AGENTS.md` was not given a protected-decision
line; this section is the record. The worktree `.env` holds a throwaway
`APP_KEY` for page renders and is gitignored.

**On merge.** Keep this branch's `000005` and `000006` and the other
inventory branch's `000003` (FIFO) and `000004` (count sessions). Do not
drop either list from `hasMigrations()`.

**Open.** No product decision is still open. The five choices in §7.1 and
§7.2 were accepted and built. Left for a person: commit the uncommitted
work, review, merge, then ship. Do not push `production` from here.


## 8. I10 pick list and delivery slip (built, 2026-12-03)

Branch `feature/inventory-i10-prints`, worktree `dekaerp-prints`, test
database `aureuserp_testing_wp23`. I10-D1 was accepted the same day (expiry
on the delivery slip whenever that slip already shows the lot). This section
is what was built. It is not in production until the branch is merged and
shipped.

The buttons already exist: `PickingOperationAction` and
`DeliverySlipAction`, on receipts, deliveries, internal transfers and
dropships. Both render an A4 portrait PDF through DomPDF. This package
extends those two views. It does not add a print, and it does not touch
the return slip (still empty) or the label and package prints.

### What is already on the page

The pick list is one row per move line. Columns today: product, quantity,
destination ("To", plus a package), the lot as a barcode when
`enable_lots_serial_numbers` is on, and the product barcode. There is no
source location and no expiry, and the rows are not ordered for a walk.

The delivery slip is one row per move line: product, quantity, and the lot
name when both `enable_lots_serial_numbers` and `display_on_delivery_slips`
are on. It already hides internal locations. It has no expiry. A line
description is printed with `sanitizeHtml()`; that stays as it is. Every
new value (location, lot name, expiry) is escaped with `{{ }}`.

### One set of rows

`Systems365\Inventory\Services\OperationPrintLines::rows(Operation $operation)`.

Both prints call it. After the I6 branch merges, `PickBatches::pickList()`
can call the same method once per delivery and keep its own grouping
(delivery name and customer). This package does not edit I6 files.
`PickBatches::pickList()` today groups moves by product and source and has
no lots; the handoff names `rows()` so that wiring is a call, not a second
query.

Each row is one move line: product, unit, quantity, source location, lot or
serial name, expiry date or null, whether it is reserved, whether it is
done, the operation name and the customer. A move that has no lines yet
becomes one row: the product, the ordered quantity, the move's source
location, no lot, not reserved.

Lines and lots are read with `withoutGlobalScopes()`, filtered by the
operation's id and its company. A scoped relation is not used, because it
returns nothing for a user who cannot see the parent. The service refuses
unless the signed-in user may view that operation and the operation's
company is one they may see. Another company's id is refused.

Rows are sorted by source location, then product, then lot, so a picker
walks the store once.

### Pick list

A4 portrait, the paper the button already uses. This is a PDF for the
warehouse, not a phone screen, so there is no second layout. Columns, in
walk order: source location, product, lot or serial, expiry, quantity,
product barcode. The destination column comes off this list: the walk is
by the shelf, and the destination is usually the customer area. A package,
when one is set, stays under the product name.

| Case | What the row shows |
| --- | --- |
| Product not tracked | Source location, product, quantity. Lot and expiry blank |
| Tracked, not reserved yet | The same, and the lot cell says "Not reserved" |
| Tracked and reserved, no expiry on the product | The lot or serial name. Expiry blank |
| Tracked, reserved, product uses expiry dates | The lot or serial name and its expiry date |
| Lots switched off for the company | Lot and expiry columns hidden. Source location still shows |
| No lines at all | No table |

### Delivery slip

Same A4 portrait PDF. Columns: product, lot or serial, expiry, quantity.
No internal location name is printed, even though the shared row carries
one. Only done move lines are included: this is what was delivered. A slip
printed before anything is done shows "Nothing has been delivered yet"
instead of the ordered goods.

Lots stay behind the existing switch `display_on_delivery_slips`. An
untracked product has a blank lot and no expiry.

### I10-D1 (accepted 2026-12-03)

Expiry is on the pick list whenever the product tracks expiry, and on the
delivery slip whenever that slip already shows the lot
(`display_on_delivery_slips`). The unused
`display_expiration_dates_on_delivery_slips` flag stays unused: the
traceability screen does not offer it, and a second switch would hide the
date the customer is meant to see.

### 8.1 Handoff (2026-12-03)

Branch `feature/inventory-i10-prints`, worktree `dekaerp-prints`.
Implementation commit `fcdfb3a7bd`. Nothing is pushed or merged. No
version bump. The user-facing note stays under `CHANGELOG.md` Unreleased.

**What a picker and a customer see.** The existing Picking operations and
Delivery slip buttons, on receipts, deliveries, internal transfers and
dropships. A4 portrait, the paper those buttons already use. The pick list
columns are shelf, product, lot or serial, expiry, quantity, product
barcode, sorted by shelf. The delivery slip columns are product, lot or
serial, expiry, quantity. Only done lines are on the slip. A slip with
nothing delivered says so. A tracked line with no lot yet says "Not
reserved". An untracked product has a blank lot and no expiry.

**One method for I6.** `Systems365\Inventory\Services\OperationPrintLines::rows(Operation $operation)`.
It returns one row per move line (and one row for a move that has no lines
yet), read with `withoutGlobalScopes()` by the operation's id and company.
Each row carries `source_location`, `lot`, `expiry`, `done`, `operation`
and `customer`. The delivery slip view does not print `source_location`.
After `feature/inventory-i8-i6` merges, `PickBatches::pickList()` can call
`rows()` once per delivery and keep its own grouping. This branch does not
edit I6 files.

**Files.** `OperationPrintLines.php`. `PickingOperationAction.php` and
`DeliverySlipAction.php`. Views `print-picking-operations.blade.php` and
`print-delivery-slip.blade.php`. Locale keys in `app.php` and new
`print-lines.php`, seven locales. Test
`tests/Feature/Workflows/OperationPrintLinesTest.php`.

**Verification.** Database `aureuserp_testing_wp23`.
`OperationPrintLinesTest`: 2 passed, 19 assertions. The first run failed:
the delivery slip was empty because saving the move copies its state onto
the lines, and the other-company fixture was still the acting company.
Both were test fixtures. The retest passed. Pint on the service, the two
actions and the test. `php -l` on the 14 touched locale files, no syntax
errors. The HTML of both prints was asserted. A browser click-through of
the PDF download was not done.

**Outside this plugin.** `docs/completed/inventory-plan.md`,
`docs/planned/README.md`, `docs/change-log.md`, `CHANGELOG.md`.

**Open.** No product decision is still open. Left for a person: review,
merge, then ship. Do not push `production` from here.
