# Dashboard improvement plan

> **New item 2026-12-13 (user): DB-10, fewer Overview tabs** (All, Sales &
> purchases, Operations, Accounting). Decided 2026-12-13; mockup pending,
> no code before it is approved. See DB-10 below.
> *Done 2026-12-14 (user: "mark 14 done"):* shipped in v1.21.8 to v1.21.12
> (group tabs, the approved board, a second Accounting figure card,
> six-month area charts); v1.21.13 adds each month's value under the charts.

> **Follow-up 2026-12-22 (user): DB-11, production Overview refinement.**
> DB-1 to DB-10 remain completed; this is a new, unbuilt follow-up based on
> a read-only production review at 390, 768 and 1440 px. See DB-11 below.

> **Completed 2026-12-03** (user: "complete dashboard and inventory at
> once"). DB-1 to DB-9 are in production; DB-10 shipped 2026-12-14.
> - DB-7 rules 4 to 6 and DB-1's unavailable values shipped in v1.18.32.
> - The DB-4 browser check was run on production on 2026-12-03. Overview,
>   Invoices, Sales and Purchases were each checked at 1440 and 390 px, in
>   light and dark, in the nearly empty "My Company". All 16 views answered
>   200, none scrolled sideways, and dark mode applied. Every lazy card
>   filled once scrolled into view.
> - Two small findings went to `docs/ux-findings.md` instead of this plan:
>   the Sales-over-time line is not drawn for a company's single sale, and
>   the "To invoice" icon is faint in dark mode.
>
> Was planned #2. *Supersedes the "Still open" notes below.*

> **Status:** Decided 2026-11-19 (all decisions D-DB-1 to D-DB-7 taken).
> **In progress since 2026-11-22** (user: "start dashboard"); the
> restructure it waited for merged 2026-11-20. Order of work: DB-7's
> journal-chart fix (D-DB-7), then DB-1, then DB-0 onward.
> **State 2026-11-25:** everything built so far is in production (v1.16.3 to
> v1.17.0, including DB-2/3/4/6/7/9). The "Still open" items below (DB-1
> "—" and baseline caption, per-module widget-hidden checks) are being built
> on branch `feature/plan9-r4`. New request (user, 2026-11-25, with a
> screenshot): the period bar and the Filters panel both set the dates; merge
> them into one row on a computer (period chips, Custom dates, the dates
> shown, a Filters button with a count) and a bottom sheet on phones. Mocked
> up, waiting for the user's approval; not built.
> **Backlog A progress:** Tenant permissions now load once per request in
> `feature/backlog-a` (commit `f56413e77`). The local query budget covers
> distinct ability checks and invalidation after role changes. The invoice
> view loads line, product and category relations before it paints, so a
> longer invoice does not add a query per line.
>
> *Update 2026-11-26:* the filter row is built and tested on
> `feature/backlog-a`. Dates are set from the period bar only. The Filters
> button counts the other filters and clears them. Shipped in v1.17.2: DB-3
> Accounting widget-absent check (`JournalChartsWidget`), DB-1 Projects card
> without tasks, DB-8 guide wording and the "Cash at bank (reconciled)"
> explanation. Sales average "—" is built but waits for the TRACE365 Sales
> headline hotfix (exact amounts below 100,000; count and average follow
> invoiced sales). Still open: DB-4 browser check; DB-7 rules 4 and 5,
> revenue split by currency and "Show in USD". *Decided 2026-11-25 (user):*
> the Accounting overview page follows `DashboardAccess` like the other
> dashboards (`can_see_dashboard` off hides it; `can_see_money_figures` off
> hides its amounts). Built and tested on `feature/backlog-a` (2026-11-26).
> Also queued (user, 2026-11-25):
> load a user's permissions for the company once per request instead of one
> query per permission (Sentry DEKAERP-27/28: Quotations 132 queries, 2.8 s),
> keeping the per-request memory and its flush rule in AGENTS.md.
> **Dashboard currency work (2026-12-02):** DB-7 rules 4–6 and DB-1's
> unavailable `—` handling are implemented locally across Accounting,
> Invoices, Sales and Purchases. Pint and PHP lint pass. Sail tests could not
> get past I/O on the Windows project mount; the DB-4 browser check remains
> open because no browser tool is connected.
> **Method:** the `dashboard-design` workflow in the shared library
> (`workflows/dashboard-design.md`), adapted 2026-11-18 from the MIT skill
> `abdiraimov-otabek/dashboard-design-skill`. Nothing was installed.
> **Scope:** improve the dashboards that exist. No redesign, no new chart
> library, no change to what a business metric means without the user.

## Why

The dashboards work, but nobody has checked them as a set. Three things
matter most to clients reading them:

1. **Numbers must be right and agree.** A tile, its chart and its table
   should give the same figure for the same period and company.
2. **Numbers must not mislead.** Today `HasDashboardMetrics::statTrend()`
   reports a move from 0 to 5 as "+100%", up and green (pinned by support
   `DashboardMetricsTest`, "reports a full increase when the previous period
   was empty"). On a small base that reads as a big win.
3. **Every state must look intended:** empty, no permission, module off,
   phone width. U13 and U19 in `docs/ux-findings.md` are open examples.

## What exists (inventory, 2026-11-18)

| Area | Pages and widgets |
| --- | --- |
| Overview (Invoices plugin) | `Overview` page; `OverviewBoard`, `OverviewModuleCards`, `OverviewHeadlineWidget`, `OverviewCashFlowChart` (both poll every 300 s, protected decision) |
| Invoices | `InvoiceHeadlineWidget`, `InvoiceStatsWidget`, `BillStatsWidget`, `InvoiceStatusChart`, `RevenueOverTimeWidget`, `CustomerRevenueChart`, `SalespersonPerformanceChart`, `TopInvoicesWidget`, `TopBillsWidget` |
| Accounting | `AccountingHeadlineWidget`, `JournalChartsWidget` |
| Sales | `SalesDashboard`; headline plus four top-N tables |
| Purchases | `Purchases` dashboard; headline plus four top-N tables |
| Inventory | `InventoryHeadlineWidget`, `OperationTypeOverviewWidget` (dashboard work in #5 belongs to the Inventory developer) |
| Projects, Recruitment, Logistics | Their own dashboards, now also Overview sections; Logistics has four stats widgets |
| Time Off, Maintenance | Calendar and leave widgets |
| Shared (support) | `HasDashboardMetrics` (period ranges, `statTrend`, grouped `dailyBuckets`), `GuardsDashboardWidget` (module and permission), `DashboardCardRegistry`, `DashboardFilters`, `DashboardDateRange` |

Protected decisions that bind this plan: the Overview "All" board is two
components, not stacked widgets (Sentry DEKAERP-16); refresh at most every
5 minutes (DEKAERP-11); widget visibility comes from each module's
`canViewAny()` plus `GuardsDashboardWidget`.

## Work packages

Each package is one change with its own tests, a change-log entry and a
UX-findings entry. Stop after any package.

### DB-0 Audit and a known-totals test harness

- Fill one row per widget: user, question, query, filters, states, gaps.
  Output: an audit table appended to this plan.
- A shared Pest helper that seeds a fixed dataset for two companies (the
  second created with `CompanyHelper::asNobody()`) with known totals, so
  every later package can assert tile, chart and table against expected
  numbers. Start with Invoices (12 widgets, most read).

#### DB-0 audit, 2026-11-22 (read from the code; no data changed)

Invoices, every widget. Shared base: `HasInvoiceDashboardFilters` dates by
`invoice_date` and sums `amount_total_signed` (company currency, own rate);
invoices are posted `out_invoice` only, bills posted `in_invoice` only.

| Widget | Question it answers | Source | Gap found |
| --- | --- | --- | --- |
| `InvoiceStatsWidget` | How much did we invoice, how many, paid, unpaid? | posted out_invoice, `amount_total_signed`, by payment_state | Credit notes are not deducted, while DB-8 defines revenue as invoices less credit notes. "Unpaid" counts `not_paid` only, so partly paid invoices fall out of it. |
| `BillStatsWidget` | Same for bills | posted in_invoice, abs | Same two gaps (refunds, partial). Lower-is-better now applied (DB-1). |
| `InvoiceHeadlineWidget` | Paid, overdue, due | signed paid total; residual signed for overdue and due | OK on currency. |
| `InvoiceStatusChart` | Totals by payment state | `amount_total_signed` grouped by state | OK. |
| `RevenueOverTimeWidget` | Revenue per day | `dailyBuckets` of **paid** invoices | *Corrected 2026-11-22:* labelled "Paid customer invoices per day", so it is a cash view, not a disagreement; kept as is. |
| `CustomerRevenueChart`, `SalespersonPerformanceChart` | Who bills most | `amount_total_signed` | OK. |
| `TopInvoicesWidget`, `TopBillsWidget` | Largest documents | ordered by signed total, shows `amount_total` in the document currency | Display in the document currency is right (DB-7 rule 2); no gap. |
| `OverviewCashFlowChart` | Money in and out | payments, `amount_company_currency_signed`, by payment date | "This period" ends yesterday (noted under DB-8); polls 300 s, as required. |
| `OverviewHeadlineWidget`, `OverviewBoard`, `OverviewModuleCards` | Section summaries | each module's `panel()` / cards | Covered by each module's row. |

Sales, Purchases and Accounting, currency check only:

- Sales orders convert with `amount_total / currency_rate`, and invoices use
  `amount_total_signed`, so both are in company currency. `TopQuotationsTable`
  sorts by `amount_total` in each quotation's own currency, so a USD quotation
  can rank below a larger-looking cedi one (DB-7).
- Top products is untaxed (R-6) while the revenue tile is tax-included. Both
  are right, but they will never agree, so the labels must say which (DB-2).
- Purchases use `total_cc_amount` throughout. OK.
- Accounting: `JournalChartWidget` is fixed (DB-7). `AccountingHeadlineWidget`
  is covered by `AccountingOverviewTest`.

Known-totals harness: started with accounting `JournalChartCurrencyTest`.
The shared two-company fixture comes with DB-2.

### DB-1 Honest trends, in one place

All in `HasDashboardMetrics`, so every module inherits it:

- Previous period zero or tiny (below a threshold, D-DB-1): show "New" or
  the absolute change, no percentage, neutral colour.
- Missing or unavailable data: `—`, never `0`.
- Lower-is-better metrics (overdue amount, cost, open bills): a flag that
  inverts the delta colour.
- Each tile states its baseline ("vs 1-31 Oct").

Changes the pinned `DashboardMetricsTest` expectation: needs D-DB-1.

*Progress 2026-11-22 (develop):* built in `BuildsDashboardStats::statTrend()`
(one rule for every module). Empty previous period: "New", neutral. Fewer
than 5 previous records: the real change ("+3"), neutral; money tiles built
by `buildStat()` count the previous records for this. Lower is better
(D-DB-2) applied to the bill total, unpaid bills, purchase value and the
purchase headline spend. The pinned test was inverted in the same change.
Still open in DB-1: "—" for unavailable data, the baseline caption
("vs 1-31 Oct"), and the Sales top-customers column rename.

*Progress 2026-12-02 (local):* unavailable money totals now show `—` when no
usable amount remains, and name the missing foreign currency; documents
without a usable stored rate are excluded from company totals. A Sales
known-totals test covers base and foreign invoices, the invalid-rate warning
and the unavailable total. Its Sail run is blocked before migrations by
Windows-mounted filesystem I/O; see `docs/change-log.md`. The dated baseline
and Sales column changes were already built. DB-1 implementation is done;
the new test is not yet verified.

*Progress 2026-11-22 (develop, after v1.16.1):* baseline caption built:
every tile from `buildStat()` and the Purchases tiles read
"+12% vs 1 Oct – 31 Oct" (`HasDashboardMetrics::baselineLabel()`; test
`DashboardMetricsTest` "names the period a trend is compared with"). The
top-customers count column is now "Sales". **DB-1 is done** except "—" for
unavailable data, which needs DB-7's missing-rate rule to mean anything; it
moves there.

*Fixed 2026-11-22 (v1.16.4):* the previous period is one rule,
`Support\Filament\DashboardPeriod::previous()`. Sales and Purchases had
their own copies that rounded a year of 365.99 days up, so Sales read
"vs 31 Dec – 30 Dec". The caption names the year when the compared period
is not in the current one. Test: support `DashboardMetricsTest`.

### DB-2 Numbers agree

Per module, a test that the tile total equals the chart's series sum and the
table's rows, for the same filter. Fix any mismatch at its query, sharing
one query where two widgets compute the same figure. Invoices, then Sales,
Purchases, Accounting, Logistics.


*Progress 2026-11-22 (develop):* Invoices and Bills money totals are net of
credit notes and vendor refunds (`customerInvoicesNet()` /
`vendorBillsNet()`; counts stay invoices only), and "Unpaid" includes partly
paid (`unpaidOnly()`). Top quotations rank by company-currency value (DB-7).
Test: invoices `InvoiceDashboardTest` "deducts credit notes from the
invoiced total and counts partly paid as unpaid", sales `SalesDashboardTest`
"ranks top quotations by their value in the company currency". Still open:
the shared two-company fixture and tile = chart = table tests per module.

*Progress 2026-11-23 (develop):* the shared fixture exists:
`support/tests/Helpers/DashboardFixtureHelper.php` (`invoices()`: two
companies, three March invoices, a credit note, and three traps that must
never count: a draft, a February invoice and the other company's invoice).
Invoices agreement test: invoices `InvoiceDashboardAgreementTest`. It found
one mismatch, fixed at the query: the Customer Revenue ring and the
Salesperson bars summed invoices alone while the "Total invoiced" tile
deducted credit notes; both now read `customerInvoicesNet()`. "Invoices by
status" stays gross, as its description says (invoiced amount by payment
status), and the test pins it as tile + credit notes. Still open: Sales,
Purchases, Accounting and Logistics agreement tests on the same fixture.

*Progress 2026-11-23 (develop), Sales:* `DashboardFixtureHelper::sales()`
(orders, an invoice made from an order, invoices and a credit note without
one, a quotation, and traps) and sales `SalesDashboardAgreementTest`. Sales
reads two figures by user decision: Revenue = invoiced (DB-8; Revenue tile,
daily line, monthly chart) and sales value = confirmed orders + invoices
without an order (2026-11-20 hotfix; salesperson, category, customer,
product breakdowns, top sales). The test pins that they differ by exactly
the orders not invoiced yet. It found one mismatch, fixed at the query: a
customer's "Sales" count included a credit note. The four breakdowns now
carry the caption "Confirmed orders and invoices made without an order".
17 passed (64 assertions), `aureuserp_testing_v113_k3`. Still open:
Purchases, Accounting and Logistics agreement tests.

*Progress 2026-11-23 (develop), Purchases, Accounting, Logistics; DB-2
done:*
- Purchases: `DashboardFixtureHelper::purchases()` and purchases
  `PurchaseDashboardAgreementTest`. The vendor ring, top vendors, top
  products and top orders summed every order of the period (requests for
  quotation and cancelled ones too) while "Spend" counted confirmed ones.
  All now read `confirmedPurchaseOrders()` / `confirmedPurchaseLines()` in
  `HasPurchaseDashboardFilters` (states `spendStates()`: purchase, done), as
  the headline does. 12 passed (39 assertions), `aureuserp_testing_v113_k2`.
- Accounting (the journal cards): the due-date chart added `abs()` of each
  document, so a credit note was added while "To Pay" deducted it; "Late"
  counted only unpaid documents while the chart's Overdue bar included
  partly paid ones. One query now (`JournalChartWidget::openMoves()`: posted,
  not paid or partial, residual > 0) and one signed sum (`owed()`, sign -1 on
  purchase journals). The invoice and bill list's "Overdue" view, which
  "Late" opens, includes partly paid too. Test: accounting
  `JournalCardAgreementTest`. With the currency and overview tests, 6 passed
  (28 assertions), `aureuserp_testing_v113_k4`.
- Logistics (tiles only, no charts): a picked-up shipment was in the
  Overview's "On the road" and in no dashboard tile. "In transit" now counts
  picked up + in transit, so On the road = In transit + Out for delivery.
  Test: logistics `Dashboard/WidgetsTest` "agrees with the overview card on
  shipments on the road and failed". 12 passed (29 assertions),
  `aureuserp_testing_v113_k5`.

DB-2 is complete: every module's dashboard has an agreement test.

### DB-3 States

- Empty charts and tables get one action (U13: "Create a quotation", "Record
  a bill"), gated by the same permission as the action.
- Module off or no permission: the widget is absent, never an empty frame.
- No zero flash while loading.


*Progress 2026-11-22 (develop):* empty top lists (quotations, sales orders,
invoices, bills, RFQs) say "Nothing in this period yet" and offer the one
next step, shown only to someone whose resource `canCreate()` allows it
(`Support\Filament\Concerns\HasDashboardEmptyState`; test sales
`SalesDashboardTest` "offers the next step on an empty list only to users
who may take it"). Charts already had their empty message. Still open: no
zero flash while loading, and widget-absent checks per module.

*Checked 2026-11-23 (production, TRACE365, read-only, page text sampled
every 120 ms for 12 s):* no zero flash. The Overview, Sales and Purchases
tiles render server-side with their real values on first paint; lazy
sections appear whole. Nothing to change. The same capture found the
banner's date and clock switching format on load ("22 November · 22:29"
from the server, then "November 23 · 01:29 AM" from the browser) and the
board's "Updated" time in server time beside the browser's clock. Fixed:
`DashboardPeriod::browserLocale()` gives the browser en-GB for English and
the clock a 24-hour cycle; the "Updated" stamp is formatted in the browser.
Still open: widget-absent checks per module.

*Done 2026-11-23 (develop): widget-absent checks.* One helper,
`support/tests/Helpers/DashboardWidgetGuardHelper.php`, asks every widget a
dashboard lists (`sectionWidgets()`) three times: no permission (absent),
every widget permission (present), module revoked for the company (absent).
Run for Invoices, Sales, Purchases, Projects and Logistics (Recruitments had
its own already); a widget added without its guard fails there. Found no
missing guard. The Invoices cash-flow chart borrows the revenue-over-time
widget's permission by design (`OverviewCashFlowChart::getWidgetPermission()`),
so its test grants that one too. 1 passed each, databases
`aureuserp_testing_v113_k1` to `_k5`. DB-3 is complete.
### DB-4 Hierarchy, dashboard by dashboard

Overview first, then Invoices, Sales, Purchases: filters and period visible
at the top, then tiles, the main chart, breakdowns, details. Remove tiles
that repeat a neighbour. Each dashboard is a mockup for the user before code
(as the Overview was).

*Mockups 2026-11-23, awaiting the user* (private design canvas "DEKA
dashboards DB-4", https://claude.ai/artifact/Vb2sAQt6XW1N7agK78eAdG, example
figures only): Invoices & bills, Sales, and Purchases in its empty-period
state. One order everywhere: a visible period bar that spells out the
comparison, four key figures with captions, one main chart (by day up to 31
days, by week up to four months, by month beyond), three breakdowns, two
tabbed lists. The separate count tiles go; their numbers move into captions.
Decisions asked: the default period (U68; recommended year to date against
the same days last year), dropping the count tiles, tabbed lists. No code
before the answer.

*Decided and built 2026-11-23 (user: "year to date is fine, go ahead with
the mockups"; develop, unreleased):* year to date by default compared with
the same days last year; a visible period bar; charts by day, week or
month; four key figures per tab with the count tiles removed; six-column
layout for Invoices, Sales and Purchases; Sales "Quotations" breakdown;
Purchases "To receive"; an empty period names its latest record. One
deviation: lists are two separate cards per row, not tabbed pairs, because
merging list widgets would replace their Shield permissions with a new one
no tenant role holds. Details in `docs/change-log.md`. Still open in DB-4:
a browser check of Overview, Invoices, Sales and Purchases at 1440 and 390 px,
light and dark, with an empty company. No browser tool is connected in this
session, so the check is not claimed.

*Test bootstrap order dependence (found 2026-11-23, predates DB-4):* the
"generates the permission name" test that opens a dashboard file fails
when its plugin is first installed by that file, after another file ran
first (`page_sale_sales_dashboard` after PurchaseDashboardTest, on
`15b36f157` and on the DB-4 commits alike). The page is not yet in
`FilamentShield::getPages()` for that test. It passes in any order where
the plugin was installed earlier. Fix it in `TestBootstrapHelper` /
`FilamentHelper::bootAdminPanel()`; never by weakening the assertion,
which guards against pages nobody can open in production.

### DB-5 Phone width and accessibility

U19 (Overview tabs cut at 390 px), colour never the only signal (icon or
sign beside red and green), tabular figures, keyboard focus on chart
controls, dark mode.

*Checked 2026-12-02 (code review):* trend direction includes an arrow and
text, numeric dashboard figures use tabular numerals, the period bar and
Overview controls have visible `:focus-visible` styles, Filament's chart
filter select has a focus ring, and Overview cards have explicit dark colors.
Browser contrast and phone layout are not verified (DB-4 remains open).

### DB-6 Performance sweep

Every series one grouped query (as `dailyBuckets` already does); eager
loading on top-N tables; confirm no widget polls faster than 300 s.
Measure before and after with the query log in tests.

*Done 2026-11-22 (v1.16.5):* Sentry DEKAERP-23, deferred here, was the
new-invoice page, not a dashboard: one journal lookup per "Preferred payment
method" option, because the picker listed every company's payment method
lines. Fixed at the cause (`PaymentMethodLine::forCompany()`, options loaded
with their journal); see `docs/change-log.md`.

*Done 2026-11-23 (develop), polling:* the rule "no widget polls faster than
300 s" was not met. Projects and Recruitments stats polled every 15 s,
Logistics every 60 s, and Time Off's two widgets and the shipment margin
widget kept Filament's 5-second default (`CanPoll`). All now 300 s; the
Projects table widgets' unused static `$pollingInterval = '15s'` is removed
(table widgets do not poll through it). Pinned by support
`Dashboard/WidgetPollingTest`, which scans every widget class in every
plugin, so a new widget that forgets the interval fails there. Still open in
DB-6: query counts on the top-N tables (eager loading is in place on the
ones reviewed in DB-2).

*Checked 2026-11-24, top-N tables:* by inspection, every list eager-loads what
each row reads (`with(['partner', 'currency'])`, `invoiceUser` on invoices and
bills), and the grouped ones (top customers, products, vendors) are one
aggregate query each. An automated "render, double the data, render again"
test was tried and dropped: inside a test transaction the fixture's chatter
work (follower lookups, record loads, queued notifications) replays on every
Livewire call, so the count grew with the data for reasons outside the
widgets (110 → 205 queries on Purchases, mostly `chatter_followers` and
single-record loads). A test that fails for the harness's reason is worse
than none. Revisit only with a measurement outside Livewire testing, or if
Sentry shows a slow dashboard request. DB-6 closed.

### DB-7 Businesses that trade in USD and their local currency

Many clients (Ghana, Zambia, Congo) invoice, buy and hold bank balances in
USD and in their local currency at the same time. A dashboard must never add
those amounts together as if they were one money.

**What the application already stores** (checked 2026-11-18): each invoice,
bill, sales order and purchase order keeps its own currency and the rate used
at the time (`invoice_currency_rate`, `currency_rate`), plus amounts in the
company's base currency (`amount_total_signed`, `amount_residual_signed`,
`total_cc_amount`, journal `balance`). Exchange rates are kept per company
under Currencies. So the data to do this right is there; some widgets just do
not use it.

**Found 2026-11-18 (fix first, it is a wrong number today):**
Accounting `JournalChartWidget` sums `amount_residual` and `amount_total`,
which are in each document's own currency. For a company with USD and local
invoices, its "to pay", "late" and draft figures add dollars to local units.
Fix: sum the `_signed` company-currency columns, as the other money widgets
already do. A known-totals test with one USD and one local invoice pins it.
(Outside dashboards, Sales `SendSMSNotificationListener` sums a customer's
invoices the same way; recorded for its own fix.)

*Done 2026-11-22 (develop, D-DB-7):* `JournalChartWidget` now sums
`amount_total_signed` / `amount_residual_signed` for every card and its
chart; pinned by accounting `JournalChartCurrencyTest` (a USD invoice of 100
at 15.5 plus a local 50 gives 1,600, not 150). The SMS listener sum is still
open. *Done 2026-11-23 (develop):* `SendSMSNotificationListener::totals()`
keeps the documents' own currency when they share one (deducting a credit
note, which it used to add) and otherwise adds the company-currency
`_signed` amounts under the company currency. Test: sales
`Workflows/SmsPaymentTotalsTest`. Exchange rates now arrive daily (`currencies:sync-rates`), which rule 5
below relies on.

*Progress 2026-11-22 (develop):* rule 3 for money to collect and pay:
the Overview "To collect" / "To pay" tiles add the split by currency when
more than one is open ("2 overdue · $9.8K · GH₵61K",
`InvoiceHeadlineWidget::withCurrencySplit()`), and an open-invoice row in a
foreign currency shows its own amount and code. Test: invoices
`InvoiceDashboardTest` "splits money to collect by currency and shows a
foreign debt in its own currency".

*Checked 2026-11-22 (production, read-only count):* rule 4 has no widget
to apply to yet. No dashboard shows a cash or bank balance; the Overview
"Money in and out" chart sums payments in company currency
(`amount_company_currency_signed`). Rule 5: every Sales and Purchases
widget treats a missing or zero `currency_rate` as 1
(`CASE WHEN currency_rate > 0 ...`). Production has one foreign-currency
sales order without a real rate, and no such invoice or purchase order.
Rates now arrive daily, so rule 5 waits until that count grows or a client
reports it.

*Progress 2026-12-02 (local implementation):* the existing Accounting cash
figure now shows each cash account on its own currency line with the company-
currency equivalent beside it. A shared Support currency rule handles
foreign order, invoice and purchase rates; invalid-rate documents are
excluded from totals, with a warning naming their currency. Revenue and
receivable/payable totals show currency splits. The existing dashboard filter
bar has an off-by-default, session-scoped USD estimate switch; it changes
display values only and captions say today's rate. Invoices, Sales and
Purchases money cards, charts and Overview panels use the switch. Focused
Sales and Accounting tests were added, but Sail did not reach migrations or
Pest output because the Windows bind mount entered I/O wait; verification is
pending. Per-account cash details render on separate lines for easier scan.

**The rules for every money figure:**

1. **Totals are in the company's base currency**, each document converted at
   **its own stored rate**, never at today's rate. The figure then matches
   the accounts and does not move when rates move.
2. **The currency is always shown** on every tile and axis (`ZMW 85,000`,
   not `85,000`).
3. **Where the real currency matters, show it by currency too.** For money
   someone must collect or pay (receivables, payables, overdue) and for cash
   and bank, a "by currency" line under the base total:
   `ZMW 312,400 total · USD 9,800 · ZMW 61,000`. A clerk chasing a debt
   needs to know it is 9,800 dollars, not its kwacha value.
4. **Cash and bank balances stay in each account's own currency**, with the
   base-currency total beside them, labelled.
5. **A missing rate is not a zero.** If a document has no usable rate, show
   `—` with a warning naming the currency to set up, and leave it out of
   the total rather than counting it at 1.
6. **Optional view in USD** (D-DB-6): a "Show in USD" switch converting the
   base totals at the latest rate, labelled "estimate at today's rate". Never
   the default and never used for exports or accounts.

**Tests:** a fixture company with base ZMW, one USD invoice at a known rate
and one ZMW invoice; assert the base total, the by-currency breakdown, that a
later rate change does not move the historical total, and that a missing rate
shows `—` and is excluded.

### DB-8 Sales that start as an invoice (user, 2026-11-19)

TRACE365 invoices directly from Invoices, with no quotation or sales order,
so Sales and the Sales revenue tile showed nothing while invoices were being
paid. Decided:

- **Both ways of working are first-class.** Quote first (Sales → Quotation →
  Order → Invoice) or invoice straight away (Invoices → New invoice); neither
  should look like "nothing happened".
- **Revenue counts invoices.** The dashboard's revenue figure is invoiced
  sales, whether or not an order came first (posted customer invoices less
  credit notes, company currency).
- **Sales shows invoiced work too.** A "Recent invoices" (or "Sales without an
  order") view inside Sales, so a direct invoice is visible there.
- **The guides say which door to use:** "If you agree a price first, start in
  Sales → Quotations; if you just bill, start in Invoices → New invoice."

*Progress 2026-11-20:*
- v1.13.0 shipped the invoiced Revenue tile.
- That tile's daily chart failed on PostgreSQL (Sentry DEKAERP-1X). It
  blanked the Sales dashboard and the Overview's sales section.
- Hotfix v1.13.1 (user: "build it as a hotfix") does two things:
  - fixes that chart;
  - adds invoices made without an order to top products, revenue by
    category, top customers, salespeople, the monthly chart and the Sales by
    product report.

  An invoice made from an order is still counted once, through its order.
  The rule lives in one place: `Systems365\Sale\Support\DirectInvoices`.
- *Done 2026-11-22 (v1.16.1):* invoices sit inside Sales as an "Invoices" tab, which is the "Recent invoices" view this asked for. *Superseded 2026-11-23 (user, hotfix v1.16.6):* the invoices are back under the Invoices sidebar entry, first, because that entry had come to open Bank Accounts. Still open: the guide wording.
- Still open: the top-customers count column, labelled "Orders", now also
  counts direct invoices. Rename it ("Sales") with DB-1.

Also found on TRACE365's Overview (2026-11-19), to fix in DB-2/DB-3: the
"Money in and out" chart's "This period" ends yesterday, so a payment made
today is missing from it (*done 2026-11-19, v1.12.5:* the chart reads
payments by payment date; invoices `OverviewTest` "charts money in and out
on the day each payment was made" pins today's payments); the Logistics tab is absent although Logistics is
granted; "Cash at bank GHS 0" after a payment, because the payment sits in
the outstanding account until reconciled, needs a plain explanation.

### DB-9 Reference designs from TRACE365 (2026-11-23, user)

TRACE365 shared five reference screens (sales dashboards, an invoice list and
an invoice summary). Compared with what DEKA shows today:

| Pattern in the references | DEKA today | Action |
| --- | --- | --- |
| Figure cards: icon chip, value, trend pill "+2.3% vs last month", sparkline | Built (DB-4 headline stats, trend caption, daily line) | Keep. Restyle the trend as a coloured pill beside the value, as in the references |
| Main chart with a Daily / Weekly / Monthly / Yearly switch | Bucket chosen automatically from the period (DB-1) | Add the switch on the main chart only, defaulting to the automatic bucket |
| Money in vs money out as paired bars, both totals above the chart | Cash flow chart on Invoices (OverviewCashFlowChart) | Show the two totals and their trends above the bars |
| Ring with the total in the middle and a legend listing count, amount and % | Rings exist (customer revenue, vendor spend) with plain legends | Total in the centre; legend rows "name · count · amount · %" |
| Status tiles (Packed / Shipped / Delivered / Invoiced) | Logistics tiles; Sales has none | Sales "order activity" tiles: to deliver, delivered, to invoice, invoiced, each linking to its filtered list |
| "Needs attention" panel (deadlines, issues) | Built on the Overview (attention items) | Keep; add overdue invoices due this week and failed deliveries |
| Recent orders table with status pills and "View all" | Top lists with links, no "View all" button | Add a "View all" header button on every dashboard list |
| Top products with a share bar | Built (share bars, DB-4) | Keep |
| Activity heatmap by weekday and hour | None | Later, with POS (#9): only useful with counter sales |
| Customer retention line, units returned | None | Out of scope until returns and loyalty exist |

Order: the ring legend and centre total, then the trend pill, then the chart
switch and "View all", then Sales order-activity tiles. Each restyle keeps the
DB-2 agreement tests green; none changes a figure.

*Mockup 2026-11-24, awaiting the user* (same private canvas as DB-4,
board "Sales with the DB-9 restyle (proposed)",
https://claude.ai/artifact/Vb2sAQt6XW1N7agK78eAdG#artboard-SalesDB9, example
figures only). Five decisions on the board's note: figure cards with icon,
trend pill and sparkline; the chart's Day/Week/Month/Year switch with both
totals above the bars; ring with a centre total and count · amount · %
legend; an "Order activity" row (today's state, each tile opening its
list); "View all" and status pills on every list. No code before the
answer, as for DB-4.
*Decided 2026-11-24 (user): build all four* (figure cards, chart switch, ring
and legend, order activity with "View all"), Sales first, then Invoices and
Purchases.

*Built 2026-11-24 (develop, unreleased):*
- Figure cards: `BuildsDashboardStats::trendDescription()` renders the change
  as a pill whose text carries ▲/▼ (never colour alone), every part escaped;
  CSS in support `dashboard.css`. Sales and Purchases headline cards use it
  and get the icon chip.
- Chart switch: `DashboardPeriod::rollUp()` takes a unit (day, week, month,
  year; anything else falls back to automatic), options in
  `DashboardPeriod::groupingOptions()`, on Filament's chart select. Main
  charts: Sales `MonthlySalesChart` (now a zero-filled daily series rolled
  up, heading "Sales over time"), Purchases `PurchaseTrendWidget`, Invoices
  `OverviewCashFlowChart`. *Superseded:* the cash chart's DB-4 "vs previous
  period" line toggle; the comparison is now both totals with trend pills in
  its description (Blade, so it follows the filters), and the chart is
  paired bars. `RevenueOverTimeWidget` is on no page and was left alone.
- Rings: `HasChartTheme::ringDetails()` puts the centre total and the
  "amount · %" legend rows in the dataset; `dashboard-charts.js`
  (`dashboardChartRingLegend`, centre text) reads them from the data. Root
  cause fixed on the way: Filament's `updateChartData` sends only data, so a
  centre total in the options stayed at the first period after a filter
  change. Count per slice left out: the rings are net amounts (credit notes
  deducted), so a count needs a second rule.
- Order activity: `Sale\...\Widgets\OrderActivityWidget`, the period's
  confirmed orders split into to deliver, delivered, to invoice, invoiced,
  borrowing `SaleStatsOverview`'s permission; tiles open new `ListOrders`
  presets (`to_deliver`, `delivered`, `invoiced`) or `to_invoice`.
  Period-scoped like every other figure, not "today's state", so it agrees
  with the filters.
- "View all": `HasDashboardEmptyState::viewAllActions()` on the five record
  lists (orders, quotations, invoices, bills, RFQs), only when the
  resource's `canViewAny()` allows. *Completed the same day:* the customer
  and product lists (Sales), and purchase orders, vendors and purchased
  products (Purchases) too; vendor rows now open the vendor. Status pills
  needed no change: every status column on these lists is already a badge
  coloured by its enum (`HasColor`), or by an explicit match for Sales'
  invoice status.

### DB-10 Fewer Overview tabs (user, 2026-12-13) — built (hotfix, user: "push the dashboard as hotfix when done")

**Request (user, 2026-12-13):** "on the main dashboard apart from the All
section, group sales and purchases to one page, and also all under
operations. Accounting stands on its own."

**Today:** the Overview shows All plus one tab per module that registers a
section through `OverviewRegistry` (Accounting, Inventory, Invoices,
Logistics, Projects, Purchases, Recruitment, Sales), so a company with every
module sees nine tabs.

**Target:** four tabs at most.

| Tab | Sections inside |
|---|---|
| All | every section the user may see (unchanged) |
| Sales & purchases | Sales, Purchases, Invoices (recommended; see open question) |
| Operations | Inventory, Logistics, Projects, Recruitment, and any later operational module |
| Accounting | Accounting alone |

**How (proposed):**

- Each module keeps registering its own section, but names a **group**
  (`sales-purchases`, `operations`, `accounting`) in
  `OverviewRegistry::register()`. No module names another, the rule of the
  Overview board (protected decision "Overview All tab board").
- The tabs become groups. A group tab shows only when the user may see at
  least one of its sections, and lists only those sections, each through its
  own `canViewAny()` (as the tabs do today). The money switch
  (`DashboardAccess::mayViewMoney()`) still hides the money sections inside
  a group; a group left with none is hidden.
- A group tab lays out its sections the way All does (headline figures,
  then charts, stats and lists), not as one long stack per module, and
  keeps All's limit on components per update (Sentry DEKAERP-16).
- Old links keep working: `?section=sales` opens the group that holds Sales.
- Every module dashboard page (Sales, Purchases, Inventory, ...) stays as it
  is; this changes only the Overview's tabs.

**Decisions (user, 2026-12-13):**

- DB-10-D1: Invoices goes with Sales & purchases.
- DB-10-D2: the Overview still opens on All.
- DB-10-D3: a group tab is laid out like All (every module's headline
  figures first, then charts, stats and lists), not module by module.
- DB-10-D4: mockup first; no code until the user approves it.

**Tests:** a tab per group, shown only with a visible section inside; a
user with only Purchases sees "Sales & purchases" with Purchases alone; the
money switch empties and hides a money-only group; `?section=` opens the
right group; the All tab is unchanged (invoices `OverviewTest`).

**Mockup approved (user, 2026-12-13):** the proposal board of the artifact
"DEKA Overview tabs", with only two things taken from today's Overview: the
quote → order meter and the Invoices & bills block (paid/open/overdue split
and the Overdue / Due this week / All open switch).

**Built (2026-12-13):**

- `OverviewRegistry::register(..., group:)`; `GROUPS`, `groups()` (the
  user's groups with only their visible sections, empty groups dropped) and
  `groupOf()`. A module that names no group is Operations. Sales, Purchases
  and Invoices name `sales-purchases`, Accounting names `accounting`;
  Inventory, Logistics, Projects and Recruitment need no change.
- `Overview`: `selectGroup()`, `activeGroup()`; `selectSection()` and
  `?section=` open the section's group. `filters['sections']` stays the list
  of section keys, so filters, widgets and old links work unchanged.
- A group holding Sales, Purchases or Invoices leads with `OverviewBoard`
  scoped to the group (panels, Needs attention via
  `attentionItems($only)`), which carries the approved meter and Invoices &
  bills block; the money in and out chart is not repeated below it. Other
  groups lead with "At a glance". Then charts, stats and lists, as before.
- Six grid columns only when every section in the tab is laid out on six.
- The tab names the modules inside it (small line under the label).
- The component cap is 100 since DEKAERP-16 (`config/livewire.php`), so the
  largest tab (Sales & purchases, about 21 widgets) fits.
- The proposal's visual refresh was outside DB-10 and is now captured in
  DB-11; no visual work was included in the tab change.

### DB-11 Production Overview refinement (user, 2026-12-22) — planned, not built

**Basis:** read-only production inspection with the test admin account. The
Overview loaded at `/admin/overview` with no browser console or page errors.
At 390, 768 and 1440 px the document had no horizontal overflow. On mobile,
the section tab strip is wider than its viewport (666 px of tabs in 358 px),
and the date comparison text is truncated. The mobile “Show / hide details”
control hides charts and detailed stats, while the Across the Company module
cards remain and stack into a long page. The production YTD data also showed a
cash-flow chart with one visible non-zero month. The top greeting block uses a
large clock and takes significant space before the dashboard content.

**Goal:** refine the existing dashboard's visual hierarchy and responsive
experience while preserving its metrics, permission checks, company scoping,
filter semantics and refresh limits. This is an evolution of the existing
Overview, not a replacement or a new charting dependency.

**DB-11-A — Compact the welcome area**

- Reduce the greeting block's vertical footprint; make the clock secondary or
  remove it if it does not help a dashboard task.
- Keep the company/date context and existing quick actions visible, with a
  clear primary action and consistent button sizing.
- Bring the first useful dashboard metrics higher in the initial viewport.

**DB-11-B — Improve phone navigation and period context**

- Keep the selected section easy to identify in the horizontally scrollable
  tabs; retain the existing fade cue and ensure it remains visible in both
  themes, with keyboard focus and selected state clear.
- Prevent the selected period and comparison from silently truncating. Use a
  compact two-line or otherwise responsive treatment that still names both
  date ranges.
- Make the detail toggle's effect clear and consider including Across the
  Company cards in its collapsed state so the control materially shortens the
  phone view. Preserve access to every card and its link when expanded.
- Check quick actions, filter access and long translated labels at narrow
  widths; keep the existing no-page-overflow behavior.

**DB-11-C — Improve content hierarchy and action priority**

- Distinguish time-sensitive operational or financial work from setup
  suggestions in Needs attention. A company-logo reminder should not compete
  visually with overdue or failed work; keep all items linked to their next
  step where the user has permission.
- Order the first-screen information around decisions and actions, then
  supporting charts and Across the Company summaries. Do not remove or change
  metric meaning without a separate decision.
- Make each card's purpose, reporting period and destination clear without
  adding duplicate labels.

**DB-11-D — Refresh the visual system and aesthetics**

- Establish a consistent dashboard scale for page and card headings, metric
  labels, values, supporting text, spacing, card padding, borders and corner
  radii across the Overview board and module cards.
- Strengthen hierarchy through typography, spacing and restrained surface
  contrast. Reduce the sense of many equally weighted dark panels while
  retaining the existing DEKA amber brand accent and Filament design language.
- Use semantic color consistently for status and trend meaning; do not use
  color as the only signal. Keep decorative gradients and chart colors from
  competing with urgent states.
- Check muted text, links, focus rings, badges and chart labels against WCAG
  2.2 AA contrast targets in light and dark themes. Prefer logical CSS
  properties so spacing and borders work in RTL layouts.
- Keep compact numbers tabular, align card actions consistently, and ensure
  long amounts, labels and translations wrap without clipping.

**DB-11-E — Give sparse charts honest context**

- Define and display distinct states for no records, a measured zero and a
  very small number of records. Do not draw or imply a meaningful trend from
  one observation.
- For a sparse period such as the production cash-flow view with one active
  month, explain the limited data or use a restrained point/column treatment
  with a clear accessible summary.
- Preserve chart data, currency and date-filter semantics; add no new chart
  library for presentation alone.

**DB-11-F — Verify the refined experience**

- Review the Overview at desktop, tablet and phone widths, in light and dark
  themes, with both sparse and populated test data.
- Check keyboard operation and visible focus for tabs, period controls,
  filters, detail toggle and card links; check chart summaries with assistive
  technology and verify RTL/localized long-label layouts.
- Verify collapsed and expanded phone states, no page-level horizontal
  overflow, loading/empty/permission-hidden states, and no change to tenant or
  financial visibility gates.
- Run the relevant existing dashboard tests and add focused assertions only
  for new or changed behavior. Review screenshots as a visual check; they do
  not replace tests.

**Likely implementation areas (confirm after inspecting current code):**
`plugins/systems365/invoices/src/Filament/Pages/Overview.php`,
`plugins/systems365/invoices/src/Filament/Widgets/OverviewBoard.php`,
`plugins/systems365/invoices/src/Filament/Widgets/OverviewModuleCards.php`,
their Blade views under `plugins/systems365/invoices/resources/views/filament/`,
the relevant shared dashboard CSS in `plugins/systems365/support/resources/css/`
and `resources/views/vendor/filament-panels/livewire/topbar.blade.php`, plus
affected translations and tests. Keep changes localized to the owning package
where practical.

**Implementation order:** DB-11-A/B first (first-screen and phone behavior),
then DB-11-C/D (action hierarchy and styling), then DB-11-E and the full
verification pass. Mock up any material reordering or visual direction before
changing the shipped layout; keep individual changes small and reversible.

## Verification for every package

- Pest: known totals, a foreign-company row that must not count, and the
  permission and module gates.
- Browser: the dashboard at 1440 px and 390 px, light and dark, empty
  account; tooltips, date picker, filters. If no browser tool is available,
  say so in the handoff.
- Screenshots are reviewed but never stand in for the tests.

## Decisions taken (user, 2026-11-19)

- **D-DB-1** A trend shows "New" or the absolute change, neutral colour,
  when the previous period was 0 or had fewer than 5 records.
- **D-DB-2** Lower is better (rise shown red): overdue receivables, open
  bills and payables, costs and expenses, late shipments.
- **D-DB-3** Order for DB-4: Overview, Invoices, Sales, Purchases, then the
  rest.
- **D-DB-4** Inventory: shared-helper changes only; its layout stays with
  the Inventory developer (#5).
- **D-DB-5** By-currency breakdown under the base total for receivables and
  overdue, payables, cash and bank, **and revenue** (wider than suggested).
- **D-DB-6** Offer "Show in USD", off by default, labelled as an estimate at
  today's rate, never in exports.
- **D-DB-7** The `JournalChartWidget` mixed-currency sum is fixed **with the
  plan**, not as a hotfix. It is DB-7's first change.
- Queue position: 4, right after the resource restructure.

## Decisions as originally proposed

- **D-DB-1** Small-base rule: below what previous value does a tile show
  "New" or an absolute change instead of a percentage? Suggested: previous
  value 0, or fewer than 5 records.
- **D-DB-2** Which metrics are lower-is-better (colour inverted)? Suggested:
  overdue receivables, open bills, costs, late shipments.
- **D-DB-3** Order of dashboards for DB-4. Suggested: Overview, Invoices,
  Sales, Purchases, then the rest.
- **D-DB-4** Inventory dashboards: leave to the Inventory developer (#4), or
  include the shared-helper changes only? Suggested: shared helpers only.
- **D-DB-5** Which figures get the "by currency" breakdown? Suggested:
  receivables, payables, overdue, cash and bank. Revenue and costs stay as
  one base-currency total.
- **D-DB-6** Offer the optional "Show in USD" estimate view? Suggested: yes,
  off by default, labelled as an estimate, not in exports.
- **D-DB-7** Fix the `JournalChartWidget` currency sum now as a hotfix
  (it shows a wrong figure for mixed-currency companies), or with the plan?
  Suggested: hotfix, since a client sees a wrong number.

## Out of scope

New metrics or reports, a new chart library, changing what a metric counts,
and the Inventory dashboard work owned by plan #5.
