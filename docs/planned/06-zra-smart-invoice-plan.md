# 7. ZRA Smart Invoice integration (Zambia certified invoices)

Status: **planning** (drafted 2026-12-03, user: "search for the zambian tax
authority so we can also integrate their api for direct tax billing just
like we got for gra"). Nothing is built. Decisions marked **D-ZRA-n** were
the agent's recommendations; the user accepted all eight as recommended on
2026-12-11. They follow the GRA plan's accepted decisions wherever Zambia
works the same way.
Questions marked **Q-ZRA-n** need ZRA's answer before the step that depends
on them.

This plan is the second provider of the `fiscal-invoicing` plugin designed
in `05-gra-e-vat-plan.md` (§3, §13). Read that plan first: everything it
says about opt-in, never blocking, idempotency, immutability, the stamp on
the print, security and tests applies here unchanged unless this plan says
otherwise. This document only records what is different in Zambia.

## 0. Sources and how sure we are

Read on 2026-12-03. ZRA's own website refused the agent's fetch tool (its
TLS certificate chain is incomplete for automated clients), and downloading
with certificate checks switched off was refused by the agent's safety
rules. So the field-level facts below come from secondary sources that
quote ZRA's spec. **Before E1, the user downloads the current ZRA PDF in a
browser and drops it in the repo's ignored folder or shares it; every field
is re-checked against it** (§11, step Z0).

| Source | What it gave | Confidence |
| --- | --- | --- |
| ZRA, *VSDC API Specification (updated 02-09-2026)*, https://www.zra.org.zm/wp-content/uploads/2026/09/VSDC-API-Specification-_updated-02-09-2026.pdf | Current spec. **Not read** (TLS) | n/a until Z0 |
| ZRA, *VSDC API Specification v1.0.7-1* (Aug 2024), https://www.zra.org.zm/wp-content/uploads/2024/08/VSDC-API-Specification-Document-v1.0.7-1.pdf, and v1.0.5 (Jun 2024) | Predecessors. **Not read** (TLS) | n/a |
| Postman collection built from v1.0.7-1, https://github.com/williemwewa/vsdc_api_postman_collection | Every endpoint path and request field below, verbatim | High for v1.0.7-1 |
| Scribd copies of v1.0.4 / v1.0.7-1 (search excerpts) | Sale response fields, print rule for `rcptNo` | Medium |
| Lookuptax, https://lookuptax.com/tax-changes/zambia/smart-invoice-reward-fields-2026 | The 2026 change: reward-campaign fields, security fixes | Medium |
| Serpa, https://serpa.africa/insights/zra-smart-invoice-types-explained-which-one-does-your-business-need/ | Who must comply, the four routes, onboarding steps | Medium (vendor) |
| ZRA *Smart Invoice — Learn More*, https://www.zra.org.zm/smart-invoice-learn-more/ (search excerpt) | Integration starts by email to `smartinvoice@zra.org.zm` | Medium (excerpt only) |

## 1. What ZRA Smart Invoice is, in one paragraph

Every taxpayer registered for VAT or Turnover Tax must issue invoices
through Smart Invoice (mandatory since October 2024, per Serpa). There
are four routes: ZRA's mobile app (Turnover Tax only), desktop app, online
portal, and **system integration through the VSDC** (Virtual Sales Data
Controller), which is the route for an ERP like DEKA. The ERP (ZRA calls
it the CIS, certified invoicing system) posts each sale as JSON to the
VSDC. The VSDC signs it and returns a ZRA receipt number (`rcptNo`),
internal data, a receipt signature, the SDC id, the MRC number, a
publication timestamp and a QR code URL. Every receipt must be printed
with `rcptNo`, and credit and debit notes must quote the original's
`rcptNo`. Beyond sales, ZRA also expects the ERP to register its items
(with UNSPSC classification codes), report purchases and imports, and
report stock movements.

## 2. The three ways Zambia differs from Ghana

1. **The VSDC is software someone must run, not a ZRA cloud URL.** In
   Ghana, GRA hosts the VSDC and we call it over HTTPS. In Zambia, ZRA
   approves a VSDC service for the taxpayer and gives them the VSDC as a
   Java WAR/JAR (Java 8+) to download from the Smart Invoice portal
   ("Device Management"). It is initialised once per device with the
   taxpayer's TPIN, branch id and device serial number
   (`/initializer/selectInitInfo`) and keeps the keys it receives locally.
   DEKA runs on Laravel Cloud (PHP), which cannot host it. This is the
   main design decision of this plan (§3).
2. **Items and stock are reported too, not only invoices.** Every item
   sold needs a ZRA item code and a UNSPSC classification code
   (`itemClsCd`), plus packaging and quantity unit codes from ZRA's code
   lists. After a sale, purchase or import, ZRA expects stock movements
   (`/stock/saveStockItems`, `/stockMaster/saveStockMaster`). Ghana asks
   for nothing like this.
3. **More tax categories, and foreign currency in the payload.** Zambia
   sends a currency code and exchange rate with each sale (`currencyTyCd`,
   `exchangeRt`), which suits CR-6's ZMW + USD + ZAR companies.

## 3. Where the VSDC runs (the main decision)

Options considered:

| Option | For | Against |
| --- | --- | --- |
| A. Client runs the VSDC on their own server; DEKA calls it | No hosting for us | A URL typed by the client is an SSRF hole and a credential sink; client servers go down; many clients have no server; DEKA's outage-free promise breaks |
| B. DEKA runs one VSDC container per client device on a small separate host (a "VSDC host") | We control uptime, version and security; clients need no server | We run Java containers, keep each client's keys safe, and upgrade when ZRA ships a new WAR |
| C. Use a certified third-party connector (vendors sell VSDC hosting) | Fastest to certify | Per-client fees, another company holds the keys, and the integration becomes vendor-specific (against our vendor-agnostic rule) |

- **D-ZRA-1 (recommended): B.** A small, separate VSDC host (one VM or
  container service, not Laravel Cloud), running one VSDC instance per
  client device, each in its own container with its own volume for the
  keys it stores. DEKA reaches it over a private network or mutual TLS,
  never the public internet. The host is infrastructure we own, so the
  connection row stores *which* instance, never a URL a user typed
  (the same SSRF rule as D-GRA-6). Whether ZRA allows one VSDC to serve
  several taxpayers (which would mean one instance instead of many) is
  Q-ZRA-1; the design works either way.
- Fallback if ZRA refuses hosting on a client's behalf: option A with
  a fixed, verified host per client entered only by our staff, and the
  same private-network rule. Decided from ZRA's answer, not before.
- The VSDC host is a new piece of production infrastructure: it needs
  monitoring (a health check per instance), backups of each instance's key
  store, and an upgrade runbook for new ZRA versions. These are part of
  phase Z1, not an afterthought.

## 4. Same as Ghana (no new decision)

Taken unchanged from the GRA plan: opt-in per company, off by default,
invisible until switched on (D-GRA-1); ZRA being slow or down never stops
an invoice from confirming (D-GRA-2); module grant plus a tested
connection (D-GRA-3); one plugin, provider-based tables (D-GRA-4) with a
second enum case `zra_smart_invoice`; the client's Company Admin may set
up the connection (D-GRA-5); queued, idempotent, after-commit sending
(§6); certified documents are immutable and corrected only by credit or
debit notes (D-GRA-10); the uncertified print shows "Awaiting ZRA
certification" with an optional per-company hold (D-GRA-11); every
security rule in §11.

## 5. Connecting a company

- Settings page "Smart Invoice (ZRA)" under Accounting → Configuration,
  shown only with the module grant. Fields: mode (test / live), TPIN,
  branch id (`bhfId`, ZRA's three-digit code, `000` for head office),
  device serial number (`dvcSrlNo`, issued when ZRA approves the VSDC
  service), certify-from date.
- **D-ZRA-2** Connecting runs the device initialisation once, through
  our VSDC instance for that device, then the code download
  (`/code/selectCodes`), item classifications (`/itemClass/selectItemsClass`,
  batches of 1,000) and notices. A connection is active only after all
  three succeed in the chosen mode. A failed step changes nothing.
- One connection per company and branch. A branch company in DEKA
  (`companies.parent_id`) maps to its own ZRA branch id, which matches how
  ZRA registers branches. Head office and branches never share a device.

## 6. Taxes: DEKA taxes to ZRA categories

Categories as listed in the v1.0.7-1 collection (rates from its sample;
confirm all in Z0):

| ZRA | Meaning | Rate in sample |
| --- | --- | --- |
| A | VAT, standard rated | 16 % |
| B | Minimum Taxable Value (MTV goods); line needs the manufacturer's RRP | 16 % |
| C1 | Exports, zero-rated; needs destination country | 0 % |
| C2 | Zero-rated by local purchase order; needs an `lpoNumber` registered on TaxOnline | 0 % |
| C3 | Zero-rated by nature | 0 % |
| D | Exempt | none |
| RVAT | Reverse VAT, imported services | 16 % |
| E | Not documented in the sources read (Q-ZRA-4) | 0 % |
| F | Service charge | 10 % |
| IPL1 / IPL2 | Insurance premium levy | 5 % / 0 % |
| TL | Tourism levy | 1.5 % |
| Ecm, Exeeg | Not documented (Q-ZRA-4) | 5 % / 3 % |
| Excise | `exciseTxCatCd` per line | per category |

DEKA today: the Zambia chart template creates "VAT 16 %" and "Exempt 0 %"
(`resources/data/charts/zm.php`).

- **D-ZRA-3** Same principle as D-GRA-7: companies keep their own taxes.
  Each sales tax is mapped once to a ZRA category in the shared
  `fiscal_tax_mappings` table (defaults: 16 % → A, 0 % exempt → D). The
  payload builder computes ZRA's per-category taxable amount and tax
  (`taxblAmtX`, `taxRtX`, `taxAmtX`, per line `vatTaxblAmt`, `vatAmt`),
  then checks them against what DEKA booked (0.01 per line). A mismatch or
  an unmapped tax goes to *needs attention*, never a guess.
- **D-ZRA-4** Categories that need an extra fact ask for it only for a
  live Zambian company and only on a line that uses them: C1 the
  destination country, C2 the LPO number, B the RRP. Nothing becomes
  required anywhere else.
- In the sample, the taxable base is tax-exclusive (86.2069 × 16 % =
  13.7931). Rounding to four decimals in the sample; the rule is Q-ZRA-5.

## 7. Items: ZRA codes for DEKA products

- **D-ZRA-5** A product sold by a live Zambian company needs a ZRA item
  classification (UNSPSC, from `/itemClass/selectItemsClass`), a packaging
  unit and a quantity unit (from `/code/selectCodes`). These live in the
  plugin's own table `fiscal_product_codes` (company_id, product_id,
  provider, item_code, classification, packaging_unit, quantity_unit,
  registered_at), not as columns on `products_products`: the products
  plugin must not know about ZRA (the same rule as Logistics on the
  customer page).
- The item code sent as `itemCd` is generated once per product and
  company and registered with `/items/saveItem` before the product's first
  certified sale; edits go through `/items/updateItem`. A product with no
  classification yet sends its invoice to *needs attention* ("choose a ZRA
  classification for Product X"), with a searchable classification picker
  right there.
- DEKA units of measure map to ZRA quantity units once per company
  (a small mapping table, defaults for Units, kg, litre, box).
- Lines without a product (R-5: typed lines, services) need a default
  service item per company, registered once, with a classification the
  company chooses at connection time.

## 8. Sending sales, credit notes and debit notes

- Customer invoice → `/trnsSales/saveSales` with `rcptTyCd = S`,
  `salesTyCd = N`, `cisInvcNo` = DEKA's own invoice number (D-GRA-9
  applies: never translated; Q-ZRA-2 for allowed characters), `custTpin`
  and `custNm` from the contact, `currencyTyCd` and `exchangeRt` from the
  invoice's own currency and stored rate (the CR-6 rate, never today's),
  `pmtTyCd` mapped from the payment terms or method (code list from
  `/code/selectCodes`), and `itemList` per line.
