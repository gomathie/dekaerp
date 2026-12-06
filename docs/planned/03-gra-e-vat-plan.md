# 8. GRA E-VAT integration (Ghana certified invoices)

Status: **planning** (drafted 2026-12-03, user: "from my Ghanaian clients I
have an option for GRA integration ... it should not be a blocker for
unregistered taxpayers"). Nothing is built. Decisions marked **D-GRA-n** were
**accepted as recommended** (user, 2026-12-03: "go with your
recommendations"), including D-GRA-5 (the client's own Company Admin may
enter the key) and D-GRA-11 (uncertified invoices may be sent, marked
"Awaiting GRA certification", with an optional per-company hold). Questions
marked **Q-GRA-n** need GRA's answer before the step that depends on them.

Source: GRA "For Taxpayers - GRA E-VAT API - VER 8.2" (Postman, published
2026-01-08), https://documenter.getpostman.com/view/29809098/2sBXVeGCzK.
Read in full on 2026-12-03; the collection documents the sandbox only.

## 1. What GRA E-VAT is, in one paragraph

A VAT-registered taxpayer's invoicing system sends each sale to GRA's
Virtual Sales Data Controller (VSDC). The VSDC checks the totals, signs the
invoice and returns a signature, an SDC id, a receipt number, a machine
registration code (MRC), a timestamp and a **verification URL that must be
printed as a QR code** (at least 2.5 × 2.5 cm) on the invoice the customer
receives. Refunds, partial refunds, credit/debit notes, purchases and
purchase returns go through the same service. GRA hosts the VSDC ("Cloud")
or the taxpayer runs it on a Windows server ("On-Prem"). DEKA would use
Cloud: we are a hosted SaaS and do not run Windows servers.

## 2. The non-negotiable principle: nothing changes for anyone who has not switched it on

DEKA serves VAT-registered companies, small businesses below the VAT
threshold, companies outside Ghana, and test accounts. E-VAT is therefore
**opt-in per company, off by default, and invisible until switched on**:

| Who | What they see |
| --- | --- |
| Company outside Ghana | Nothing. No field, menu, warning or extra step. |
| Ghanaian company not registered for VAT (or not yet onboarded by GRA) | Nothing. Invoices confirm, print and send exactly as today. No TIN is required from them or their customers. |
| Ghanaian company with E-VAT **in test** | A "Test: not a valid tax invoice" mark on stamped prints; nothing is refused. |
| Ghanaian company with E-VAT **live** | Each confirmed sales document is certified in the background; the print carries the QR code and stamp. |

Concretely:
- **D-GRA-1** No tax field, contact field, invoice field or validation rule
  becomes required for a company whose GRA connection is not live. Every
  check in this plan begins with "this document's company has a live
  connection", read through one rule (`EVat::isLiveFor($companyId)`).
- **D-GRA-2** GRA being slow, down or refusing **never stops a company
  from confirming an invoice** or recording a payment. Accounting goes on;
  certification is a separate, retried step (§6). What waits is the
  *customer copy* (§8), and only for a live company.
- **D-GRA-3** Gated like every other module: a module grant
  (`PluginEntitlement`, the five-layer shape in AGENTS.md) *and* a company
  connection that has passed a test call. The grant alone shows the settings
  page and nothing else.

## 3. Where it lives (architecture)

- **D-GRA-4** A new plugin, `fiscal-invoicing` (namespace
  `Systems365\FiscalInvoicing`), depending on `accounts`. It is provider-based,
  not "GRA"-named in its tables (project rule: vendor-agnostic
  integrations): a `provider` enum with one case today, `gra_evat`, and an
  encrypted options bag. Zambia's ZRA Smart Invoice also uses a VSDC and is
  the obvious second provider (§13). Accounts never references the plugin;
  the plugin listens to Accounts' events and contributes UI through the
  existing schema registries, as Purchases does for bills.
- Tables (all company-scoped, `company_id` stamped from the document):
  - `fiscal_connections`: company_id (unique with provider), provider,
    mode (`test` | `live`), options (encrypted: company reference,
    security key, branch code), certify_from (date: documents dated
    earlier are never sent), status, tested_at, last_failure_code,
    last_failure_at. No secret ever leaves this row unencrypted.
  - `fiscal_tax_mappings`: company_id, tax_id, category (`STANDARD`,
    `CST`, `TRSM`, `EXM`, `RNT`, `EXC_PLASTIC`), unique(company_id, tax_id).
  - `fiscal_submissions`: one row per document and kind. company_id,
    provider, move_id, kind (`INVOICE`, `REFUND`, `PARTIAL_REFUND`,
    `CREDIT_NOTE`, `PURCHASE`, `PURCHASE_RETURN`, cancellations), external
    number (the number GRA saw), state (`pending`, `sending`,
    `certified`, `refused`, `needs_attention`, `skipped`), attempts,
    next_attempt_at, error_code, error_text (GRA's label only), the stamp
    (sdc_id, receipt_number, internal_data, signature, mrc, mrc_time,
    stamped_at, verification_url), request_hash, timestamps.
    Unique(company_id, provider, move_id, kind). Immutable once certified
    (database trigger as the backstop, like platform invoices).
- Payloads are built by one class per provider
  (`Providers\GraEvat\PayloadBuilder`) and sent by one client
  (`Providers\GraEvat\Client`). Only the client knows URLs and headers.

## 4. Connecting a company

- Settings page "E-VAT (GRA)" under Accounting → Configuration, shown only
  with the module grant. Fields: mode, company reference (TIN-branch, e.g.
  `C00XXXXXXXX-001`), security key (write-only, never displayed again,
  like the SMTP password), certify-from date.
- **D-GRA-5** Who may set it: a Company Admin who is a member of that
  company, or a Super Admin / assigned Multi-Company Admin. The key belongs
  to the client (GRA issues it to them); requiring our staff for every
  client would make us the bottleneck. Re-checked in the service, not only
  on the page (`Gate::before` skips policies).
- **Test connection** calls `GET /{ref}/health` and must answer `UP` before
  the connection can be saved active, exactly like company SMTP. A failed
  test changes nothing.
- **D-GRA-6** Base URLs are **not** a free text field: the provider holds
  the allowed hosts (sandbox `https://vsdcstaging.vat-gh.com/vsdc/api/v1/taxpayer`;
  production when GRA gives it, Q-GRA-1). Prevents SSRF and key leakage to
  a look-alike host.
- Going live: mode `live` requires a successful test in live mode and a
  certify-from date (default: today). Invoices dated before it, including
  everything brought in by the Zoho import, are never sent.

## 5. Taxes: mapping DEKA's taxes to GRA's categories and levies

GRA wants, per line, a category and five levy amounts, and per document the
totals: `totalAmount` (Σ unit price × qty), `totalVat` (15 % of taxable
items), `totalLevy` (Σ levies A to E), `totalExciseAmount`.

| GRA | Meaning | Rate |
| --- | --- | --- |
| levyAmountA | NHIL | 2.5 % of the line amount |
| levyAmountB | GETFund | 2.5 % |
| levyAmountC | COVID-19 levy | 1 %, only for invoices dated before 2026 (Q-GRA-3: the doc says both "before 1 Jan 2026" and "before 2025") |
| levyAmountD | Communications Service Tax (category `CST`) | 5 % |
| levyAmountE | Tourism levy (category `TRSM`) | 1 % |
| category `""` | Standard rated | VAT 15 % + A + B |
| `EXM` | Exempt / zero-rated | none |
| `RNT` | Rent | (rate not documented, Q-GRA-4) |
| `EXC_PLASTIC` | Plastics with excise | excise + standard |

DEKA today: the Ghana chart template creates one tax, "VAT 20 % (VAT 15 % +
NHIL 2.5 % + GETFund 2.5 %)". GRA's own sample (4,500 → VAT 675 + levies
225) shows all three on the same base, so 20 % on the base is
arithmetically right for standard-rated lines.

