# Deliverable 2: SaaS platform benchmark

DEKA ERP, investor demo of 17 December 2026. Written 2026-12-14 against
v1.21.12; production is v1.22.0 since 2026-12-15.

Brief: `docs/completed/comprehensive-review-brief.md`, Phase 2 and
Deliverable 2. Source of the findings: `docs/planned/01-comprehensive-review-plan.md`,
CR-2.

## 1. Scope and method

- **What was compared:** how a new client company is created, given its first
  administrator, priced, given modules and supported. That is DEKA's
  "company onboarding and commercial administration".
- **Who:** Pilot Telematics (the brief's primary reference), Odoo and
  ERPNext / Frappe.
- **When:** the benchmark was performed on **2026-11-12** (CR-2). Nothing was
  added for this report. The links below are the ones CR-2 recorded; CR-2
  records that date and no separate access date per link.
- **How:** documentation only. None of it was tried in a live Pilot, Odoo or
  ERPNext system. Every statement about another product below is therefore
  *documented*, not *observed*.
- **Not benchmarked:** Zoho, Microsoft Dynamics 365, Shopify and Stripe
  Billing are named in the brief but were not researched in CR-2. This report
  makes no claim about them.

Evidence labels used below:

| Label | Meaning |
|---|---|
| Documented | Read in the other vendor's public documentation on 2026-11-12 |
| Measured | Timed or counted on DEKA production, date given |
| Built (version) | Code and tests exist and are in production at that version |
| Planned | Decided, not built |
| Not verified | Stated in our records but not confirmed for this report |

## 2. Sources

| Product | Page | URL |
|---|---|---|
| Pilot Telematics (docs 7.10) | Creating an account | https://docs.pilot-gps.com/creating_an_account.html |
| Pilot Telematics | Setting up tariffs | https://docs.pilot-gps.com/setting_up_tariffs.html |
| Pilot Telematics | How to add a partner | https://docs.pilot-gps.com/how_to_add_a_partner.html |
| Odoo 19.0 | Companies | https://www.odoo.com/documentation/19.0/applications/general/companies.html |
| ERPNext / Frappe | Setting up | https://docs.frappe.io/erpnext/setting-up |

The brief also names `https://docs.pilot-gps.africa/` as a Pilot entry
point. CR-2 cites only the pages above.

## 3. Comparison at a glance

"Not researched" means CR-2 holds no finding for that cell. It does not mean
the product lacks the feature.

| Area | Pilot (documented) | Odoo (documented) | ERPNext (documented) | DEKA today | Evidence for DEKA |
|---|---|---|---|---|---|
| Company creation | One form: tax ID and a **required price plan** | Settings → Companies → New: name, address | First-run wizard: language and **country, which sets currency and fiscal year** | One form: name, country (currency fills in), administrator email, account type, plan (its modules tick themselves) | Measured 2026-12-10 dry run, v1.20.1: 5 fields, 21.4 s |
| First administrator | Created with the account; login and password returned | Invitation e-mail when the user is saved | Created in the wizard | Created in the same save as Company Admin plus a business role; invitation, or a password set by staff | Built; measured 2026-11-14 (v1.10.0) and 2026-12-10 |
| Users and rights | Roles and rights per account; some rights owner-only | Allowed companies and a default company per user; record rules | Role per user | Roles live inside each company membership; 8 ready-made role templates | Built (v1.11.1, v1.11.2); 8 offered in the 2026-12-10 dry run |
| Module setup | Not researched | Not researched | Not researched | The plan ticks its modules; staff can add one more per company | Built (v1.18.44); dry run: plan ticked exactly its 10 modules |
| Pricing and plans | Price plans per account or **per partner**; a change applies to new objects only | Plan-level licensing | Not researched | Four plans in USD, yearly = 10 × monthly | Built; plans created in production 2026-12-03 |
| Billing operations | Not researched (blocking: see below) | Not researched | Not researched | Invoices, payments, credit, extensions; company turns read-only when overdue | Built (SaaS packages SAAS-09 to SAAS-11); billing lifecycle covered by automated tests, not run in production on purpose |
| Partners / resellers | Partner with its own price plan, currency and login; sub-partners; one partner price list covers its accounts | Parent and branch companies | Many companies per site | None. A Multi-Company Admin manages an assigned set of companies | Planned (CR-8, after the demo) |
| Currency setup | Partner has a currency | Not researched | Country sets the currency | Country fills the base currency; staff add extra operating currencies per company | Built (CR-6); measured 2026-12-10: 3 currencies in one save |
| Blocking | Block and unblock users and vehicles; disabled-users list | Archive users | Disable users | Read-only company on overdue; user deactivation | Built |
| Support access | Not researched | Not researched | Not researched | "View as user": own password, a reason, 60 minutes, banner, audited | Built (SAAS-15); measured 2026-12-10: start 16 s, end 13 s |

## 4. Lessons, and what DEKA did with each

### Lesson 1. Put the price plan on the creation form (Pilot)

- **They do:** Pilot requires a price plan to create a client account, so the
  account is commercially complete in one step (documented).
- **DEKA before:** no plan on the form. The subscription was set on another
  screen: two trips (measured read-only, 2026-11-12).
- **DEKA did:** the plan is chosen on the create form and starts inside the
  same database transaction; a refusal rolls the whole company back (built
  2026-11-12). Choosing a plan ticks exactly its modules, and the save is
  refused while a plan module is unticked (built, v1.18.44).
- **Result:** dry run on 2026-12-10 (v1.20.1): the Growth plan ticked exactly
  its 10 modules, checked in the database.
- **Limit:** a "Test" account hides the plan; it gets one when it switches to
  commercial.

### Lesson 2. Let the country decide the currency (ERPNext)

- **They do:** ERPNext's first-run wizard sets currency and fiscal year from
  the country (documented).
- **DEKA before:** currency was required but not filled from the country,
  which sat in another section (measured read-only, 2026-11-12).
- **DEKA did:** choosing the country fills the base currency (built; the plan
  records v1.7.1, not verified in the change log). Dry run 2026-12-10: Ghana
  filled GHS.
- **Deliberately not done:** language and timezone from the country.
  Companies have no language or timezone column, so it would add schema for a
  default nothing reads yet. Revisit if a client needs it.

### Lesson 3. Create the first administrator with the company (Pilot, ERPNext)

- **They do:** Pilot creates the account's first login and returns its
  password. ERPNext creates the user in the wizard (documented).
- **DEKA does:** the first Company Admin is created in the same save, with a
  business role so they can assign the ready-made roles (built). Staff either
  send an invitation or set a password and hand it over.
- **Deliberately different:** DEKA never e-mails a password. The administrator
  chooses their own on first sign-in.
- **Result:** first sign-in to "Choose your own password" in 13.1 s (measured
  2026-12-10). Each company shows a setup status: Invited, Active, Invitation
  expired, No administrator (built, CR-7; "Active" seen in production on
  2026-11-14).

### Lesson 4. Give companies ready-made roles (all three)

- **They do:** all three assign roles per user; Odoo adds allowed companies per
  user (documented).
- **DEKA did:** 8 ready-made role templates (Finance Manager, Accountant, HR
  Manager, Payroll Officer, Sales Manager, Inventory Manager, Logistics
  Manager, Standard Employee) (built; assignable in production after hotfixes
  v1.11.1 and v1.11.2).
- **Before / after:** 1 role offered to a new administrator (2026-11-12) → 8
  (2026-11-14 and 2026-12-10). A colleague was added in 14.6 s in the dry run.
- **Deliberately not done yet:** a separate editable copy of each role per
  company. Roles are shared across the installation and edited by staff. A
  per-company copy is a larger, security-sensitive change, kept for when a
  client asks for it.

### Lesson 5. Keep multi-company access narrow (Odoo)

- **They do:** Odoo gives each user allowed companies and a default company
  (documented).
- **DEKA does:** users belong to companies through memberships. Only
  installation staff may switch company. Client staff stay in their own
  company, because DEKA's clients are unrelated businesses (built; a
  deliberate product decision).