- Customer credit note → the same endpoint with `rcptTyCd = R`,
  `orgInvcNo` = the original's ZRA `rcptNo`, and a refund reason code
  (`rfdRsnCd`, code list from ZRA). DEKA's credit-note dialog already
  asks for a reason; it gains a ZRA reason choice for live companies only.
- **Debit notes** (`rcptTyCd = D`, `dbtRsnCd`): DEKA has no customer
  debit note today. **D-ZRA-6** Not built in the first phases; a price
  increase is a new invoice. Revisit if a pilot client needs it.
- Response stored on the shared `fiscal_submissions` stamp: `rcptNo`,
  `intrlData`, `rcptSign`, `vsdcRcptPbctDate`, `sdcId`, `mrcNo`,
  `qrCodeUrl`. The submission's stamp columns are generic, so these map to
  the existing ones (receipt number, internal data, signature, SDC id,
  MRC, stamp time, verification URL); none is ZRA-named.
- **Idempotency.** Same rule as D-GRA: on any retry, first ask
  `/trnsSales/selectInvoice` by `cisInvcNo` whether ZRA already holds the
  sale, and store that stamp instead of posting again. Never re-number to
  get past a duplicate.
- Customer without a TPIN: ZRA's sample always has one. Whether a walk-in
  customer may be sent without TPIN, and with what placeholder, is
  Q-ZRA-6. Until answered, the GRA rule applies: no customer is ever
  refused; the invoice is sent the way ZRA documents for walk-in sales.
