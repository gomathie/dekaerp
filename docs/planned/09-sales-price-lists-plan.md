# Sales price lists (UF-010)

Status: **built and merged into develop 2026-12-16** (552053728), unreleased: it ships with v1.24.0, held until the investor demo is over. *Superseded:* "built 2026-12-14, uncommitted on `feature/water-factory`". Move to completed once it is in production. Answers: PL-Q1 (b)
invoices, quotations and sales orders, invoices first; PL-Q2 (a) a list in
another currency is not used, the product price applies and the line says
why; PL-Q4 (a) Company Admin and Sales Manager edit, everyone who sees
products views; PL-Q3, PL-Q5 to PL-Q10 as recommended ("Accept all").
*Superseded 2026-12-14:* UF-042 has shipped. PL-3 through PL-8 are built on
`feature/water-factory` so wholesale prices fill in. History: UF-010 decided
2026-12-01 "plan, then build"; 2026-12-11 "write the design document now".

Drafted 2026-12-11. Source finding: UF-010 in
`docs/upstream-fix-adoption-plan.md`. Upstream reference: AureusERP
PR #1568 (merged 2026-09-17, 84 files, about 4,150 lines added).

## Why

A client that sells to wholesalers, distributors and walk-in buyers keeps
several prices for the same item. Today the clerk retypes the price on every
line, from memory or a spreadsheet. That is slow and gives wrong prices.
Zoho Books, where most of our African clients come from, has price lists,
so clients moving from Zoho expect them.

The goal is simple: pick the customer, add a product, and the line opens at
that customer's price. The clerk can still change it.

## Current state

### Code (read on 2026-12-11)

Products plugin (`plugins/systems365/products`):

- Three tables exist, all from upstream and all listed in
  `ProductServiceProvider::hasMigrations()`:
  - `products_product_price_lists`: name, currency (required), company,
    `is_active`, sort. Model `PriceList`, uses `BelongsToCompany`.
  - `products_price_rules`: name, currency, company, soft deletes. Model
    `PriceRule`, uses `BelongsToCompany`. Not linked to price lists.
  - `products_price_rule_items`: rule lines (apply to product or category;
    base list price, cost or another rule; type percentage, formula or
    fixed; minimum quantity; dates; markup, discount, rounding, margins).
    `product_id` and `category_id` are both NOT NULL, and the row points at
    `products_price_rules`, not at a price list.
- `PriceListResource` (Filament) is a stub: hidden from the menu, an
  **empty form**, a four-column table. Shield permissions exist
  (`view_any_product_price::list` and the rest, plus reorder).
  `PriceListPolicy` checks the permission and the Products module
  (`ChecksProductsEntitlement`).
- A JSON resource `Http\Resources\V1\PriceListResource` exists but no route
  uses it.
- `CompanyIsolationTest` already pins that one company cannot see another's
  price list.

**Nothing reads a price list or a price rule when pricing a line.** Not
quotations, sales orders, invoices, the item search, the API or the Zoho
import. There is no point-of-sale plugin; "New direct sale" is the invoice
form, so it follows the invoice.

How line prices are set today:

| Where | Rule today |
| --- | --- |
| Quotation / sales order form (`QuotationResource::calculateUnitPrice()`) | First a **vendor** price from `products_product_suppliers` for the same partner, currency and quantity; else the product sale price (or cost if no sale price); then the unit of measure. Not converted to the order currency when a product is picked. Changing the order currency converts every line (`afterCurrencyUpdated()`). |
| Customer invoice form (`InvoiceResource::calculateUnitPrice()`) | Product sale price (or cost), unit of measure, then converted from the company currency to the invoice currency; no rate means a warning and no conversion, never 1:1. |
| Item search (`HasLinesWithoutProduct::itemSearchResults()`) | Shows the product's own sale price beside its name. |
| Sales order API (`OrderController`, `OrderRequest`) | `lines.*.price_unit` is **required**; stored as sent. |
| Invoice API (`InvoiceRequest`) | `invoice_lines.*.price_unit` is **required**; stored as sent. |
| Invoice from an order (`Invoicer`) | Copies the order line's `price_unit`. |
| Order from an invoice (`OrderFromInvoice`) | Copies the invoice line's `price_unit`. |
| `OrderCalculator` | Recomputes totals from the stored `price_unit`; never looks up a price. |

