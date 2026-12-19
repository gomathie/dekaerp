# Planned work, in order of need

Plans decided or drafted but not finished (user, 2026-11-11). The number in
each file name is its place in the queue; renumber when priorities change.
When work on one begins, mark its status "in progress" here and in the plan.

| # | Plan | What | Status |
| --- | --- | --- | --- |
| 1 | [Comprehensive SaaS review](../completed/comprehensive-review-brief.md) → [plan](01-comprehensive-review-plan.md) | Onboarding, commercial administration, currencies, partners; investor demo | **Nearly done; investor demo on 2026-12-17 (user, 2026-12-03).** Built and in production: CR-1..CR-7, CR-10, CR-11; CR-3 production acceptance run done 2026-11-14. ZAR and CDF are active in production (checked 2026-12-03); EUR stays off until a client bills in euros. Open (2026-12-05): CR-9 demo script drafted (`docs/investor-demo.md`), dry run done 2026-12-10 (all ten steps passed), deliverables 1-7 to do; invitation e-mails to check with the user; CR-3 second script (17-step billing lifecycle, local); CR-8 partners after the demo. Done since: four billing plans created 2026-12-03, CR-6 DRC/Zambia check 2026-12-03, U21-U30 closed |
| 2 | [Help assistant ("Ask DEKA")](02-help-assistant-plan.md) | A chat that answers questions from the in-app guide, then knows the page, then (if decided) the company's own figures | **Building** (user, 2026-12-10: "build plan 2 and 5 in its entirety"). AQ1-AQ10 decided 2026-12-10; company-data tools (A3) built now, opt-in per company |
| 3 | [Fleet](03-fleet-plan.md) | New plugin: vehicles, drivers, GPS tracking (PILOT, ProTrack365, Wialon) and vehicle bookings (staff request, supervisor approves), for companies with or without Logistics (NGOs, schools, government) | **Building** (user, 2026-12-10). Name and booking decisions VB1-VB12 decided; TQ6-TQ8 decided 2026-12-10; TQ5 (plain HTTP for ProTrack365) to confirm before T4; vendor questions TQ1-TQ4 open |
| 4 | [Zoho Books sync](04-zoho-books-sync-plan.md) | What is confirmed, changed or deleted in DEKA appears in the company's Zoho Books (one way): customers, invoices, payments received, expenses | **Shipped in v1.20.0** (2026-12-10): ZS-1 to ZS-5 in production. Go-live needs the Zoho API client keys in Laravel Cloud (user), then HiTrace connects. ZS-8 decided 2026-12-16 (owner): per-company send and pull switches, one master per record type, hourly pull plus a button (§7b), not built |
| 5 | [GRA E-VAT integration](05-gra-e-vat-plan.md) | Ghana certified invoices (QR, signature) through GRA's VSDC; opt-in per company, never required of unregistered taxpayers | Planning; drafted 2026-12-03, decisions D-GRA-1..12 accepted as recommended the same day; GRA questions Q-GRA-1..10 open |
| 6 | [ZRA Smart Invoice integration](06-zra-smart-invoice-plan.md) | Zambia certified invoices through ZRA's VSDC; the second provider of the GRA plan's `fiscal-invoicing` plugin | Planning; drafted 2026-12-03 while the user was away. D-ZRA-1..8 decided as recommended 2026-12-11 (user); ZRA's current spec still to be read in a browser (Z0); questions Q-ZRA-1..10 open |
| 7 | [Logistics](07-logistics-plan.md) | Shipments, dispatch (built, in production); phase 2 WP-14 to WP-24; WP-25 fleet utilisation KPIs. Vehicles, drivers and GPS move to Fleet (#3) | Moved here 2026-12-05 (user). WP-25: mockup reviewed and K1-K4 decided as recommended 2026-12-11; ready to build. WP-26 and WP-27 moved to the Fleet plan |
| 8 | [CRM](08-crm-plan.md) | Phased port of upstream's core (leads, pipeline, teams, won/lost, quotation link) | Decisions accepted 2026-11-11. Waits for upstream CRM to be stable |
| 9 | [Point of Sale](09-pos-extraction-plan.md) | Point of Sale from upstream | Planning only; first-version scope decided 2026-11-11. Least needed (user, 2026-11-13). Counter sales are partly covered in production (since 2026-11-22): "New direct sale" (walk-in customer, paid now, order and delivery in one save) and a printed receipt |
| 10 | [Payroll](10-payroll.md) | Multi-country payroll (Ghana, Zambia; Congo pending) | Planning only; all decisions made (DP-13 to DP-18 settled 2026-11-11). Needed by the pilots but the largest plan |
| 11 | [Sales price lists](11-sales-price-lists-plan.md) | UF-010: per-company price lists (percentage or per item, volume tiers), one per customer, giving the starting price on invoices, quotations and sales orders through one resolver; never reprices saved documents | Design drafted 2026-12-11, waiting for the user's approval (PL-D1..D10, questions PL-Q1..Q10). Production has no price-list data |
| 12 | [Mobile app (Flutter)](12-mobile-app-plan.md) | A work app for warehouse staff and drivers, plus push notifications, on the existing Sanctum API; offline counts and deliveries. Not a copy of the ERP | Approved 2026-12-12 (user: "accept all as recommended"): MA-D1..D9, HiTrace warehouse first, app named "DEKA", store accounts owned by the company, owner dashboard later. On hold until the user starts it in its own repository (user, 2026-12-12); M0 API work here starts then, not before. Stack: Flutter (user, 2026-12-16), replacing the Expo choice of 2026-12-12 |
| 13 | [Water factory](13-water-factory-plan.md) | Sachet-water factory for an investor-group company (Blue Springs Water test company): shift production with actual film use and rejects, cost per bag, batch hold and release, lot trace, truck loading, delivery-only closeout; van sales and offline priced as branches | Plan drafted 2026-12-14 (benchmark, code audit, production read-only check). D-WF-1..9 answered 2026-12-14 (delivery-only, no offline). Waiting for implementation approval. Not possible for the 2026-12-17 demo; §8 lists what configuration alone can show |
| 14 | [Procedures (SOP library)](14-procedures-plan.md) | Per-company library of written procedures for TRACE365 (device setup) and HiTrace (vehicle installs): steps with photos, copyable commands, linked products, owners who re-check, field notes, versions, training tracks, phone step view, Google Docs import, Deka AI answers | Mockup approved 2026-12-17 (owner); plan written the same day. Q1-Q3 answered 2026-12-17: staff only, every plan, no private spaces; built one task at a time with a reviewer per task. **Built 2026-12-19 (Tasks 1 to 11), not released**; left: rollout (§5), browser check, a real Google Doc with tabs |

Moved to completed 2026-12-14 (user: "move plan 11 to completed"): Invoice page: Zoho parity (was #11), IZ-1 to IZ-8 built and in production; IZ-9 (Pay now) needs a payment gateway and its own plan. Now [invoice-zoho-parity-plan.md](../completed/invoice-zoho-parity-plan.md). Renumbered: price lists #12 → #11, mobile app #13 → #12, water factory #14 → #13; references in code and live docs updated, older change-log entries keep the old numbers.

Moved to completed 2026-12-14 (user: "mark 14 done"): Overview tabs (DB-10, was #14), shipped in v1.21.8 to v1.21.12; its record is [dashboard-improvement-plan.md](../completed/dashboard-improvement-plan.md). Water factory #15 → #14.

Reordered 2026-12-10 (user: "rearrange the plans", by what is being worked now): Fleet #5 → #3, Zoho Books sync #10 → #4, GRA #3 → #5, ZRA #4 → #6, Logistics #6 → #7, CRM #7 → #8, point of sale #8 → #9, payroll #9 → #10. References updated; older change-log entries keep the old paths.

Renumbered 2026-12-06: the rebrand (#2) shipped in v1.19.0 and moved to
`docs/completed/rebrand-namespace-plan.md`; every later plan moved up one.

Reordered 2026-12-05 (user: "arrange 3 to 10 in order of complexity and ease, 3 being the easiest"): help assistant #9 → #3, GRA E-VAT #6 → #4, ZRA #7 → #5 (after GRA: it is the second provider of the same plugin), Fleet #10 → #6, Logistics phase 2 #8 → #7, CRM #4 → #8, point of sale #5 → #9, payroll #3 → #10. Ease, not urgency: payroll is still needed by the pilots, and the GRA and ZRA plans wait on answers from the tax authorities.

Moved to completed 2026-12-03 (user: "complete dashboard and inventory at
once"): Dashboard improvements (was #2; the DB-4 browser check passed on
production the same day) and Inventory improvements (was #4; I9 and I12 wait
for a client, and HiTrace stays periodic by decision). Renumbered: rebrand
#3 → #2, payroll #5 → #3, CRM #6 → #4, point of sale #7 → #5, GRA E-VAT
#8 → #6.

Moved to completed 2026-12-02 (user: "the landing page is not here ... update to
done and check all the others"): Landing page brief (was #7; its work lives in
`gomathie/deka-landing`), Reports and payment flow usability (was #9, R-1 to R-9
in production) and Everyday flows (was #10, in production; Z3 and U41 carried
over to `docs/ux-findings.md` as U114 and U41). Point of Sale renumbered #8 → #7.
Every plan was checked against the change log and production the same day.

Moved to completed 2026-11-25: Multi-currency invoicing (was #10, all of it
in production since v1.17.0/v1.17.1). No renumbering needed: it was last.

Moved to completed 2026-11-23: Russian and Swahili. Rebrand is #3,
inventory #4, payroll #5, CRM #6, landing page #7, point of sale #8,
reports usability #9, multi-currency #10.

Reordered 2026-11-22 (user): dashboards #2, languages #3, rebrand #4.

Moved to completed 2026-11-22: Resource restructure (merged 2026-11-20,
in production since v1.14.0). Languages moved up, right after
dashboards (user, 2026-11-22); reports usability became #10.

Moved to completed 2026-11-15: Accounting (A4 shipped in v1.11.0) and
Reports (shipped in v1.10.0); the rest renumbered. Renumbered again
2026-11-19: Dashboard improvements placed at #4, after the restructure
(user); Inventory to POS moved down one.

*Superseded in part 2026-11-30 (user: "let bring inventory back to our side"):*
Inventory (#4) is ours again. Payroll (#5) and CRM (#6) stay elsewhere.

**Owned elsewhere (user, 2026-11-13):** Inventory (then #4), Payroll (now #3) and CRM
(now #4) are built by another developer on a separate branch. Agents on this
branch do not start them; keep shared code (products, employees, partners,
accounting) compatible and note any change there in `docs/change-log.md`.

Order re-set 2026-11-13 (user: "POS to the end; arrange the rest by ease of
completion and need"). Previous order: review, restructure, payroll,
inventory, CRM, POS, accounting, reports, landing page, rebrand.

Moved here 2026-12-05 (user: "bring back to planned and follow the flow"):
the Logistics plan, from `docs/logistics-plan.md` to #8
[`07-logistics-plan.md`](07-logistics-plan.md). The earlier note that it
stayed outside because code and tests referenced it no longer held (no code
or test names the file). Live references were updated. Older change-log
entries and handoff file lists keep the old path as the record of the time.
Help assistant added as #9 the same day.

Also waiting: [Mobile view](mobile-view-plan.md) (proposal, 2026-11-10; parts
already built, see `docs/change-log.md`).

Finished plans are in [`../completed/`](../completed/README.md) (2026-11-12).
The SaaS administration plan's remaining work continues as CR-10 in
[#1](01-comprehensive-review-plan.md).