- **Reward campaigns (spec of 02-09-2026).** When ZRA runs a reward
  campaign, the sale carries the customer's phone (`custMblNo`) and email,
  and the response says whether the customer entered or won. **D-ZRA-7**
  Send the contact's phone and email only when ZRA's notices say a
  campaign is active and the company is live; show the "entered the draw"
  answer on the invoice, never on a list. Field names checked in Z0.

## 9. Stock, purchases and imports

- **D-ZRA-8 (scope).** Phase 1 certifies sales and credit notes only,
  which is what "direct tax billing" means and what customers see. Stock
  reporting (`/stock/saveStockItems`, `/stockMaster/saveStockMaster`),
  purchases (`/trnsPurchase/selectTrnsPurchaseSales`, `/trnsPurchase/savePurchase`,
  where ZRA sends suppliers' sales for the buyer to accept) and imports
  (`/imports/selectImportItems`, `/imports/updateImportItems`, from
  ASYCUDA customs) come in later phases. Whether ZRA certifies an
  integration that does not yet report stock is Q-ZRA-7; if it does not,
  Z6 moves before go-live.
- When built, stock movements come from Inventory's done moves (the same
  hook as perpetual valuation), sent per move in the move's own company,
  never from `DB::table()`.

## 10. The customer copy

The shared print layout's stamp block (GRA plan §8) is reused: QR code of
`qrCodeUrl`, plus ZRA receipt number, SDC id, MRC, internal data,
signature and publication time. Print layout rules (QR size, which fields
are mandatory) are Q-ZRA-8. The QR is printed only if the URL starts with
ZRA's verification host (allowlist, as for GRA).