Found while reading (RELATED): the quotation form's vendor-price branch is
an upstream leftover. When the customer is also a supplier of that product
in the same currency, the sales line opens at the **purchase** price.
Production has no supplier price rows today, so no document is affected.
PL-6 replaces this branch with the resolver.

### Production (read-only counts, 2026-12-11)

| What | Count |
| --- | --- |
| Price lists (`products_product_price_lists`) | 0 |
| Price rules (`products_price_rules`) | 0 |
| Price rule items (`products_price_rule_items`) | 0 |
| Vendor prices (`products_product_suppliers`) | 0 |
| `price_list` columns on partners or sales orders | 0 |
| Companies | 11 (4 base currencies) |
| Sales orders | 33 in 4 companies, 2 in another currency than the company's |
| Sales order lines | 56 |
| Customer invoices | 102 in 5 companies, 4 in another currency |
| Live products | 61, none shared (all have a company) |

So there is no price-list data to move. The migration risk is in the schema
change, not in data. Customer invoices are used three times as often as
sales orders, so invoices matter most.

## What upstream built (PR #1568), in short

- Drops `products_price_rules` and links rule items straight to a price
  list (`price_list_id`, `base_price_list_id`); product and category become
  optional; adds `price_max_margin`. The down migration recreates the old
  table **empty**, so it is not a real rollback once data exists.
- A `PriceListResolver` service: finds the best rule by product, category
  (with parents), minimum quantity and dates; bases it on sale price, cost
  or another list (depth-limited); applies fixed, percentage or formula
  (discount, rounding, surcharge, min/max margin); converts currency.
- `partners_partners.price_list_id`: one default list per contact.
- `sales_orders.price_list_id`. Picking a list on a quotation **sets the
  order currency to the list's currency and reprices every line**.
  Picking the customer fills the list.
- A **global** `enable_price_lists` product setting.
- Price list CRUD API, order API accepts `price_list_id`, about 1,300
  lines of tests.

What we do not take, and why:

- The global switch. One company's choice would change every company
  (project rule: per-company switches never live in the shared settings
  store).
- The currency sync. It overrides `DocumentCurrency` and the sale currency
  question (protected decisions of 2026-11-23, 2026-11-24 and 2026-12-05).
- Repricing every line on a list change. It overwrites prices the clerk
  typed.
- `price_list_id` on the partner row. Contacts can be shared
  (`company_id` null), and a list belongs to one company, so a single
  column cannot hold "this customer's list in company A".
- Converting the base price from the **default** company's currency
  (`default_currency_id()`). In this fork the document's company decides.
- The formula engine, list-on-list bases and category rules in the first
  version. They are hard to explain and nobody has asked for them.

## What Zoho Books offers

From Zoho's help pages; to be confirmed in a view-only look at HiTrace's
Zoho before PL-3 (no data copied, as for invoice parity plan).

- **Sales and purchase price lists.** We plan sales only.
- **Markup or markdown by a percentage** of every item's rate, with a
  rounding choice.
- **Individual rates per item**, in a chosen currency, optionally with
  **volume ranges** (a lower rate from a quantity up).
- A price list is **linked to a customer**, and can also be picked on a
  quote, sales order or invoice.
- An option to show the difference as a **discount** on the line instead
  of a lower rate.

## Scope

**First version (MVP):**

1. A price list belongs to one company. Two kinds:
   - **Percentage**: markup or markdown of every product's sale price.
   - **Per item**: a fixed unit price per product, in the list's currency,
     with optional minimum quantities (volume tiers).
2. Each customer can have one price list per company.
3. On customer invoices (including New direct sale) and on quotations and
   sales orders, a new line opens at the price the resolver gives.
4. The API fills a missing line price the same way.
5. Screens to create, edit, archive and assign price lists.

**Later, only if a client asks:** category rules, date windows, cost-based
and list-on-list pricing, formulas, "show as discount", purchase price
lists, importing Zoho price lists, syncing them to Zoho Books.

## Proposed decisions

Each is for approval. Once approved, each becomes a why-comment, a pinned
test, a change-log entry and, where marked, a protected decision.

- **PL-D1. One company per price list.** Every list has a company. No
  shared (null-company) lists. `BelongsToCompany` already stamps the
  company and refuses a write into a company the user is not a member of.
  The resolver re-checks: a list whose company is not the document's
  company is ignored, whoever acts (the super-admin `Gate::before` skips
  policies). *Protected.*