### Lesson 6. A partner is a price list plus a login (Pilot)

- **They do:** a Pilot partner has its own price plan, currency and login, can
  have sub-partners, and one partner price list covers all its accounts
  (documented).
- **DEKA today:** no partner model. A Multi-Company Admin can already manage
  an assigned set of companies.
- **DEKA will:** CR-8, a partner with a default plan that covers its clients,
  who sees commercial status only and never a client's accounting, HR or
  payroll records. Planned after the demo (owner decision, 2026-11-12,
  confirmed 2026-11-14). Pilot's model is the small, clear target.

### Lesson 7. Pricing changes apply forward (Pilot)

- **They do:** a Pilot tariff change applies to new objects only (documented).
- **DEKA does:** a posted platform invoice keeps a snapshot of its issuer, tax
  and amounts; later configuration cannot rewrite it, with a database rule as
  backstop (built, SAAS-10). Equal in effect.

### Lesson 8. Block, do not delete (all three)

- **They do:** block, archive or disable users (documented).
- **DEKA does:** user deactivation, and a whole company turns read-only when an
  invoice is overdue past its grace period, then writable again once paid
  (built). Already equal.

## 5. Where DEKA goes further than the benchmarked documentation

These are DEKA features; CR-2 recorded no equivalent in the pages read, so no
claim is made that the other products lack them.

| Feature | Evidence |
|---|---|
| Setup status per company, with "Resend invitation" | Built (CR-7) |
| Support access with own password, reason, 60-minute limit, banner, audit | Built (SAAS-15); measured 2026-12-10 |
| Extra operating currencies per company, enforced on invoices, bills, orders and the API | Built (CR-6); measured 2026-12-10 |
| Company activity log: who changed or deleted what | Built (CR-11); seen in production 2026-11-14 |
| Seat limits counted on every way a user is added | Built (SAAS-06/07) |

## 6. Open points

| Item | State |
|---|---|
| Live trial of Pilot, Odoo or ERPNext | Not done; all comparisons are documented only |
| Zoho, Dynamics 365, Shopify, Stripe Billing | Not benchmarked |
| Partners / resellers | Planned (CR-8) |
| Invitation e-mail arrival in the dry run | Not verified: the dry run set passwords instead |