## 11. Phases

| Phase | Scope | Depends on |
| --- | --- | --- |
| Z0 | User downloads the current ZRA spec (02-09-2026) and the CIS specification and sign-up guide in a browser; agent re-checks every field in this plan against them. Email ZRA (Appendix A). Choose the pilot client | user |
| Z1 | VSDC host: one container per device, private network to DEKA, health checks, key-store backups, upgrade runbook. Needs the WAR/JAR, so a test-environment VSDC approval for the pilot | Z0, Q-ZRA-1 |
| Z2 | `zra_smart_invoice` provider in the `fiscal-invoicing` plugin (built by GRA E1 first, or here if Zambia goes first): connection, device init, code and classification download | Z1 |
| Z3 | Tax mapping for every category (A, B, C1-C3, D, RVAT, F, IPL, TL, excise), payload builder with the ledger cross-check, fixture tests from ZRA's samples | Z2, Q-ZRA-4/5 |
| Z4 | Product classification and unit mapping, item registration, default service item | Z2 |
| Z5 | Customer invoices and credit notes: listener, queued job, selectInvoice-first idempotency, retries, badge, immutability, print stamp | Z3, Z4 |
| Z6 | Stock movements, purchases acceptance, imports | Z5, Q-ZRA-7 |
| Z7 | Pilot: test environment for two weeks with real invoices, then live; certify-from after any Zoho cut-off | Z5 (and Z6 if required) |
| Later | Debit notes, reward-campaign display, Turnover Tax companies (if ZRA requires system integration for them rather than the mobile app) | demand |

