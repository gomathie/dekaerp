# Inventory — Improvement Plan (Odoo / ERPNext comparison)

Status: **in progress (2026-11-30).** *Superseded:* "decisions accepted (user,
2026-11-11); not started", and owned by another developer from 2026-11-13.
Inventory came back to this branch on 2026-11-30 (user). The user asked what Inventory
can adapt from Odoo or Frappe/ERPNext. Most customers come from another ERP
(see `docs/logistics-plan.md` §6a), so gaps they notice first come first.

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

## 1a. Progress (2026-11-30)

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
| I10 prints | **Built 2026-12-03** (§8), on `feature/inventory-i10-prints`, not shipped. The pick list shows the shelf, the lot or serial and the expiry, in shelf order. The delivery slip shows the delivered lot and expiry when lots are already shown on the slip, and never an internal shelf. One method: `OperationPrintLines::rows()` |
| I5, I8, I6, I9 to I12 | Not started; order per INV-D1 (I7 was due before I1; I1 went first on TRACE365's need). *Assigned 2026-12-02 (user: "complete the inventory plan and the dashboard plan at once"; I9 and I12 left until a client asks):* I5 count sessions and I11 lot/serial import by Claude (main checkout); I10 prints moved 2026-12-03 to `feature/inventory-i10-prints` and are built (§8); I8 material requests and I6 batch picking by a second agent (worktree `feature/inventory-i8-i6`, test database `aureuserp_testing_wp22`); dashboards by a third (`feature/dashboards-db5-db7`, `aureuserp_testing_wp21`). Each ships as a hotfix when green |
| I5 decisions (user, 2026-12-02) | **I5-D1** a numbered count document (CNT/<year>/<5 digits> per company) for a warehouse or location: lines filled from stock, a counter per count, a printable count sheet, submit, then apply all differences at once; history kept. **I5-D2** ABC class worked out monthly from the last 12 months' delivered value (A top 80 %, B next 15 %, C rest), count frequency per class per company (defaults A 30, B 90, C 365 days), a manager may override a product's class. **I5-D3** applying differences needs its own permission ("Apply stock count"), separate from counting |

The product form's "value at cost" is quantity times the product's cost
field. It is not a valuation: no layers and no journal entries until I1.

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
| I6 | **Batch / wave picking**: group deliveries into one picking round | None | Medium (warehouses with many small orders); overlaps Logistics WP-17 trip from several deliveries | Medium |
| I7 | **Lot dates**: best-before, removal and alert dates per lot, FEFO removal strategy, expiry alerts | Expiration time on product only | High for food, pharma, agro clients | Small-medium |
| I8 | **Material request** (ERPNext): internal request for stock that becomes a transfer or purchase | None (reorder points only) | Medium; common for clients from ERPNext | Medium |
| I9 | **Quality checks** on receipt (Odoo Quality, ERPNext Quality Inspection) | None | Medium; optional per company | Medium |
| I10 | **Pick list / delivery slip PDF** with lots and locations | **Built 2026-12-03** on `feature/inventory-i10-prints` (§8). Existing prints extended: shelf, lot or serial and expiry on the pick list; delivered lot and expiry on the delivery slip; no internal shelf on the customer slip | Medium | Small |
| I11 | **Serial/batch import** at receipt (paste or file) | Check | Medium | Small |
| I12 | **Consignment / customer-owned stock** (Odoo owner on quants) | None | Low | Medium |

## 3. Recommended order

1. **I3** dashboard (small, visible) and **I4** ageing and forecast reports.
2. **I7** lot dates with FEFO and expiry alerts.
3. **I1** stock valuation, then **I2** landed costs: the largest and most
   valuable; needs Accounting design decisions (accounts per category,
   real-time vs periodic) and the `display_type` / journal rules in
   AGENTS.md.
4. **I5** count sessions and cycle counts.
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

`Webkul\Inventory\Services\OperationPrintLines::rows(Operation $operation)`.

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

**One method for I6.** `Webkul\Inventory\Services\OperationPrintLines::rows(Operation $operation)`.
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

**Outside this plugin.** `docs/planned/04-inventory-plan.md`,
`docs/planned/README.md`, `docs/change-log.md`, `CHANGELOG.md`.

**Open.** No product decision is still open. Left for a person: review,
merge, then ship. Do not push `production` from here.