- **D-GRA-7** Do not force companies to restructure their taxes. Each tax
  the company uses on sales is mapped once to a GRA category
  (`fiscal_tax_mappings`, a small table on the settings page with sensible
  defaults: a 20 % tax → standard, 0 % → `EXM`). The payload builder
  **computes** VAT and levies from the line's base by GRA's rules, then
  **checks them against the tax DEKA actually booked** (tolerance 0.01 per
  line). If they differ, the document goes to *needs attention* with the
  line named, instead of sending figures that disagree with the ledger.
  One rule, one place: the GRA arithmetic lives only in the builder.
- An unmapped tax on a live company's invoice: needs attention ("Map tax
  X to a GRA category"), never a guess.
- **D-GRA-8** Always send `calculationType: EXCLUSIVE`, with the unit
  price net of the line's discount (`price_subtotal / quantity`), so DEKA's
  stored net amounts are what GRA re-computes. Rounding (Q-GRA-5) is proven
  against the sandbox and GRA's Excel template before go-live, with a
  fixture test per case (inclusive prices, discounts, mixed categories,
  foreign currency).

## 6. Sending: queued, idempotent, never blocking

1. Accounts fires `MoveConfirmed` on every path (screen, API, imports,
   recurring invoices, "Create and confirm", sending a draft). The plugin
   listens. If the document's company is live, the document type is in
   scope and its date ≥ certify-from, it inserts a `pending` submission
   (unique key: no duplicates on repeated events) and dispatches
   `CertifyDocument` **after commit**.
