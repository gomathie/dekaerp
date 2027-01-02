# Planned work, in order of need

Plans decided or drafted but not finished (user, 2026-11-11). The number in
each file name is its place in the queue; renumber when priorities change.
When work on one begins, mark its status "in progress" here and in the plan.

| # | Plan | What | Status |
| --- | --- | --- | --- |
| 1 | [Water factory](01-water-factory-plan.md) | Blue Water's own workflow ([01-water-factory-plan.md](01-water-factory-plan.md), owner 2026-12-21): materials issued and returned per shift with a bag check, bagger register and pay, gate sales loaded with or without an invoice, security collections and handover, factory day close with floor count, differences decided by a manager; web and phone. Plan 11's delivery flow stays as the "standard" preset | Planned 2026-12-21, decisions D-GF-1..17 answered by the owner. GF-1 to GF-13 shipped (to v1.25.10); undoing and editing a difference decision shipped 2026-12-22, shift screens on the phone in v1.25.15. Blue Springs Water (#21) set up by hand in production 2027-01-02 (gate preset, no Logistics): shift, bag check, gate sale, day close all worked; works without Logistics and Fleet since v1.26.1. Left: the seven set-up improvements in `docs/ux-findings.md` ("Water factory set up by hand, Blue Springs") |
| 2 | [DEKA Admin](02-deka-admin-plan.md) | One top-bar tab for installation staff: platform overview (companies and plans, money, attention, system health), all companies, all users, staff audit, billing, modules, platform pages | Decided 2026-12-29 (D-CR-12..19), not started. Was CR-12 inside the comprehensive review |
| 3 | [Codebase cleanup](03-codebase-cleanup-plan.md) | Remove dead code with the `dead-code-cleanup` skill, adapted to Laravel and Filament (discovered and string-named classes, stored class names, run migrations) | **Planned, last in line (owner, 2026-12-29).** Nothing removed until the owner approves the candidate list (C2); ships with a monthly release |
| 4 | [Zoho Books sync](04-zoho-books-sync-plan.md) | What is confirmed, changed or deleted in DEKA appears in the company's Zoho Books (one way): customers, invoices, payments received, expenses | **Shipped in v1.20.0** (2026-12-10): ZS-1 to ZS-5 in production. Go-live needs the Zoho API client keys in Laravel Cloud (user), then HiTrace connects. ZS-8 decided 2026-12-16 (owner): per-company send and pull switches, one master per record type, hourly pull plus a button (§7b), not built |
| 5 | [Comprehensive SaaS review](../completed/comprehensive-review-brief.md) → [plan](05-comprehensive-review-plan.md) | Onboarding, commercial administration, currencies, partners; investor demo | **Nearly done; investor demo on 2026-12-17 (user, 2026-12-03).** Built and in production: CR-1..CR-7, CR-10, CR-11; CR-3 production acceptance run done 2026-11-14. ZAR and CDF are active in production (checked 2026-12-03); EUR stays off until a client bills in euros. Open (2026-12-05): CR-9 demo script drafted (`docs/investor-demo.md`), dry run done 2026-12-10 (all ten steps passed), deliverables 1-7 to do; invitation e-mails to check with the user; CR-3 second script (17-step billing lifecycle, local); CR-8 partners after the demo. *Updated 2026-12-29:* the investor demo date has passed; company #10 (NORTHSTAR GROUP LTD) is now DEKA's official public demo (owner, 2026-12-26): every needed module on, filled by `php artisan demo:populate --company=10`, visitors are Company Admin of #10 only, no nightly wipe. Done since: four billing plans created 2026-12-03, CR-6 DRC/Zambia check 2026-12-03, U21-U30 closed |
| 6 | [Mobile app (Expo)](06-mobile-app-plan.md) | Moved 2026-12-18 to the app repository: `../deka-mobile/docs/mobile-app-plan.md` (owner). This file is a pointer. Release 1: owner home and approvals, accounting, inventory, manufacturing (water factory), procedures; drivers last. Server endpoints are built here (MA-A6) | Building in `DEKA ERP/deka-mobile` with the app agent; stack React Native with Expo (2026-12-18). Added 2026-12-26 (owner): phase 0 dashboard parity with the web Overview (people use either the PWA or the app); push through the Expo push service (owner, 2026-12-28), not built |
| 7 | [CRM](07-crm-plan.md) | Phased port of upstream's core (leads, pipeline, teams, won/lost, quotation link) | Decisions accepted 2026-11-11. Waits for upstream CRM to be stable |
| 8 | [GRA E-VAT integration](08-gra-e-vat-plan.md) | Ghana certified invoices (QR, signature) through GRA's VSDC; opt-in per company, never required of unregistered taxpayers | Planning; drafted 2026-12-03, decisions D-GRA-1..12 accepted as recommended the same day; GRA questions Q-GRA-1..10 open |
| 9 | [ZRA Smart Invoice integration](09-zra-smart-invoice-plan.md) | Zambia certified invoices through ZRA's VSDC; the second provider of the GRA plan's `fiscal-invoicing` plugin | Planning; drafted 2026-12-03 while the user was away. D-ZRA-1..8 decided as recommended 2026-12-11 (user); ZRA's current spec still to be read in a browser (Z0); questions Q-ZRA-1..10 open |
| 10 | [Point of Sale](10-pos-extraction-plan.md) | Point of Sale from upstream | Planning only; first-version scope decided 2026-11-11. Least needed (user, 2026-11-13). Counter sales are partly covered in production (since 2026-11-22): "New direct sale" (walk-in customer, paid now, order and delivery in one save) and a printed receipt |
| 11 | [Payroll](11-payroll.md) | Multi-country payroll (Ghana, Zambia; Congo pending) | Planning only; all decisions made (DP-13 to DP-18 settled 2026-11-11). Needed by the pilots but the largest plan |

Reordered 2027-01-02 (owner: "rearrange the plans", by ease, easiest first; done plans to completed): water factory stays #1 (seven small set-up fixes left), DEKA Admin new #2 (moved out of the comprehensive review, was CR-12), codebase cleanup #12 → #3 (small, but still needs the owner's approval of the candidate list), Zoho Books sync #3 → #4, comprehensive review #4 → #5, mobile app #5 → #6 (built in its own repository), CRM #10 → #7, GRA #7 → #8, ZRA #8 → #9 (after GRA: same plugin), point of sale #11 → #10, payroll #9 → #11 (largest). Moved to completed: help assistant (was #2; only the TRACE365 pilot, the owner's step, remained) and demo companies (was #6; VOLTA and MERU filled in production 2027-01-02). References in code and live docs updated; text like "plan 03" in older entries keeps the old numbers.

Moved to completed 2026-12-17 (owner: "do the test fix and docs housekeeping"): Fleet (was #3) and Logistics (was #7), both in production, and the unnumbered mobile view plan (P1-P8 built). Renumbered: Zoho Books sync #4 → #3, GRA #5 → #4, ZRA #6 → #5, CRM #8 → #6, point of sale #9 → #7, payroll #10 → #8, price lists #11 → #9, mobile app #12 → #10, water factory #13 → #11, procedures #14 → #12. References in code, AGENTS.md and live docs updated ("plan 03" and "plan 07" now read "Fleet plan" and "Logistics plan"); older change-log entries keep the old numbers.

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
[`../completed/logistics-plan.md`](../completed/logistics-plan.md). The earlier note that it
stayed outside because code and tests referenced it no longer held (no code
or test names the file). Live references were updated. Older change-log
entries and handoff file lists keep the old path as the record of the time.
Help assistant added as #9 the same day.

*Superseded 2026-12-17:* "Also waiting: Mobile view (proposal, 2026-11-10;
parts already built)". P1-P8 are built; the plan is now
[`../completed/mobile-view-plan.md`](../completed/mobile-view-plan.md).

Finished plans are in [`../completed/`](../completed/README.md) (2026-11-12).
The SaaS administration plan's remaining work continues as CR-10 in
[#1](05-comprehensive-review-plan.md).

*Moved to completed 2026-12-22 (owner: "move plans 9, 11 and 12 to completed"):* Sales price lists, Water factory and Procedures are now in [`../completed/`](../completed/README.md). Mobile app became #9 and Water factory gate flow #10. The untracked `01-water-factory-plan.md` keeps its old number.