- **PL-D2. One rule, one place.** `Product\Services\PriceResolver` is the
  only code that decides a line's starting price. The invoice form, the
  quotation form, the item search label and both APIs call it. No form
  keeps its own price lookup. *Protected.*
- **PL-D3. Order of precedence.**
  1. A price the person typed on the line (or sent in the API) wins.
  2. Else the customer's price list in the document's company, if active
     and usable for the document's currency.
  3. Else the product's sale price, as today (cost if no sale price),
     converted to the document currency the way each form does today.
- **PL-D4. Never reprice what is done.** The resolver runs only while a
  line is being added or edited on a draft quotation, draft order or draft
  invoice. `OrderCalculator`, `Invoicer`, `OrderFromInvoice`, the Zoho
  import and the Zoho sync keep copying the stored price. A confirmed
  order, a posted invoice and every line already saved keep their price
  when a list changes. *Protected.*
- **PL-D5. A price list never changes the document's currency.** The
  currency still comes from `DocumentCurrency` and the sale currency
  question. The list only gives a price in that currency:
  - Percentage list: the product's sale price, converted exactly as today
    (document's rate; no rate means a warning, never 1:1), then the
    percentage.
  - Per-item list: used only when its currency equals the document's.
    Otherwise the line falls back to step 3 and the form says why (see
    PL-Q2).
  *Protected.*
- **PL-D6. Customer assignment lives in Products, per company.** A new
  table `products_partner_price_lists` (`company_id`, `partner_id`,
  `price_list_id`), unique on (`company_id`, `partner_id`). It is shown on
  the contact form through `PartnerSchemaRegistry`, so Partners never
  references Products. A shared contact can have a different list in each
  company. The assignment is checked to be in the list's company.
- **PL-D7. A changed customer or currency on a draft never reprices
  silently.** Lines already on the draft keep their price. New lines use
  the new customer's list. If the draft has lines, a notice offers
  "Apply Wholesale prices to 3 lines" (list name and count). That button reprices only product
  lines and only on a draft. Currency changes keep today's behaviour
  (`afterCurrencyUpdated()` converts the lines).
- **PL-D8. Record which list priced a document.** `sales_orders` gets a
  nullable `price_list_id` (Sales migration) and `accounts_account_moves`
  gets one (Accounts migration; Accounts already depends on Products).
  Both are set by the form or API from the resolver, never fillable from
  a request, and shown read-only on the document.
- **PL-D9. No per-company on/off switch.** A company with no price lists
  sees no change. The Price lists menu shows to anyone with
  `view_any_product_price::list` in a company that has Products. This
  avoids a switch that could be set in the shared settings store by
  mistake.
- **PL-D10. Rounding.** Results are rounded to the currency's decimals,
  the same as today. Zoho-style "round to nearest 5" waits for a client.

## The resolver

`Systems365\Product\Services\PriceResolver::resolve(...)` returns a small
result object: `price`, `source` (`typed`, `price_list` or `product`),
`price_list_id` and a short `reason` when a list was skipped.

Inputs: product, quantity, unit of measure, document company, document
currency, document date and rate, customer id, and the typed price if any.

Rules:

1. Read the customer's assignment and the list past the global scopes,
   filtered explicitly by the document's company (an event or API call can
   run under another company's session; project rule on scoped reads).
2. Skip a list that is archived, in another company or (per-item) in
   another currency.
3. Per-item: take the row for this product with the highest minimum
   quantity that is not above the line quantity (quantity in the product's
   unit, then converted to the line's unit, as today).
4. Percentage: product sale price, converted to the document currency with
   the existing conversion, then `× (1 + percent / 100)`; a markdown is a
   negative percent, never below 0.
5. No match: the product price, unchanged from today.

It writes nothing. It never reads the request.

## Data model and migration

Products plugin, new migration (listed in `hasMigrations`):

- `products_product_price_lists`: add `kind` (`percentage` or `per_item`,
  default `per_item`), `percentage` (decimal 8,4, nullable), soft deletes
  for archiving. `company_id` becomes NOT NULL **only after** checking
  there are no rows without a company (production has 0 rows).
- `products_price_rule_items`: add `price_list_id` (FK, cascade), make
  `product_id`, `category_id` and `price_rule_id` nullable. MVP rows use
  `price_list_id`, `product_id`, `fixed_price`, `min_quantity`. Other
  columns stay for later; nothing reads them.
- New `products_partner_price_lists` (PL-D6).
- `products_price_rules` is left in place (PL-Q10).

Sales and Accounts: one migration each for `price_list_id` (PL-D8),
nullable, FK with `nullOnDelete`.

Safety:

- Every migration first counts rows that would break it and stops with a
  clear message if any exist, instead of guessing.
- `$table->...->change()` is avoided for enums (PostgreSQL cannot change
  an enum in one statement); plain `ALTER COLUMN ... DROP NOT NULL` is used.
- No tenant rows are written, so the read-only company guard is not
  involved.
- Rollback (`down`): drops the new table and columns and restores NOT NULL
  only when no row would violate it; otherwise it stops and says why.
- Rehearsal: on a local copy with production's **schema** and synthetic
  rows in the same shape (never client data on a laptop): migrate, run the
  new tests, roll back, migrate again. Then `MigrationRegistrationTest`.
  After the deploy, a read-only production query confirms the columns.

## API

All changes are additive.

- Sales order and invoice create/update: `price_unit` becomes optional on
  a line with a product. Missing means the resolver price. Sent means kept
  as sent (PL-D3 step 1). A line without a product still needs a price.
  Existing clients that always send a price see no change.
- `OrderResource` and the invoice resource gain a read-only
  `price_list_id`.
- A read-only price-list index and show endpoint (with rows) in the
  Products API routes (exact path to follow the existing products routes),
  behind the
  existing Products entitlement middleware and the Sanctum read ability.
  Create/update over the API waits (PL-Q8).
- Scribe annotations and `.scribe/endpoints` are updated in the same
  change.

## Permissions and who may do what

- Existing Shield permissions on `PriceListResource` stay
  (`<affix>_product_price::list`). The page name check is asserted against
  `FilamentShield` output, as the Reports pages do.
- Create, edit and archive lists: Company Admin, and the Sales Manager
  template through `RoleTemplateProvisioner::EXTRA_PERMISSIONS`, given to
  existing Sales Manager roles once by its own migration (PL-Q4).
- Assign a list to a customer: anyone who may edit that contact **and**
  view price lists. The list offered is only the contact's company's
  (or, for a shared contact, the current company's).
- Using a list on a document needs nothing extra: it is the starting
  price, and the clerk can already type any price.
- Fail closed: a list the user cannot see is not offered; the service
  re-checks company and membership whatever the screen did.

## Screens

- **Price lists** under Sales › Configuration and Invoices ›
  Configuration (same resource). Form: name, currency, kind; percentage
  field, or a repeater of product, minimum quantity and price. Split form,
  infolist and table files, as new resources must be.
- **Contact form**: "Price list" select, contributed by Products.
- **Invoice and quotation forms**: under the customer, a read-only line
  "Prices from: Wholesale (USD)" when a list applies, or the reason it
  does not ("Wholesale is in USD; this invoice is in GHS").
- **Item search**: the label shows the customer's price, not the product
  price, when a list applies.
- Phone layout follows the existing list cards; every new string in every
  locale file, with `\'` for apostrophes and `php -l` on each file.

## Test plan

Products:

- `Workflows/PriceResolverTest`: "uses the product price when the customer
  has no price list"; "uses a per-item price from the customer's list";
  "takes the highest volume tier the quantity reaches"; "applies a
  percentage markup and a markdown to the converted sale price"; "ignores
  a per-item list in another currency and says why"; "ignores another
  company's list even for a super admin"; "ignores an archived list";
  "keeps a typed price"; "never returns a negative price".
- `Workflows/PriceListCompanyTest`: "refuses a list in a company the user
  is not a member of"; "refuses assigning another company's list to a
  contact"; "gives a shared contact a different list in each company".
- `Filament/PriceListResourceTest`: create, edit, archive, per-item rows;
  "generates the price list permissions Shield expects".
- `API/V1/PriceListTest`: list endpoint, company scope, entitlement.

Accounts:

- `Workflows/InvoicePriceListTest`: "opens a new invoice line at the
  customer's list price"; "keeps line prices when the customer changes on
  a draft"; "applies the new list only when asked"; "never reprices a
  posted invoice"; "records the price list on the invoice".
- API `InvoiceTest`: "fills a missing line price from the customer's
  price list"; "keeps a price that was sent".

Sales:

- `Workflows/QuotationPriceListTest`: same cases as invoices, plus
  "does not use a supplier price for a customer" (the vendor-branch
  defect); "keeps the list price on the invoice made from the order".
- API `OrderTest`: the two API cases above.

Support: `Plugins/MigrationRegistrationTest`; regenerate
`Structure/fixtures/products.json` from the **full** Products suite only.

Each package runs its own suite on its own database
(`aureuserp_testing_wp12`).

## Risks

- **Wrong price on a real document.** Mitigated by PL-D3/PL-D4: typed
  prices win and nothing saved is ever repriced; the "Prices from" line
  shows what happened.
- **Currency mistakes.** Mitigated by PL-D5: no new conversion rule; the
  per-item list is used only in its own currency.
- **Cross-company leak.** Mitigated by PL-D1, PL-D6 and explicit company
  filters in the resolver; tests above.
- **Form performance.** One extra query per line change; the resolver
  loads a list's rows once per request.
- **Upstream merges.** Our schema differs from PR #1568. Upstream fixes in
  this area are ported by hand, as for every other fork difference.
- **Shield snapshot fixture.** Regenerated from the full suite only.

## Work packages

| # | Package | Size | Status |
| --- | --- | --- | --- |
| PL-0 | Approve decisions; view-only look at Zoho price lists (HiTrace) | S | waiting for the user |
| PL-1 | Migrations, models, rollback, rehearsal on a production-shaped copy | M | built 2026-12-13, uncommitted; rollback rehearsed |
| PL-2 | `PriceResolver` and its tests | M | built 2026-12-13, uncommitted |
| PL-3 | Price lists screens, permissions, Sales Manager extra, translations | M | built 2026-12-14, uncommitted |
| PL-4 | Customer assignment table and contact-form contribution | S | built 2026-12-14, uncommitted |
| PL-5 | Customer invoice form and item search (also New direct sale) | M | built 2026-12-14, uncommitted |
| PL-6 | Quotation and sales order form; remove the vendor-price branch | M | built 2026-12-14, uncommitted |
| PL-7 | API: optional `price_unit`, `price_list_id`, read endpoint, Scribe | M | built 2026-12-14, uncommitted |
| PL-8 | Guide article, change log, CHANGELOG "Unreleased", protected decisions | S | built 2026-12-14, uncommitted |

Order: PL-1 → PL-2 → PL-3 and PL-4 → PL-5 → PL-6 → PL-7 → PL-8. PL-5 comes
before PL-6 because invoices are where clients price most.

## Handoff, 2026-12-13 (PL-1, PL-2)

Built while the user was away ("all decisions on you"), on develop, not
committed. Monthly release (PL-Q9). Test database `aureuserp_testing_wp12`.

- Products migration `2026_12_13_000001_add_customer_price_lists` (listed in
  `hasMigrations`): list `kind`, `percentage`, soft deletes; rule items get
  `price_list_id` and nullable product, category and rule; new
  `products_partner_price_lists`. `down()` refuses while list rows exist.
- Models: `PriceList` (kind cast, soft deletes, refuses no company),
  `PriceListItem` (the list rows of `products_price_rule_items`, takes its
  list's company, refuses another company's product), `CustomerPriceList`
  (takes its list's company, refuses another company's contact).
- `Product\Services\PriceResolver` + `ResolvedPrice`, as in "The resolver".
  List prices are rounded with the document currency's own rounding.

Differences from the text above, and why:
- `company_id` on price lists is required by the model, not by a database
  NOT NULL: the column's foreign key is `nullOnDelete`, so NOT NULL would
  make deleting a company fail. The resolver ignores a list of any other
  company, so a null one is never used either.
- The `price_list_id` columns on `sales_orders` and
  `accounts_account_moves` (PL-D8) move to PL-5 and PL-6, the packages that
  first write them, so no unused column ships.
- Per-item rows have their own model (`PriceListItem`) on the shared table
  rather than changing upstream's `PriceRuleItem`, whose parent is a rule.

Rollback rehearsed on `aureuserp_testing_wp12` (down removed the table and
columns and restored NOT NULL; up restored them). Next: PL-3 after the view-only look at HiTrace's Zoho
price lists (PL-0, needs the user).

## Handoff, 2026-12-14/15 (PL-3 to PL-8)

Built on `feature/water-factory` because the owner asked for every remaining
plan item that can be coded, including wholesale fill-in for the water
factory. Uncommitted. Test database for later mini-runs:
`aureuserp_testing_wf`. PL-0 still waits for the user.

- PL-3: products `PriceListResource` stays off the menu. Sales and Invoices
  Configuration subclasses show it. Sales Manager extras:
  `create_product_price::list`, `update_product_price::list`. Existing
  Sales Manager roles get them once from security migration
  `2026_12_14_000001`. Seven locales.
- PL-4: `PartnerContributions` puts Price list on the contact form.
  Assignment stays in `products_partner_price_lists` (PL-D6). Fail closed
  without list view and contact update.
- PL-5/PL-6: invoice and quotation use `PriceResolver` /
  `DocumentPriceList`. Customer or currency change on a draft does not
  rewrite existing lines (PL-D7). Apply is the only reprice. Posted
  invoice and confirmed order hide Apply. `Invoicer` copies the order
  list and line prices. Vendor-price branch removed.
- PL-7: API `price_unit` optional. Sent price including 0 kept.
  `price_list_id` stamped after save, not fillable. Read-only
  `GET .../products/price-lists` and `.../{id}`. Scribe `03.yaml`.
- PL-8: guide article `admin-price-lists` in `guide-admin.json`.
  CHANGELOG Unreleased bullets. UF-010 local state updated.

Verification: none of the new price-list test files have been run yet.
Written: products `PriceListResourceTest`, `PriceListTest`; accounts
`InvoicePriceListTest` and extra `InvoiceTest` cases; sales
`QuotationPriceListTest` and extra `OrderTest` cases.

Rollback: revert the 2026-12-14 `price_list_id` migrations and the
screens; PL-1/PL-2 tables remain.

## Handoff, 2026-12-16 (review fix)

`DocumentPriceList::fillMissingLinePrice()` now fills only a new line (an
update that leaves `price_unit` out keeps the stored, possibly negotiated
price) and only for the document company's own or shared products; another
company's product id gets no price. Test: `InvoicePriceListTest` "fills an
API line price only for a new line of the document company's own product". Details: `docs/change-log.md` "Water factory review fixes before
merge".

## Questions for the user

- **PL-Q1. What does the first version cover?** (a) Invoices only;
  (b) invoices, quotations and sales orders; (c) also purchase price lists.
  Recommended: **(b)**, invoices first (they are three times as common).
- **PL-Q2. A per-item list in USD, and an invoice in GHS: what then?**
  (a) Use the product price and show why; (b) convert the list price at
  the invoice's rate. Recommended: **(a)**, like Zoho, so a USD price is
  never silently turned into a GHS one at a rate nobody chose.
- **PL-Q3. The customer changes on a draft that has lines.** (a) Keep the
  prices and offer "Apply Wholesale prices"; (b) reprice at once; (c) keep
  them with no offer. Recommended: **(a)**.
- **PL-Q4. Who may create and edit price lists?** (a) Company Admin and
  Sales Manager; (b) Company Admin only; (c) anyone who can edit products.
  Recommended: **(a)**. Everyone else may view them.
- **PL-Q5. Show a lower price, or the list price with a discount?**
  (a) The lower price as the unit price; (b) Zoho's option to show it as a
  line discount. Recommended: **(a)** now; (b) when a client asks.
- **PL-Q6. Allow shared price lists (no company) set by DEKA staff?**
  Recommended: **no**. Every list belongs to one company.
- **PL-Q7. Volume tiers in the first version?** Recommended: **yes**, per
  item only (a minimum quantity per row). It is small and Zoho has it.
- **PL-Q8. Price list create/edit through the API now?** Recommended:
  **no**, read-only now; write when a client integrates.
- **PL-Q9. How does it ship?** No client has raised it, so it waits for
  the monthly release. Recommended: **monthly release**, unless HiTrace or
  TRACE365 ask, which makes it a hotfix.
- **PL-Q10. Remove the empty upstream `products_price_rules` table?**
  Recommended: **not now**. Leave it unused; remove it in a later release
  with a guard that refuses if it has rows. Nothing is gained by dropping
  it in this change.