2. The job runs in a forced company context (the listener runs under the
   actor, not the document's company: read the move and its lines
   `withoutGlobalScopes()` by the move's own keys, as AGENTS.md requires).
3. It builds the payload, locks the submission row, marks it `sending`,
   calls `POST /{ref}/invoice`, and stores the stamp.
4. **Idempotency.** A timeout leaves us not knowing whether GRA signed.
   So every attempt after the first, and every `E700` (already signed) or
   `E880` (QR already generated), first calls
   `POST /{ref}/invoice/callback` with the same invoice number to fetch the
   stamp GRA already holds. We never generate a new number to get past a
   duplicate.
5. Retries: transient errors (timeouts, 5xx, `E600-E603`, `E990` too many
   requests) back off (1, 5, 15, 60 minutes, then hourly for 24 h). A
   per-company rate limiter keeps us under GRA's 50 requests a minute.
   Validation errors (`E7xx`, `E8xx`) and credential errors (`E900-E908`,
   403) are not retried: the submission becomes `refused` /
   `needs_attention` with GRA's code and a plain-language explanation from
   our own table of codes (§10). Credential errors also mark the
   connection failed and tell the company's administrators once.
6. Each job run is bounded (Laravel Cloud delivers at least once and kills
   long jobs; same rule as the Zoho importer).
7. **D-GRA-9** The invoice number GRA sees is DEKA's own document number,
   unchanged, so the printed number and GRA's record are identical. Stored
   on the submission and never re-generated. *Decided 2026-12-03 (user):*
   if GRA refuses `/` (Q-GRA-2), **DEKA's numbering changes** for that
   company rather than sending a translated number: going live offers to
   switch the company's customer invoice and credit note sequences to a
   format without `/` (e.g. `INV-2026-00012`), through `SequenceService`,
   from the next number on. Earlier numbers stay as they are (they are
   before certify-from and never sent). The payload builder refuses (needs
   attention) a number containing a character GRA rejects instead of
   rewriting it.

## 7. What a certified document becomes

- **D-GRA-10** A certified document cannot be reset to draft, cancelled
  or have ledger fields changed: GRA holds a signed copy. Corrections are
  a credit note, exactly as the tax rules expect. Enforced in the `Move`
  saving hook through the plugin's guard (the same pattern as the
  accounting lock date: refused for the API and imports too, not only on
  screens). Reset to draft of a document that is still `pending` cancels
  the pending submission first; one that is `sending` is refused until it
  settles.