**Order with Ghana:** the plugin core (connections, submissions, mapping
table, print stamp, idempotency) is shared. Whichever country gets its
credentials first builds it; the second is a provider only. Ghana is
simpler (no hosting, no item registration), so building GRA E1–E4 first
and adding ZRA second is the cheaper path unless a Zambian client is
waiting.

## 12. Effort (rough)

Z1 (VSDC host) is the unknown: about one week of setup once we hold a WAR
and a test approval. Z2–Z5: about three to four weeks of agent work after
the GRA core exists (longer than Ghana because of item registration). Z6:
two more weeks. As in Ghana, the calendar risk is ZRA's approvals, not
the code.

## 13. Questions for ZRA (Q-ZRA)

1. May a software provider host the VSDC on behalf of its clients (one
   instance per client device, in our own data centre)? Can one VSDC
   instance serve several taxpayers or branches?
2. Which characters may `cisInvcNo` contain (DEKA numbers look like
   `INV/2026/00012`), and is it unique per taxpayer, branch or device?
3. Must the integrating system (CIS) itself be certified or accredited by
   ZRA, and what is the process, test plan and timeline?
4. Meaning and rates of categories E, Ecm and Exeeg; the full list of
   VAT, levy and excise category codes in the current spec.
5. Rounding: per line or per document, to how many decimals?
6. How to send a sale to a customer with no TPIN (walk-in, individual).
7. Is stock, purchase and import reporting required before an
   integration may go live, or can sales certification go live first?
8. What must appear on the printed invoice (QR size, mandatory fields,
   wording), and the production verification host for the QR code.
9. Test and production environment details: how a test VSDC is issued,
   and how a device moves from test to production.
10. The code lists for payment types, refund reasons, sales status and
    debit-note reasons in the current spec, and how often codes change.

## Appendix A. Draft request to ZRA

Written for: ZRA's Smart Invoice integration team. The user fills in the
bracketed parts and sends it from the company's own address to
`smartinvoice@zra.org.zm` (named on ZRA's Learn More page; one secondary
source names `SIPROJECT@zra.org.zm`, so copy both).

> Subject: Smart Invoice VSDC integration for a cloud ERP (DEKA ERP)
>
> Dear Smart Invoice Team,
>
> We provide DEKA ERP, a cloud accounting and invoicing system used by
> businesses in Zambia, including [client name, TPIN]. We would like to
> integrate DEKA with Smart Invoice through the VSDC, so that our clients'
> invoices and credit notes are certified directly from DEKA.
>
> Could you please help us with the following:
>
> 1. The process for DEKA to be approved or certified as an invoicing
>    system (CIS), and the test plan you expect us to pass.
> 2. Whether we may host the VSDC on our clients' behalf (one instance per
>    client device in our own secure environment), and whether one
>    instance may serve several taxpayers or branches.
> 3. The current VSDC API specification, CIS specification and sign-up
>    guide, and test-environment access for our pilot client.
> 4. The characters allowed in `cisInvcNo`, and whether it must be unique
>    per taxpayer, branch or device.
> 5. The meaning and rates of tax categories E, Ecm and Exeeg, and the
>    rounding rule for taxable amounts and tax.
> 6. How to submit a sale to a customer without a TPIN.
> 7. Whether stock, purchase and import reporting must be in place before
>    going live, or whether sales certification may go live first.
> 8. The printing requirements for the QR code and receipt details.
>
> Our first pilot client is [legal name, TPIN]. We would be grateful for
> test access for them.
>
> Kind regards,
> [Name, title, phone]
