this is the workflow for blue spring. We need to build or adjust we we have to fit the workflow
Build what we do not have, and make sure we can make inputs in web or on mobile.

# Blue Water Factory — Operations Workflow

**Purpose:** Operational blueprint for the Blue Water factory management module in DEKA ERP.

**Scope:** Daily material issuance, sachet water production, bagger output, packaging waste, sales, loading, and end-of-day reconciliation.

The quantities in the worked examples are illustrative, not actual factory records.

## 1. Operational roles

| Role | Responsibilities |
|---|---|
| Cashier | Issues film rolls and outer packaging bags to operators, receives payments, issues invoices, receives unused packaging bags at day-end, and follows up on loading without invoices. |
| Machine operator | Fits rolls on machines, allocates outer bags to baggers, replaces spoiled bags, records individual production, counts and records daily waste, and returns unused bags to the cashier. |
| Bagger | Packs water sachets into assigned outer bags, surrenders spoiled bags to the operator for replacement, and makes unused bags available for counting at the end of the shift. The bagger does not record waste. |
| Driver | Pays for water, obtains an invoice when the cashier is available, and presents it to the loader. When the cashier is absent, pays security and proceeds to loading. |
| Security | Receives payments on behalf of the cashier when the cashier is unavailable; subsequently hands over payments for verification. |
| Loader | Loads water and records the actual quantity loaded, with or without an invoice. |
| System | Calculates reconciliation balances, flags discrepancies and outstanding invoices, and maintains records of production and dispatch. |

## 2. Complete operational flow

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

## 3. Daily material issuance

### Start of the day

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

## 4. Bagger production and spoiled bag replacement

### Standard assignment

- Operator issues an assigned quantity of empty outer bags to each bagger.
- Bagger packs sachets into those bags.
- At the end of the shift, the operator counts unused bags and records the bagger's actual output.

### Spoiled bag exchange

1. Bagger takes any spoiled outer bag to the operator.
2. Operator receives the spoiled bag and records the waste.
3. Operator issues a new outer bag as a one-for-one replacement.
4. Bagger resumes production.

**Replacement bags do not increase the assigned production target.** They increase the amount of packaging consumed. The operator is responsible for recording and counting waste, not the bagger.

At the end of the day, the operator counts the total wasted outer bags and records the daily waste total. Individual exchange records, if captured, must be reconciled to that total rather than added to it a second time.

### Formulas

- Bagger output = Assigned bags − Unused assigned bags returned
- Packaging consumed = Finished bags produced + Spoiled outer bags
- Physical bags supplied to bagger = Assigned bags + Replacement bags

These formulas assume one-for-one replacement of spoiled bags and no other unresolved losses. Actual physical shortages must be investigated, not silently treated as production.

### Example — Kofi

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

### Example daily production register

| Bagger | Assigned bags | Unused assigned bags returned | Finished bags |
|---|---:|---:|---:|
| Kofi | 500 | 50 | 450 |
| Isaac | 500 | 0 | 500 |
| Other baggers (combined example) | 3,700 | 150 | 3,550 |
| **Total** | **4,700** | **200** | **4,500** |

The 200 unused bags from bagger assignments are only part of the operator's final unused balance. The operator also retains unallocated packaging from the daily issue.

## 5. Sales, payment and loading

### Route A — Cashier available

1. Driver visits the cashier.
2. Cashier receives payment and issues an invoice.
3. Driver presents invoice to loader.
4. Loader verifies the invoice and records the actual quantity of water loaded.
5. The loading transaction is linked to the invoice.
6. Finished goods stock is reduced by the quantity actually loaded.

### Route B — Cashier unavailable

1. Driver pays the available security officer.
2. Driver proceeds to loading without an invoice.
3. Loader records the actual quantity loaded using the **Without invoice** option.
4. Finished goods stock is still reduced by the quantity actually loaded.
5. System flags the loading record as **Pending invoice** and reminds the cashier.
6. When the cashier becomes available, security hands over the payment.
7. Cashier verifies the payment and issues an invoice linked to the original loading record.
8. Pending invoice status is resolved without creating a duplicate loading transaction or deducting stock again.

### Recommended loading record fields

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

## 6. End-of-day packaging reconciliation

1. Operator records the final output of each bagger for the day.
2. Operator totals daily finished production.
3. Operator physically counts all wasted outer bags and records total waste.
4. System calculates the expected unused bags to return.
5. Operator counts and returns all unused bags, including unallocated bags and bags returned by baggers.
6. Cashier counts and confirms the quantity actually returned.
7. System calculates shortage or surplus.

### Formulas

- Total production = Sum of all bagger finished outputs
- Expected unused return = Total outer bags issued by cashier − Total production − Total packaging waste
- Return variance = Actual unused bags returned − Expected unused return
- Total outer packaging consumption = Finished production + Packaging waste

A negative variance is a shortage; a positive variance is a surplus. Zero means the packaging account is fully reconciled.

### Worked example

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

## 7. End-of-day finished goods reconciliation

Packaging reconciliation is separate from finished water inventory reconciliation.

Track the opening balance, finished bags produced, actual bags loaded under both loading options, and remaining finished goods on the floor.

### Formulas

- Total loaded = Loaded with invoices + Loaded without invoices
- Expected closing stock = Opening stock + Production − Total loaded
- Floor variance = Actual physical floor count − Expected closing stock

If the factory separately records finished water losses, returns, or other stock adjustments, include those in expected closing stock with the correct sign. Packaging waste must not be deducted again from finished water stock.

### Worked example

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

## 8. Daily closing report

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

## 9. Suggested DEKA ERP module structure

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

### Suggested records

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

## 10. Business rules and recommended controls

### Confirmed operating rules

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

### Proposed implementation controls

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

## 11. Acceptance scenarios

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

## 12. Items for later confirmation

These are outside the validated outer-bag workflow and should be agreed before implementation:

- Film-roll consumption, partial rolls, and roll returns.
- Whether additional non-replacement bag allocations may be made during a shift.
- How finished production is recorded before daily closing when loading takes place concurrently.
- Handling other finished-water losses, returns, or stock adjustments.
- How multiple operators/shifts hand over materials and production records.
- Detailed cashier/security cash handover, approval and correction permissions.

---

**Design principle:** Every outer bag issued must be accounted for as finished output, packaging waste or unused return. Every finished water bag and every loading transaction must also be accounted for independently.