- Credit notes (`out_refund`) reversing a certified invoice:
  - Whole invoice credited → `REFUND`, with `reference` naming the
    original (Q-GRA-6: which value `reference` must carry).
  - Part of it → `PARTIAL_REFUND`, lines and quantities from the credit
    note.
  - A credit note covering several invoices, or a price adjustment without
    returned goods → `/note` with `CREDIT_NOTE` (noteLines = the invoices).
  - A credit note of a non-certified invoice (before certify-from):
    `skipped`, with the reason.
- `REFUND_CANCELATION` is used only when a refund credit note is itself
  reversed. Q-GRA-7: confirm spelling (the doc uses both).

## 8. The customer copy: QR code and stamp

- The shared print layout (`support::pdfs.document`) gains an optional
  "stamp" block, filled by the plugin through a document hook: QR code
  of `verification_url` (rendered with `milon/barcode` `DNS2D` `QRCODE`,
  already installed: no new dependency; at least 2.5 cm), SDC id, receipt
  number, signature, internal data, MRC and stamp time. Escaped text only.
  Test mode prints "Test: not a valid tax invoice".
- **D-GRA-11** For a live company, an invoice that is not yet certified
  prints and emails **with a clear "Awaiting GRA certification" line and
  no QR**, and Send shows a warning, rather than being blocked. Reason:
  blocking the customer copy on GRA availability turns a GRA outage into
  our outage. A company that wants strict behaviour (refuse to send
  uncertified invoices) can switch on "Hold uncertified invoices" in the
  E-VAT settings. Default off. *This is the one decision most worth the
  user's explicit answer.*
- Once certified, every later print and email carries the stamp. The
  customer portal shows the same PDF.

## 9. Customer identity (TIN) without blocking anyone

- GRA requires `businessPartnerTin`: the buyer's TIN or Ghana Card number
  (11 or 13 characters, E824). For walk-in or individual customers GRA's
  own sample uses the placeholder `C0000000000`.
- **D-GRA-12** Contacts keep using the existing `tax_id` field. For a
  live company only: a contact without a valid TIN is sent as a cash
  customer with the placeholder, so **no customer is ever refused**; the
  invoice form shows a small hint "Sent to GRA as a walk-in customer (no
  TIN)" for B2B awareness. Nothing is required, and companies that are
  not live never see it.
- "Look up TIN" on the contact form (live companies only) calls
  `GET /identification/tin/{tin}` with the company's own key and offers
  the registered name; Ghana Card lookup likewise when GRA documents its
  response (Q-GRA-8). Rate-limited per user; the answer is shown, never
  written over the contact silently.

## 10. Seeing what happened (and fixing it)

- On the invoice: an E-VAT badge (Pending, Certified, Needs attention,
  Refused, Skipped) with GRA's code and our explanation, and "Retry" for a
  user who may edit the invoice.
- Needs attention (Overview): "N invoices not certified by GRA" for the
  company's accountants, linking to a filtered list. Guarded with the
  route check rule (AGENTS.md, 2026-12-03 outage).
- An "E-VAT submissions" list (filters by state, date, kind) and a CSV
  export for the company's own reconciliation with GRA.
- Our own table of all documented error codes (E600-E990) with a plain
  explanation and the fix, e.g. E824 "the customer's TIN must be 11 or 13
  characters", E751/E806 "map this tax to a GRA category".
- Sentry: credential failures and repeated transient failures are
  reported once per company per hour, **without** the key, the payload, or
  customer data (project rule).

## 11. Security checklist (written as if an attacker reads it)

- Key encrypted at rest, write-only in the UI, never logged, never in
  Sentry, never in the stored payload (we store a hash plus the payload
  without headers), never in exports.
