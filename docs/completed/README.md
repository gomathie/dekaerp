# Completed plans

Plans whose work is built, tested and in production (user, 2026-11-12: one
folder for finished plans). They stay as the record of decisions and
verification; code comments and tests still point at them. Waiting work is in
[`../planned/`](../planned/README.md); living references (change log, handover
actions, UX findings, API access, running tests, Logistics) stay in `docs/`.

| Plan | Completed | Notes |
|---|---|---|
| [Help assistant (Deka AI)](help-assistant-plan.md) | 2027-01-02 | Built and in production; TRACE365 pilot is the owner's step |
| [Demo companies](demo-companies-plan.md) | 2027-01-02 | VOLTA (#7) and MERU (#8) filled in production beside NORTHSTAR (#10) |
| [Procedures (SOP library)](procedures-plan.md) | 2026-12-22 | Tasks 1-10 in production (library, versions, search, checks and notes, training, phone API, Google Doc import). Was planned #12 |
| [Water factory](../planned/01-water-factory-plan.md) | 2026-12-22 | WF-1 to WF-12 in production; the gate flow continues as planned #10. Was planned #11 |
| [Sales price lists](sales-price-lists-plan.md) | 2026-12-22 | PL-1 to PL-8 in production (UF-010). Was planned #9 |
| [Fleet](fleet-plan.md) | 2026-12-17 | F0, B0-B6 (vehicle bookings) and T1-T6 (GPS: PILOT v2/v3, Wialon, ProTrack365) in production, v1.21.x to v1.23.0. Open outside the code: real-account trials, vendor questions TQ1-TQ4, iTrackCare certificate. Was planned #3 |
| [Logistics](logistics-plan.md) | 2026-12-17 | Phase 1 (WP-1 to WP-13) and phase 2 (WP-14 to WP-22, WP-24, WP-25) in production; WP-23 carrier integration deferred. Was planned #7 |
| [Mobile view](mobile-view-plan.md) | 2026-12-17 | P1-P6 (2026-11-10) and P7-P8 (2026-12-17) built; P8 ships with v1.24.0. A check on a real iPhone and Android phone stays with the owner. Was unnumbered in planned |
| [Invoice page: Zoho parity](invoice-zoho-parity-plan.md) | 2026-12-14 | IZ-1 to IZ-8 in production (payments on the invoice, status and next step, email layout, reminders menu, write off, More menu, share link). IZ-9 Pay now needs a payment gateway and its own plan |
| [Rebrand Webkul → 365 Systems](rebrand-namespace-plan.md) | 2026-12-06 | Visible brand (A) 2026-11-13; namespace `Systems365\`, folder `plugins/systems365` and stored class names rewritten (B, RB-D7/RB-D8) in v1.19.0. `support/src/legacy-namespace.php` stays until a full release has no old-name hit. Was planned #2 |
| [Dashboard improvements](dashboard-improvement-plan.md) | 2026-12-03 | DB-1 to DB-10 shipped (DB-10 v1.21.8–v1.21.13); DB-11 production Overview refinement added 2026-12-22, not built. DB-4 browser check passed 2026-12-03 (16 views, 1440/390 px, light/dark); DB-11 review at 390/768/1440 px, no page overflow. U121, U122 carried to `docs/ux-findings.md`. Was planned #2 |
| [Inventory improvements](inventory-plan.md) | 2026-12-03 | I1–I8, I10, I11, FIFO and print logos in production (v1.18.21–v1.18.34). I9 and I12 wait until a client asks. HiTrace stays periodic (user). Was planned #4 |
| [Everyday flows and service invoices](flow-simplification-plan.md) | 2026-12-02 | The four wrong behaviours, D1–D7, U95–U100, Z1/Z2 expenses, reminders (manual, automatic, bulk), Add user, Paid now on bills, month-summary PDF: all in production (backlog A/B merged and live before v1.18.28). Carried over, not done: Z3 (download Zoho receipt files, U114) and U41 (bank charges on a payment, decided 2026-12-01); both in `docs/ux-findings.md`. Left out by the mockup: billable expenses, mileage, split receipts. Was planned #10 |
| [Reports and payment flow usability](reports-usability-plan.md) | 2026-12-02 | R-1 to R-9 in production: R-2 report PDFs (backlog A), R-3 Zoho payment comparison with U95–U100 built (backlog B), R-4 reconciliation and the statement template, R-5 lines without a product (v1.17.8). Was planned #9 |
| [Landing page brief](landing-page-brief.md) | 2026-12-02 | Moved out of this repository's queue (user, 2026-12-02): the landing page is its own repository `gomathie/deka-landing` (folder `../deka-landing`), where its work continues. Was planned #7 |
| [Multi-currency invoicing](multi-currency-plan.md) | 2026-11-25 | MC-1 to MC-3 in production since v1.17.0; "Post at the latest rate" and the phone bottom sheet in v1.17.1. Switched on for TRACE365. Was planned #10 |
| [Russian and Swahili](languages-ru-sw-plan.md) | 2026-11-23 | In production since v1.17.0 (2026-11-25). *Superseded:* "Built for the next monthly release, not yet in production." Locales `ru` and `sw` (one Swahili, D-LANG-1). Machine-assisted wording (D-LANG-2). In-app guides left in English. Was planned #3 |
| [Resource restructure backlog](restructure-backlog.md) | 2026-11-22 | Package F: every plugin converted to the split form/infolist/table layout on 2026-11-17 by script (`docs/upstream-structure-alignment-plan.md`), merged into develop 2026-11-20 (5e120a142), in production since v1.14.0. Was planned #3 |
| [Accounting](accounting-plan.md) | 2026-11-15 | A1–A7 in production; A4 country charts (Ghana, Zambia, SYSCOHADA for 17 OHADA states) in v1.11.0, standard VAT for every OHADA state in v1.11.1; rates are starting values each company maintains. Was planned #2 |
| [Reports](reports-plan.md) | 2026-11-15 | R1 Reports page, R2 cash flow, sales and purchases by product, in production since v1.10.0. R3 only if R1 is used. Was planned #4 |
| [What's New page](whats-new-plan.md) | 2026-11-12 | WN-1 to WN-6: safe rendering, parser fixes, search and filters, PDF, top-bar dot, plain-language notes, Unreleased rule. 21 tests passed |
| [Comprehensive SaaS review brief](comprehensive-review-brief.md) | 2026-11-12 | The audit brief itself. Reviewed against the code and checked phase by phase; its remaining work is the [#1 plan](../planned/05-comprehensive-review-plan.md), which stays in planned |
| [Unified product resource](unified-product-resource-plan.md) | 2026-11-12 | One product form on every module screen, contacts phase 3 and combination tests done. Suites green: Product 276, Sale 155, Purchase, Accounting 55, Partner 94, Account 137; InventoryFeature run pending at move time |
| [Attendance](attendance-plan.md) | 2026-11-12 | AT-0 to AT-7 in production; AT-5 kiosk stays a design note by decision. Suites: Attendance 32 + 2, Support 227, Employee 10 |
| [Module dashboards](dashboards-plan.md) | 2026-11-11 | Invoice, Sales, Purchase and Recruitment dashboards ported, then merged into the combined Overview |
| [Company Admin role and Users-list isolation](company-admin-role-plan.md) | 2026-11-10 | Company Admin role, company-scoped Users list (§4a), scoped-parent-read fixes (§4d–§4k). Pinned by `CompanyUserIsolationTest` |
| [SaaS administration and billing](saas-administration-billing-audit-plan.md) | 2026-11-12 (merged) | SAAS-00 to SAAS-15 built and tested. **Merged into** [#1 comprehensive review plan](../planned/05-comprehensive-review-plan.md): browser smoke, seat checks on imports/API, alerts and reconciliation, SAAS-14 docs continue there as CR-10 |
| [Agent review 2026-11-11](agent-review-2026-11-11.md) | 2026-11-11 | One-off review; its findings were acted on |
| [Harness² assessment](harness2-integration.md) | 2026-10-26 | Assessment finished: framework not installed, evaluation scenarios adopted |