- Fixed host allowlist per provider and mode (no SSRF).
- Every service re-checks: module grant for the document's company,
  membership, permission, live connection. The job runs in the document's
  company, never the actor's.
- Submissions, mappings and connections are company-scoped; the list and
  retry actions are policy-guarded and re-checked by record company.
- Stamp text is escaped on print; the QR encodes only the URL GRA
  returned, and only if it starts with an allowed verification host.
- Mass assignment: stamp fields and state are not fillable.

## 12. Phases

| Phase | Scope | Depends on |
| --- | --- | --- |
| E0 | Send the request in Appendix A; get sandbox credentials for the pilot, **HiTrace** (user, 2026-12-03); answers to Q-GRA-1 to Q-GRA-10 | user |
| E1 | Plugin skeleton, `fiscal_connections`, settings page, test connection, host allowlist, module grant | E0 (sandbox key) |
| E2 | Tax mapping table and payload builder with the GRA arithmetic and the ledger cross-check, for **every** category (user, 2026-12-03: clients sell standard, exempt/zero-rated, rent, telecoms and tourism): `""`, `EXM`, `RNT`, `CST`, `TRSM`, plus `EXC_PLASTIC`; fixture tests from the Excel template | E1, Q-GRA-4, Q-GRA-5 |
| E3 | Customer invoices: listener, queued job, callback-first idempotency, retries, rate limit, submissions table, badge, retry, immutability guard | E2 |
| E4 | Print and email stamp with QR, test-mode mark, "awaiting certification" line, optional hold switch | E3 |
| E5 | Credit notes: refund, partial refund, credit note, refund cancellation | E3, Q-GRA-6/7 |
| E6 | TIN lookup and walk-in placeholder hints | E1 |
| E7 | Needs attention, submissions list, export, error-code explanations | E3 |
| E8 | Pilot with **HiTrace**: sandbox with real invoices for two weeks, then live. HiTrace is in the Zoho parallel run: certify-from must be after its cut-off, and only invoices entered in DEKA are sent (never imported ones) | E1-E7, Q-GRA-1 |
| E9 | VAT flat rate scheme (user, 2026-12-03: some clients are on it). GRA's collection names a flat-rate taxpayer but documents nothing, so this phase is specified from GRA's answer to Q-GRA-9 | Q-GRA-9 |
| Later | Vendor bills (`PURCHASE`, `PURCHASE_RETURN`); POS (when the POS plan lands); statement of account; inventory endpoint | demand |

Out of scope: On-Prem VSDC (we would have to run Windows servers per
client); the inventory endpoint (no documented purpose beyond reporting).

## 13. Zambia, later

ZRA's Smart Invoice also certifies through a VSDC with similar stamps. The
provider enum, connection, submission and stamp design above is meant to
take `zra_smart_invoice` as a second provider without new tables. Not part
of this plan. *Updated 2026-12-03:* planned in `04-zra-smart-invoice-plan.md`;
Zambia adds a self-hosted VSDC, item registration and stock reporting, so
it needs one extra plugin table (`fiscal_product_codes`).

## 14. Questions for GRA (Q-GRA)

1. Production base URL and production verification host; how a client's
   live credentials are issued; is Cloud VSDC available to SaaS providers
   on the client's behalf, and do we need accreditation as a software
   provider?
2. Which characters may `invoiceNumber` contain (DEKA numbers are like
   `INV/2026/00012`)? Is it unique per company or per branch?
3. COVID levy cut-off: invoices before 1 Jan 2026 or before 2025?
4. Rate and levies for `RNT` (rent) and `EXC_PLASTIC`; the table also calls
   the standard category "20 %" — confirm 15 % VAT + NHIL + GETFund.
5. Rounding: per line or per document, to how many decimals?
6. For `REFUND` / `PARTIAL_REFUND`, what goes in `reference` — the original
   invoice number, or a new refund number? When should a credit note use
   `/note` instead?
7. Exact flag spellings: `REFUND_CANCELATION` or `REFUND_CANCELLATION`.
8. Ghana Card number format and the lookup response.
9. VAT flat-rate scheme taxpayers: same endpoints? which categories?
10. Required `transactionDate` format (date or ISO datetime) and timezone.

## 15. Tests (each behaviour pinned by name)

- A company with no live connection: confirming, printing and emailing an
  invoice makes no HTTP call, creates no submission and shows no E-VAT
  field (the D-GRA-1 test, the most important one).
- A live company: one submission per confirmed invoice, even if the event
  fires twice; nothing sent for documents dated before certify-from.
- GRA down: the invoice still confirms; the submission retries; the print
  says "awaiting certification".
- Timeout then retry: the second attempt calls the callback and stores the
  original stamp; no second invoice is signed.
- `E700` / `E880` recover through the callback; `E8xx` validation errors go
  to needs attention without retrying; `E900`-family marks the connection
  failed.
- Payload arithmetic matches GRA's sample (4,500 → 675 + 225) and every
  Excel-template case; a ledger mismatch is refused, not sent.
- A certified invoice cannot be reset to draft through the screen, the API
  or a direct save.
- Another company's submission, connection or mapping is never readable or
  retryable; the key never appears in logs, exceptions or stored payloads
  (assert on captured logs).
- HTTP is faked in tests (no test ever calls GRA); a manual
  `fiscal:smoke --company=` command exercises the sandbox.

## 16. Effort (rough)

E1-E4 (certified sales invoices end to end): about two to three weeks of
agent work plus GRA's answers. E5-E7: about one to two more weeks. The
calendar risk is GRA (credentials, production URL, accreditation), not the
code.

## Appendix A. Draft request to GRA (onboarding not started, 2026-12-03)

Written for: GRA's E-VAT / VSDC integration team. The user fills in the
bracketed parts and sends it from the company's own address.

> Subject: E-VAT API integration for a cloud invoicing system (DEKA ERP)
>
> Dear E-VAT Integration Team,
>
> We provide DEKA ERP, a cloud accounting and invoicing system used by
> VAT-registered businesses in Ghana, including [client name, TIN]. We are
> integrating DEKA with the GRA E-VAT API (version 8.2, as published on
> Postman) using the Cloud VSDC, so that our clients' invoices are certified
> and carry the GRA QR code.
>
> Could you please help us with the following:
>
> 1. Onboarding: the steps for a taxpayer to obtain sandbox and live
>    credentials (company reference and security key) for use through a
>    third-party cloud system, and whether DEKA must first be accredited or
>    certified as an invoicing system (VCIS). If so, what is the process?
> 2. The production base URL and the production verification host for the
>    QR code.
> 3. Which characters `invoiceNumber` may contain (for example `/` or `-`),
>    and whether it must be unique per taxpayer or per branch.
> 4. Rounding: are VAT and levies rounded per line or per invoice, and to
>    how many decimals?
> 5. For REFUND and PARTIAL_REFUND, what value `reference` must carry (the
>    original invoice number, or a new refund number), and when a credit
>    note should use the /note endpoint instead.
> 6. The exact flag spellings for cancellations (REFUND_CANCELATION or
>    REFUND_CANCELLATION; PURCHASE_RETURN_CANCELATION).
> 7. The rates and levies for categories RNT and EXC_PLASTIC, and
>    confirmation that the standard category is VAT 15 % plus NHIL 2.5 %
>    and GETFund 2.5 % on the same base.
> 8. The COVID-19 levy cut-off date (the documentation mentions both
>    1 January 2026 and 2025).
> 9. How taxpayers on the VAT Flat Rate Scheme should submit invoices
>    (endpoints, categories and rates).
> 10. The required `transactionDate` format and time zone, and the Ghana
>     Card number format and lookup response.
>
> Our first pilot client is [HiTrace legal name, TIN]. We would be grateful
> for sandbox credentials for them so we can complete testing.
>
> Kind regards,
> [Name, title, phone]
