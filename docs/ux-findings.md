# UX findings

## Water factory set up by hand, Blue Springs Water #21 (2027-01-02, production)

Owner asked for a hand set-up to judge the flow. Fixed the same day (v1.26.1, v1.26.2): factory required Logistics; lots hidden so film went in without a roll; lots could not be switched on; gate sachet kept the quality hold; shift page did not show who started it; "on hold for QC" message on gate shifts; a deleted company's accounts offered to others (gate sale 500, DEKAERP-36).

All seven fixed in v1.26.4 (2027-01-02). They were, in order of pain:
1. Starter products come with no price, no cost and no bill of materials, and a shift is refused without a BOM. Setup could create the sachet BOM (film kg per bag, packing bag, label) and ask for the selling price.
2. The film used on a shift (56 kg) can exceed the rolls handed out (one 50 kg roll) with no warning.
3. The closing report opens at 0 when the previous day was never closed, so "Expected on the floor" goes negative. Warn "yesterday is not closed" or open at the floor's stock.
4. The gate sale product list shows Logistics service products (Freight, Pickup, Storage...). Show only goods that can be sold at the gate.
5. Turning the factory on took three steps (module grant, Logistics switch, factory switch); now two. A single "Start water factory" on the company page would be one.
6. Saving a shift edit shows no confirmation.
7. Changing a company's base currency leaves its cash and bank journals in the old currency, so bank reconciliation refuses (MERU #8, DEKAERP-35; fixed by hand). `BaseCurrencyChange` should offer to move journals without entries.

## Procedures library navigation (2026-12-24)

- Two sidebars (module menu plus the Library's spaces tree) made the page feel
  crowded and pushed the list right. Fixed: spaces moved to a bar across the
  top, one click per space.
- A folder tree several levels deep is hard to scan on a phone. Now chips for
  the level below and crumbs for the way back.
- Open idea: show each space's newest procedure title under its tab on wide
  screens, so a reader sees what changed without opening it.

## Overview figure cards on a phone (2026-12-17, mobile plan P8)

- Before: one figure card per row on a phone, so a tab with five figures
  pushed its charts about four screens down. Now two per row from 360px.
- At 360px a long amount ("GH₵ 99,999.99") takes two lines, breaking after
  the currency. That reads well; a shorter amount format on phones (as
  `compact_money()` does from 100,000) would keep it on one line if people
  find two lines busy.
- An odd number of cards leaves the last one alone at half width. Acceptable;
  stretching it would make one card look more important than the others.
- Still to check on a real iPhone and Android phone after the next deploy.

## Six-month charts in production (2026-12-13, v1.21.12 check)

- "My Company" shows one chart (Sales over time); purchases, transfers,
  deliveries and bank movement are all zero there, so those charts stay
  hidden as designed. A company with one active month gets a single peak,
  which reads as a spike rather than a trend. Worth considering: below
  two non-zero months, show the figure alone instead of a chart.
- The chart has no value scale, as in the approved mockup; the summary
  line and the aria-label carry the numbers. If people ask "how many in
  October?", a hover value per month is the next step.
- A single chart on a tab spans the full width; with two it splits in
  half. Fine at 1440 px; on a phone each takes the full width.
- *Done 2026-12-14 (unreleased):* a chart now needs two active months,
  and each month prints its value under its name and on hover. The
  full-width single chart was kept on purpose (docs/change-log.md).

## Overview group tabs in production (2026-12-13, v1.21.9 check)

- A group tab now opens on its figure cards alone, and every chart and list
  sits behind "Show every chart and list". Before this, Sales & purchases
  stacked more than 20 widgets below the board. Still open: the mockup's
  small area chart per module card was not built, so the cards show a
  sparkline only where the module already supplies one.
- On Accounting the tab had one figure card and no "show more" button, and
  the row looked sparse on a wide screen. Fixed in v1.21.10: "Bank lines to
  reconcile" has its own card, with draft entries as its note.
- Hovering over the sidebar while a screenshot is taken leaves its flyout
  open over the board. This is an existing hover effect, not new, but on
  touch laptops the flyout can stay open until the next click.

## Create company, invoice page and Ask DEKA against Zoho (2026-12-11)

- Create company did nothing, with no message, when a plan was picked and
  the account type was then switched to Test: a hidden field's value was
  still sent and refused. Fixed in v1.21.3. More widely, a form that
  rolls back should always say why; a refusal on a hidden field gave the
  person nothing to act on.
- Zoho Books shows a floating "Need Assistance?" pill at the bottom right
  that opens a "Virtual Assistant" panel with a greeting and option
  buttons. A floating button was tried and removed the same day: the user
  prefers the assistant (now "Deka AI") in the top bar. It keeps the
  greeting. Still open: the top-bar icon is small and has no text label, so
  a new user may not notice it.
- The invoice page header is getting crowded (Print & Send, Reminders,
  Preview, Pay, Confirm, Credit note, Reset, More). Zoho keeps three or
  four buttons and puts the rest in menus; worth a pass that moves the
  rarely used ones (Reset to draft, Set as checked) into More.

## Ask DEKA (2026-12-10, plan 02, built while the owner was away)

- No mockup step was taken: the panel follows the Help page's look and
  was checked only through Livewire tests, not in a browser. Check on
  production with TRACE365 (the pilot) before widening it: the answer
  width on a phone, and whether the sources list under an answer is easy
  to tell apart from the answer itself.
- The model often answers "Steps:" followed by a list; the first renderer
  printed that as one paragraph with dashes. It now keeps the list. Long
  answers may still need a "show more" fold.
- With no provider key set the button stays visible to people who may
  ask, and they get "Ask DEKA is not set up yet. Help still works." Hiding the button until a
  key is set may read better.

## New invoice in a Zambia and a DRC test company (2026-12-04, CR-6 check)

- Typing an item that is not a product stopped the form with a server
  error (DEKAERP-2N, fixed in v1.18.37). Before the error the total read
  $0.00 while a price was already entered, so the page looked frozen
  rather than broken.
- The currency chips on a new invoice offered only the company currency;
  for a company selling in USD as well, the choice must be made in the
  currency field. Worth showing the company's other active currencies.
  *Corrected 2026-12-05:* the chips were not missing currencies; they
  were hidden because "Ask which currency each sale is in" was off for
  the test companies, so only the Currency list (preselected with the
  company currency) remained. *Fixed in v1.18.43:* a
  company that lists other currencies is always asked, with nothing
  preselected; the customer's last used currency is marked on its chip.
- A posted invoice in another currency shows no warning when the rate
  used is zero or missing (#434 was booked 1:1 with nothing on screen).
  The posting summary could refuse or warn on a rate of 0. *Fixed in
  v1.18.40:* confirming such an invoice is refused with a message asking
  for a rate.
- A mistyped admin address (for example /admin/inventory) shows the 404
  page rather than the dashboard notice: the route is matched before the
  session starts, so the signed-in redirect cannot apply. The page's
  "Go to the dashboard" button covers it.
- A new company with Inventory had no warehouse, so nothing could be
  delivered; v1.18.37 adds "Head office" by default. Nothing on the
  Inventory dashboard said why Receipts and Deliveries were empty.
  *Fixed in v1.18.43:* the empty dashboard now says the
  company has no warehouse yet, with "Create warehouse" for people who
  may create one.
- Cancelling a posted invoice takes two steps: Reset To Draft (with a
  reason), then Cancel. The reset dialog's own buttons are "Submit" and
  "Cancel", so "Cancel" means "close the dialog" there and "cancel the
  invoice" one step later. A "Cancel invoice" label on the action, or
  "Close" on the dialog, would remove the doubt. A cancelled invoice also
  still offers Print & Send (checked on #434 and #435 after v1.18.39).
  *Fixed in v1.18.40:* the reset dialog (invoices and payments) now says
  "Close". *Fixed in v1.18.41:* Print & Send is hidden on a cancelled
  invoice. *Fixed in v1.18.43:* Cancel on a posted document
  is one step, asking only for the reason; one with a payment or credit
  applied is refused with a message saying to remove it first.

## Chatter on an invoice, HiTrace (2026-12-01, production note on INV-2026-00001)

- The chatter opens from an icon-only button with a count badge beside the
  page title; nothing says "Notes" or "History". A first-time user looking
  for "add a note" does not find it. A label (or "Notes" beside the icon)
  would help.
- The panel shows "Loading Chatter..." for a few seconds on every open. A
  note added a moment ago is not visible until it finishes, which looks like
  it was lost. Worth loading the latest messages with the panel.
- The Log Note dialog is clear: one editor, files, Log. Good.

## Purchases and product stock, TRACE365 (2026-11-30, production checks v1.18.3 to v1.18.5)

- Production read-only checks (test admin, scripted): the purchase-order list,
  new purchase order, new product and new invoice pages all open; What's New
  shows each version. No click-through of Goods received or opening stock in
  the browser yet; the behaviour is covered by tests only.
- Root cause of the client complaint was navigation, not data: a draft sat
  under "Request for Quotation" and confirmed orders under "Purchase Orders".
  Now one list with tabs. Worth watching: the list opens on All; if clients
  mostly want open work, Draft or To receive may be a better first tab.
- Statuses read Draft / Sent to vendor / Confirmed instead of RFQ wording.
  The record's sub-navigation and form titles may still say "Request for
  Quotation" in places that were not reviewed; check in the browser.
- Goods received is a tick box inside Confirm's "Are you sure?" dialog. It is
  easy to miss; a short line under it saying stock rises at once is there, but
  a visible stock change notice after confirming would reassure more.
- Product form: cost price is entered under Pricing and repeated in the stock
  line under Track inventory. Two places for one figure can confuse; moving
  the cost input itself into the stock area for goods is a possible follow-up.
- The customer portal is not published in production (the site root sends to
  the admin sign-in), so the new portal entitlement check was not exercised
  in the browser.

## CR-10 SaaS administration (2026-11-30, in progress)

- Local browser/Mailpit smoke has not started; no screenshots or click-through
  results are claimed. The historical 2026-11-14 production journey is not a
  substitute for this local-only pass.
- Code review found the Website entitlement middleware was never attached to
  the customer panel. It is now placed after customer authentication and is
  persistent for Livewire requests, so removing a company's Website grant
  takes effect on the next request. Shared customers without a company remain
  eligible. The registration test passes; the full SupportFeature result is
  still pending.
- One SupportFeature full run has emitted failure markers, but the suite has
  not reported its names or exceptions yet. UX impact is not assessed until
  those results are inspected.

## Company Email and SMS settings (2026-11-30, D16)

- Review only, no browser pass: one company action handles email and SMS. Its
  email section starts selected to preserve the existing mail-server flow, so
  an admin setting up SMS alone must turn off the email toggle. Separate
  section actions or a clearer initial choice could make single-channel
  changes more obvious. If email saves successfully before the SMS test fails,
  the action has partial success; make that state explicit in the dialog. Verify
  both cases in a browser before redesigning it.
## Monthly summary PDF (2026-11-30, backlog G)

The action lives on Accounting Overview, where owners already look at money
figures. It uses a calendar date field displayed as a month; any day chosen
produces that whole month. A month-only picker would remove that small
ambiguity. The PDF caps expense accounts at five and totals the remainder as
Other to protect the one-page layout. Aging follows the current Aged receivable
and Aged payable reports, which classify today's open residuals against the
selected month-end date; the PDF states this so readers do not mistake it for
a historical ledger reconstruction. Livewire tests cover the action and PDF;
browser review was not performed.

## Zoho import (2026-11-28, backlog B)

- Review observation, no browser pass: sales receipts already enter through the
  invoice/payment model, but optional receipts were absent from the export
  counts. Counts now include receipts and bills. Settled bills have an explicit
  preflight refusal so an operator cannot mistake them for unpaid liabilities.
- Vendor advances and overpayments use the existing posted supplier-payment
  record and its open payable balance; later bill applications come from the
  export and reconcile that same payment. No separate advance screen is needed.
## Invoice reminders (2026-11-29, backlog C)

- Review and Livewire tests, no browser pass: overdue posted invoices were
  unselectable because selection served only draft deletion. They can now be
  selected for reminders, with a separate refusal preventing posted deletion.
  The native selection cap is 200 for invoice-list bulk operations, including
  draft deletion, so select-all cannot load an unbounded posted history.
- Bulk confirmation states the 200-row bound, skipped ineligible rows and daily
  deduplication. Automatic controls explain activation without a historical
  batch and the responsible account. PDFs attach in memory rather than leaving
  a temporary public file.
## Customer quick-create currency (2026-11-29, backlog D)

The invoice's short customer dialog now uses the full contact form's optional
currency field and helper. Quotation quick-create already includes that field
through CustomerResource; selection now applies the same DocumentCurrency rule.
No extra required field or modal was added. Reviewed in source; browser pass
not performed. Regression coverage mounts the actual dialogs.
## Company Admin Add user (2026-11-29, backlog E)

One modal offers invitation or password setup for the active company. The
invitation asks for email and one assignable role template; the person supplies
name and password when accepting. More options keeps the full form for custom
roles. Seat refusals show a notification because the short form has no seat
field. Native Filament layout; actual action tests passed, browser review not
performed. No new CSS or JavaScript.
## Vendor bill Paid now (2026-11-29, backlog F)

The new bill form shares the invoice's Paid now and journal controls. Its helper
states that the payment stays draft and must be reviewed, posted and applied.
The existing Payments tab exposes the draft without pretending the bill is
paid. A no-lines confirmation shows the existing warning and rolls back the
create. Service validation appears on the form and in a notification if a
permission change hid the field. Native Filament controls; browser pass not run.

## Recurring invoices (2026-11-26, plan #10 Z4)

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U105 | Repeating customer invoices require re-entering the same customer and lines; missed periods can be recreated twice by parallel workers | A customer invoice template with schedule, pause/resume/stop, period history, draft by default, and one unique invoice per template period | M | **Built** 2026-11-26 (`feature/recurring-invoices`); test results in `docs/change-log.md` |
| U106 | A scheduled invoice could reach a customer without anyone reviewing its date or lines | Notify the responsible user; keep automatic confirmation and email as a separate off-by-default option | S | **Built** 2026-11-26 (`feature/recurring-invoices`) |

Running log of UI, look-and-feel and ease-of-use improvements noticed while
testing (user rule, 2026-11-12: record them during every test session, judged
by modern design standards). Each entry: flow, what was seen, proposal, effort
(S = under half a day, M = 1–2 days, L = more), status. Built items move to
`docs/change-log.md`; bigger ones become plan packages.

## Company onboarding (2.1 plan CR-1 / CR-4)

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U1 | New Company form: 8 sections, 22 fields, all open at once; only 3 required | One short card with the essentials (name, country, plan, admin name, admin email); everything else in a collapsed "More details" section | M | Built in part (checked 2026-12-01): on create, Address, Branding and Contact sections start collapsed (`CompanyForm`); Additional information is still open |
| U2 | No plan on the create form; subscription is a second trip to another screen | Plan select on the form (Pilot puts the price plan on account creation) | M | Already built (checked 2026-12-01): CR-4, the plan is chosen on the create form and started by `StartPlanAtOnboarding` inside the onboarding transaction |
| U3 | No administrator name; the account is named from the e-mail | "Administrator name" field next to the e-mail | S | Already built (checked 2026-12-01): `administrator_name` on the create form (`CompanyAdminContributions`), passed to `CompanyOnboarding` |
| U4 | Currency did not follow country | Country fills currency on create | S | **Done** 2026-11-12 (`6d59d0cf6`) |
| U5 | After saving, nothing says what happens next (invitation sent? login ready?) | Success screen: "Invitation sent to …", copy-link button, "Open company" | S | Already built (checked 2026-12-01): create says "Invitation sent to …" or "Password set for …" (`CreateCompany::afterCreate()`), then opens the company, whose AdministratorPanel lists pending invitations with Copy link and Resend (2026-11-22) |

## Plugins page

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U6 | Install dialog stays open and silent for minutes; looks broken | Background install with "Installing…" toast and a bell notification when done | M | Built, waiting for a supervised production install |
| U7 | Icons were old filled artwork, black in dark mode | Outline set with readable strokes | S | **Done** 2026-11-12 |
| U8 | Installing a plugin does not say it must then be switched on per company (Attendance, Logistics) | After install: "Next: switch it on for your companies" with a link to its settings page | S | Built 2026-12-01: the installed notice adds the next step for plugins listed in `plugin-manager.switched_on_per_company`. No link: the plugin's routes are not registered in the request that installs it |

## Attendance

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U9 | Installed but invisible: no way to switch it on, not in the HR sidebar | Settings page with Switch on; own HR sidebar entry | M | **Done** 2026-11-12 |
| U10 | When off, the HR "Attendance" entry opens only settings; first-time users may not know why the list is missing | Empty state on the settings page: "Attendance is off for this company. Switch on to let employees clock in from the dashboard." with the button inline | S | Built 2026-12-01: the Status section explains it while off and points to Switch on. No second button (avoids two identical buttons, see U60) |

## Dashboards

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U11 | Greeting used server time, repeated the company, old chip style | Modern greeting: local time, one line, outline pills | M | **Done** 2026-11-12 |
| U12 | Page title under the greeting as large as the greeting | Title reduced to 20px under the banner | S | **Done** 2026-11-12 |
| U13 | Charts show "No data for this period" but give no next step | Empty state with one action ("Create a quotation", "Record a bill") per chart | M | Built 2026-12-01: an empty Sales or Purchases chart shows the tables' next step ("Create a quotation", "Create an RFQ") under its heading, for users the resource lets create (`DashboardChartWidget::withEmptyChartAction()`). Projects ("New task") and Recruitments ("Add an applicant") charts added the same day |
| U14 | At-a-glance cards are not clickable | Each card links to its list (orders, quotations, invoices, bills, receipts, deliveries), only for viewers who may open it | S | Done 2026-11-12 |
| U18 | Greeting background barely visible (two faint glows) | One soft diagonal gradient in the panel's primary colour, fading out before the clock | S | **Done** 2026-11-12 |
| U19 | Overview section tabs run past the edge at 390 px ("Invoices &…" cut mid-word), no sign the row scrolls | Edge fade only on the side with hidden tabs; selected tab scrolled into view | S | **Done** 2026-11-12 |
| U20 | A mistyped record address (/admin/invoices/overview) showed "Server Error" (Sentry DEKAERP-15) | Record addresses accept digits only, so it is a normal "Not found" | S | **Done** 2026-11-12 |

## Profile menu

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U15 | Version showed 1.5.0 | Version from config, linked to What's New | S | **Done** 2026-11-12 |

## What's New

Checked on production 2026-11-12 (desktop and 390 px): search, category pills, no-match message, page and per-release PDFs all work.

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U16 | Clearing the search or a filter leaves every release expanded (721 items) instead of returning to the latest one open | On clear, restore the starting state: only the latest release open | S | **Done** 2026-11-12 |
| U17 | "Search release notes" appears twice: as a visible label and as the placeholder | Keep the label for screen readers only (sr-only), placeholder stays. Cause: the label already had `sr-only`, but the compiled support.css lacks that utility; the page now defines it | S | **Done** 2026-11-12 |

## Production acceptance run (CR-3, 2026-11-14)

Throwaway "test" company in production, Super Admin creating it, administrator
and a second user signing in with set passwords (no e-mail).

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U21 | Choosing Ghana as country left the currency on USD: the form presets USD, so "country fills currency" (U4) only works on an empty field | Fill currency from the country whenever the currency was not touched by hand | S | Not a bug: works, the server round trip took about 5 s |
| U22 | Country sits inside the collapsed "Address Information" section | Country next to the company name in the first card | S | Already built (checked 2026-12-01): Country sits next to the name in the first card (`CompanyForm`, U22 comment) |
| U23 | "Administrator name" and "must change password" appear only after a password is typed | Show the name field always; it is needed for invitations too | S | By design: invited people choose their own name |
| U24 | Module checkboxes show internal keys (`inventories`, `time-off`, `accounts`) | Show the plugin's display name and icon | S | **Done** 2026-11-14 |
| U25 | Plan list is empty with no hint why (no plans exist in production) | Empty state: "No plans yet - create one under Billing → Plans" with a link | S | **Done** 2026-11-14 |
| U26 | After first sign-in the administrator lands on Profile with no explanation that the password must be changed | Banner: "Choose your own password to continue" with the dialog already open | S | **Done** 2026-11-14 |
| U27 | Changing the password signs the user out without saying so | Notification "Password changed - sign in again with your new password" on the login page | S | **Done** 2026-11-14 |
| U28 | Companies list "Status" column shows a bare "Yes" | Badge "Active" / "Inactive" | S | Not a bug: check icon, "Yes" is its screen-reader text |
| U29 | Role "HR Manager" displays as "Hr Manager" | Show the stored name instead of a headline-cased one | S | **Done** 2026-11-14 |
| U30 | Activity log subject shows "User #6" instead of the person's name | Show the record's name with the id as a tooltip | S | **Done** 2026-11-14 |

## Invitation e-mail (seen in Gmail, 2026-11-16)

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U31 | "You have been invited to join DEKA Central To accept the invitation - click on the button below": missing full stop, a dash where a colon belongs | "You have been invited to join {company} on DEKA Central. To accept, click the button below and create your account." | S | Done 2026-11-16 |
| U32 | The e-mail never names the company or who invited you | Name the company and the inviting person; a stranger's invite with no names looks like phishing | S | Done 2026-11-16 |
| U33 | "If you did not expect to receive an invitation to this team" in a monospace font, and "team" is the wrong word | Same font as the body; "this company" | S | Done 2026-11-16 |
| U34 | No expiry date or plain link | Add "This link expires on {date}" and a copyable link under the button | S | Done 2026-11-16 |

## Recording a payment, compared with Zoho Books (2026-11-20, plan #11 R-3)

Zoho Books: open the invoice → Record Payment → Amount received (full
amount), Payment date, Deposit to / Payment mode (configurable, "+ Configure
Payment Mode"), optional reference → Save. Several invoices can be paid at
once from the Payments Received list. Sources: Zoho Books help, "Record
payment for invoice" and "Multi payment".

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U35 | Our Pay window showed seven fields at once (journal, payment method, bank account, amount, currency, date, memo) though all are prefilled | One question first: "How was it paid?", amount, date; the rest under a collapsed "More options" | S | Built (v1.13.0) |
| U36 | Ways to pay were named "Cash Transactions" / "Bank Transactions"; no Mobile Money | "Cash", "Bank transfer", "Mobile Money" (own account), and "+" to add one (Wave, Card) | M | Built (v1.13.0) |
| U37 | A walk-in sale needed create, confirm, then Pay: three steps | "Paid now" on a new invoice confirms and pays in one save | M | Built (v1.13.0) |
| U38 | No way to pay several invoices of one customer at once (Zoho has it) | Bulk "Record payment" from the invoice list | M | Built in part (checked 2026-12-01): one received payment covers chosen amounts on a customer's open invoices (`QuickPayment::payCustomerInvoices()`); no bulk action from the list yet |

Seen live in Zoho Books on 2026-11-20 (a client's account, read only,
nothing saved). Invoice → "Record Payment" (menu: Record Payment, Write Off)
→ one page: Customer (fixed), Payment # (auto), **Amount received** (full
balance), Bank charges, TDS deducted? (No), **Payment date** (today),
Payment received on, **Payment mode** (Bank Remittance, Bank Transfer, Cash,
Check, Credit Card, + Configure), **Deposit to** (any cash/bank/liability
account; the client keeps "Mobile Money" as an account there), Reference#,
Notes, Attachments → "Save as Paid" / "Save as Draft". New invoice offers
only "Save as Draft" / "Save and Send": no pay-on-create.

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U39 | Zoho asks two things, mode and deposit account; ours asks one ("How was it paid?" = the account) | Keep ours: one question is simpler, and a Mobile Money account is what this client already uses in Zoho | - | Decided |
| U40 | Zoho has a Reference# field visible; ours keeps the memo under More options | Show "Reference" (memo) next to the date when the way to pay is a bank or Mobile Money (transaction id) | S | Built 2026-12-01: "Reference" sits beside the payment date for every way to pay, as in Zoho. Still required, still the invoice number by default |
| U41 | Zoho records bank charges with the payment | "Bank charges" under More options, posted to a fees account | M | Decided 2026-12-01 (user): optional "Bank charges" on Record payment; invoice settled in full, fee booked to a bank-fees expense account in the same entry (Zoho/QuickBooks/Xero). **Built 2026-12-02** (customer payments that settle the invoice; `QuickPayment::withBankCharges()`) |
| U42 | Zoho has no pay-on-create; ours ("Paid now") saves a step for walk-in sales | Keep; mention it in the guide | - | Decided |

## Creating an invoice, compared with Zoho Books (2026-11-20, same session)

Zoho: typing an unknown customer shows "No results found" and a **New
Customer** button; its form opens with the typed name already in Display
name, plus type, contact, email, phone, tax rate, currency, terms. Item
column: unknown text shows "Add New Item", a known item fills its rate and
"Recent transactions"; text that matches nothing can simply stay as a
**free-text line** with no product. Tax: one dropdown per line (single taxes
and tax groups, e.g. "TAX(VAT&LEVIES) 20%") and one switch per invoice,
**Tax inclusive / Tax exclusive**, with each tax shown in the totals.
Dashboard: receivables (current / overdue), payables, cash flow for the
year, income and expense, top expenses.

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U43 | Ours requires a saved product on every invoice line; no "+" there | "+" on the line's product to add one (name, price, tax), like the customer "+" | S | Superseded (checked 2026-12-01): one item box per line, typed text becomes a line without a product (v1.17.18, `HasLinesWithoutProduct::itemSearchResults()`) |
| U44 | Zoho accepts a free-text line (no product) | Allow a line with only a description and price, posted to the journal's income account with `display_type` PRODUCT set explicitly (see AGENTS.md MoveLine note) | M | Already built (checked 2026-12-01): lines without a product, `display_type` set explicitly (R-5, v1.17.8) |
| U45 | Zoho prefills the new customer's name from what was typed | Our customer "+" should prefill the typed search text | M | Proposed. Re-estimated 2026-12-01: Filament 5 Select keeps the typed search in the browser and does not pass it to the create dialog; needs custom JS or storing the search server-side |
| U46 | Zoho switches the whole invoice between tax inclusive and exclusive | Ours decides per tax (price included or not); a per-invoice switch would be clearer for Ghana VAT/levies | M | Decided 2026-12-01 (user): one "Prices include tax" switch per invoice, quotation and bill, defaulting from a company setting; every line follows it (Zoho/Xero). To build |
| U47 | Zoho's dashboard leads with "Total receivables: current / overdue" | Matches our Needs attention; add the current/overdue split to the Invoices card | S | Already built in substance (checked 2026-12-01): the Overview receivables card shows the overdue count (`InvoiceHeadlineWidget`); an overdue amount split is not shown |

## Phone audit of production (390 x 844, test admin, 2026-11-20)

Read-only pass over every menu page (31 pages, plus new invoice / quotation /
RFQ). All answered 200 with no script errors except as listed. Script:
session scratchpad `pw/mobile-audit.js`.

| # | Finding | Proposal | Size | State |
|---|---------|----------|------|-------|
| U48 | Guide page fired three 500s per visit: category icons in guide.json are raw `<svg>` markup, which `<x-filament::icon>` took as an image URL (`/admin/<svg ...`) | `GuideLibrary::index()` passes only icon names; test `GuideTest` "never hands raw svg markup" | S | Fixed (v1.13.0) |
| U49 | New purchase RFQ scrolled sideways (481 px on 390): each status step hides its radio with `position:absolute`, which escaped the scrolling bar | `.state-container` and `.state` get `position:relative` (topbar mobile CSS, P6); verified 390 px by injecting the rule on production | S | Fixed (v1.13.0) |
| U50 | Lists (invoices, shipments, roles) are wide tables on a phone: Total, Payment and Status sit off-screen behind a sideways scroll, with no hint | Stack rows as cards on phones (number, customer, amount, status badge), as the 13 widest tables already do (2026-09-14) | M | Fixed (v1.13.0): CSS cards under 640px on every list page |
| U51 | The module tab row ("Customers / Vendors / Configurations / Settings") is cut off at the right with no scroll cue | Fade edge or a "more" chevron on overflow | S | Already built (R2, 2026-11-10); recheck after release |
| U52 | Several icon-only buttons are under 28 px (column toggle, filter count, grouping) | Raise to 40 px touch target on phones, as pagination already is | S | Already built (checked 2026-12-01): `.fi-icon-btn` is 40 px on phones (topbar.blade.php, P5), which covers these buttons |
| U53 | Company switcher label truncates to "My Compa..." in the top bar | Show initials or the short name; full name in the dropdown | S | Built: more room on phones 2026-11-23 (Menu button is an icon); 2026-12-01 the label carries the full name as its title. The dropdown already lists full names |
| U54 | A recent-items link pointed at `/admin/sale/orders/quotations/1`, which answers 404 for this user (record in another company) | Drop recents the user can no longer open, instead of linking to a 404 | S | Fixed (develop, unreleased: recents kept per company) |
| U55 | Opening a module page the company is not entitled to (or a link that only answers POST) showed a bare 403 / 405 error page (user, 2026-11-20) | Signed-in GET under `/admin` lands on the dashboard with a notice; API, JSON and form posts keep their 403 | S | Fixed (hotfix v1.13.1) |
| U56 | Paid invoices made without a sales order showed nowhere in Sales: not per product, category, customer or month (user, 2026-11-20) | Sales dashboard and Sales by product count them once (plan #11 R-6, dashboard DB-8) | M | Fixed (hotfix v1.13.1) |
| U57 | A company with stocked products but no warehouse gets no warning: stock cannot be recorded, and deliveries have nowhere to come from (TRACE365, 2026-11-22) | Show a setup notice on Inventory and on the product page ("Create your warehouse"), with a one-click default warehouse | S | Built 2026-12-01: "No warehouse yet" in Needs attention, linking to the warehouse form, for people who may create one. No one-click warehouse: the form sets name, code and address |
| U58 | Recording stock takes two steps (Add Quantity, then Apply per row) and asks for a "Scheduled At" date that means nothing for a simple stock update | One "Set stock" dialog: product, quantity, apply now (default on); hide Scheduled At unless cycle counts are used | M | Built 2026-12-01: Add Quantity has "Apply now" (on by default) through `ProductQuantity::applyCount()`, the list Apply rule; Scheduled At is hidden on create (it was overwritten with the annual inventory date anyway). Off keeps the two-step count |
| U59 | Applying one stock count deleted every other pending count, in every company (purgeEmpty) | Pending counts are kept until applied or cleared | S | Fixed (hotfix, 2026-11-22) |
| U60 | The warehouse form has two buttons labelled "Create" (the address "+" and the form submit) | Label the address action "New address" | S | Built 2026-12-01: the address dialog is "New address" with "Add address" |
| U61 | Company form Administrator section: loose email/password fields that both invite and reset, and names listed as plain text (user, 2026-11-22) | A: administrators table with status and row actions; B: "Add administrator" dialog (invite or set password); C: invitation status chips with Resend / Copy link. Kept in place | M | Built (develop, unreleased, 2026-11-22) |
| U62 | Barcode showed in a company's sidebar without the Barcode module (TRACE365) | Launcher page checks the module grant and its permission | S | Fixed (hotfix, 2026-11-22) |
| U63 | Sales → Orders opened on "My Orders": an admin checking TRACE365's backfilled orders saw "No Orders" though all 10 existed (user, 2026-11-22) | Open Orders and Quotations on all records; show the order date, not the day the record was entered | S | Fixed (develop, unreleased) |
| U64 | A counter sale needed three boxes nobody would find on the invoice form (Create sales order, Customer has taken the goods, Paid now) and a customer even for walk-ins | "New direct sale" button opening the invoice with all three set and Walk-in Customer; "Print receipt" afterwards | S | Built (develop, unreleased) |
| U65 | "Paid now" on an invoice with no lines showed an error page (Sentry DEKAERP-22) | Warning notification, nothing saved | S | Fixed (develop, unreleased) |
| U66 | Sales dashboard trends read "vs 31 Dec – 30 Dec": the comparison period was shifted a day, and named no year (production check, 2026-11-22) | One previous-period rule for every dashboard; name the year when it is not the current one ("vs 1 Jan 2025 – 31 Dec 2025") | S | Fixed (hotfix v1.16.4) |
| U67 | Overview Purchases: the spend tile said "No sales" under purchase spend | Its own wording: "No orders / 1 order / 3 orders" | S | Fixed (develop, unreleased) |
| U68 | Dashboards open on different periods: Sales on the whole calendar year (future months included), Invoices and Purchases on the last 30 days. Sales in November therefore compares eleven months with all of last year, which flatters a fall and understates a rise | One default period for every dashboard (last 30 days, or year to date compared with the same days last year); decide with the DB-4 mockups | S | Built (develop, unreleased, 2026-11-23: year to date, same days last year) |
| U69 | TRACE365's two purchase orders (1 Jul 2026, $3.8K) are listed under Purchase, but the Purchases dashboard opens at $0 and "0 confirmed orders" because it shows the last 30 days only. Nothing says why it is empty (production check, 2026-11-23) | Part of U68. Until then, when the period is empty but older orders exist, say "No orders in this period. Last order: 1 Jul 2026" with a link to widen the period | S | Built (develop, unreleased, 2026-11-23) |
| U70 | Overview Purchases spend tile reads "vs previous period" while the Purchases dashboard tiles name the dates ("vs 9 Feb 2025 – 31 Dec 2025") | Use the same dated caption on the Overview tiles | S | Built 2026-12-01: Sales and Purchases tiles on the Overview name the compared dates |
| U71 | The invoice and bill "Payment Method" picker reads "Manual Payment (Cash)", "Manual Payment (Bank transfer)": the technical method name comes first, while payments elsewhere show just "Cash" since v1.14.0 (production check, 2026-11-23) | Show the journal's name alone ("Cash", "Bank transfer", "Mobile Money"), as the payments list does | S | Built 2026-12-01: an untouched manual line reads as its journal ("Cash"); a renamed line keeps its full name |
| U72 | The Overview banner's date and clock change format a moment after loading ("22 November · 22:29", then "November 23 · 01:29 AM"), and the board's "Updated 22:29" is server time beside the viewer's own clock (production check, 2026-11-23) | Browser formats in en-GB with a 24-hour clock, matching the server; "Updated" in the viewer's time | S | Fixed (develop, unreleased) |
| U73 | Customer Revenue ring and Salesperson bars added up more than the "Total invoiced" tile beside them whenever a credit note existed | Both net of credit notes, like the tile | S | Fixed (develop, unreleased) |
| U74 | Every quarter-width dashboard tile cut its caption off ("New vs 1 Jan 20…") since the caption named the compared period (Invoices tab, production, 2026-11-23) | Caption on its own line under the label, allowed to wrap | S | Fixed (develop, unreleased) |
| U75 | Invoices tab hierarchy: the key figures (Total invoiced, counts, paid, unpaid) sit at the bottom below four charts; the period is hidden in a collapsed "Filters" panel; a one-year "Revenue over time" is drawn per day, so ten payments are hairline spikes; Salesperson Performance sits alone in a half-empty row | DB-4 mockup: period bar at the top, key figures first, one main chart that groups by week or month for long periods, breakdowns in one row, lists last | M | Built (develop, unreleased, 2026-11-23) |
| U76 | Sales "Monthly Sales" added confirmed orders to direct invoices while the Revenue figure above it counts invoices, so an order not yet invoiced showed in the chart only, dated by the order | Chart reads the same invoiced revenue, with the compared period's months beside it | S | Fixed (develop, unreleased) |
| U77 | The sidebar "Invoices" entry opened Invoices → Configuration → Bank Accounts: since v1.16.1 the invoices themselves were a tab in Sales' top bar (user, production, 2026-11-23) | Invoices back in their own menu, first, so the entry opens the invoice list (user's choice) | S | Fixed (hotfix v1.16.6, checked on production) |
| U79 | Phone list cards showed values with no names: a product card had two prices, a bare 0 and two "Units" quantities (TRACE365, 2026-11-23) | Each value carries its column label; empty values hidden; the name leads | S | Fixed (hotfix v1.16.7) |
| U80 | Company page on a phone kept two cards side by side; "TRACE365" broke mid-word and the logo overflowed (TRACE365) | Cards stack below lg; logo scaled, not cropped | S | Fixed (hotfix v1.16.7) |
| U81 | While viewing as another user, the orange banner covered the Sales tabs on a phone once the page scrolled (TRACE365) | Top bar and sidebar stick below the banner's measured height | S | Fixed (hotfix v1.16.7) |
| U82 | Phone top bar took 117px before any content; Menu label and "My Compa..." crowded row 1; the tab strip cut a tab at the left with no hint (user, 2026-11-23) | Row 1 hides on scroll down and returns on scroll up; icon Menu; more room for the company; edge fades only where more tabs are; 44px tabs | S | Fixed (hotfix v1.16.7) |
| U83 | Invoices and bills always opened in the company currency, so dollar suppliers and customers needed the currency changed every time; dollar documents gave no cedi value (TRACE365) | Default currency per contact; company value under foreign totals | M | Fixed (hotfix v1.16.7) |
| U84 | Phone audit, 2026-11-23 (user: "check most views for the mobile interface"): 91 list and dashboard pages and 18 forms and record pages at 390px on production. No page scrolls sideways; lists are labelled cards, forms one column, invoice lines stack. Remaining: picker clear cross 16x16px; Overview "Open" links 19px, settings "Configure ..." links 22px and journal-name headings 20px tall | Larger hit area for the cross, 32px minimum for those links (phones only) | S | Fixed (hotfix v1.16.8) |
| U85 | Employees › Attendance reporting answered "Server Error" for anyone allowed to see every attendance (Sentry DEKAERP-24, found by the phone audit) | Reports resolve "everyone" to the company's employees | S | Fixed (hotfix v1.16.8) |
| U86 | Small calendar day headers (Maintenance calendar, Time Off) and status badges are under 32px, but none of them is a tap target | None needed | - | Checked, no change |
| U78 | Sales dashboard breakdowns (salesperson, category, customers, products) are titled "Revenue" but count confirmed orders and invoices made without an order, so they never match the invoiced Revenue figure; a customer's "Sales" column counted a credit note as a sale | Caption under each: "Confirmed orders and invoices made without an order"; credit notes not counted as sales | S | Fixed (develop, unreleased) |
| U87 | Ring charts kept the old total in the centre after the period changed: an update sends new data, not new chart options (found building DB-9, 2026-11-24) | Centre text and legend values travel with the data | S | Fixed (develop, unreleased) |
| U88 | The ring legends named a slice but not its amount or share, so reading one meant hovering every slice | Legend lists "amount · N%" under each name (DB-9 c) | S | Built (develop, unreleased) |
| U89 | The top-list tables ended at five rows with no way to the full list | "View all" in each table header, shown only to people who may open that list (DB-9 d) | S | Built (develop, unreleased) |
| U90 | The Sales dashboard said what was sold but not what still needed doing (deliver, invoice) | Order activity tiles, each opening the order list filtered to it (DB-9 d) | S | Built (develop, unreleased) |
| U91 | A sale in another currency took the day's rate silently; a seller who agreed a different rate with the customer had nowhere to put it (TRACE365) | Optional question on a new invoice: currency, then the rate shown as "1 USD = 11.8 GHS", correctable; who kept it goes on the invoice history (MC-2) | M | Built (develop, unreleased, off until a company switches it on) |
| U92 | The currency question does not show the confirmed rate again on the invoice form; "Change" means reopening the form | Rate line under the currency (kept rate, who confirmed it, or that a currency change dropped it) and "Currency and rate" in the page header; posting summary still to do | S | Built (develop, unreleased) |
| U94 | Dashboard customer, vendor and product lists ended at five rows with no way on; vendor rows did not open | "View all" on every dashboard list; vendor rows open the vendor | S | Built (develop, unreleased) |
| U116 | Accounting's combined Overview showed one company-currency cash total, so companies with USD and local bank accounts could not see each account's own balance (code review, 2026-12-02) | Keep the existing total and show each account on its own line in account currency beside its company-currency equivalent | M | Built locally; visual check at 1440/390px and light/dark remains open (no browser tool connected) |
| U93 | Payments received gave no sign of money paid in but not yet applied to an invoice | "Unused amount" column and export column | S | Built (develop, unreleased) |

## Recording payments: four cases counted against Zoho Books (2026-11-25, plan #9 R-3)

Follows the 2026-11-20 comparison above (U35 to U42), which looked at the
Pay window alone. This pass counts clicks and fields for four everyday
cases. Ours was read from the code on `develop` (a2e081879): the invoice
**Pay** window (`InvoiceResource\Actions\PayAction`), **Paid now** on a new
invoice (`InvoiceForm`, `Services\QuickPayment`), the Payments list form
(`PaymentResource\Schemas\PaymentForm`) and the invoice's **Outstanding
credits → Add** (`Livewire\InvoiceSummary`). Reviewed, not clicked through
in a browser. Zoho from its public help pages (sources below) and the
2026-11-20 live session. Clicks start on the open invoice (or the
Payments list) and end on save. "Fields" means fields on screen, and the
number in brackets is how many the person has to fill or change.

| Case | Zoho Books | DEKA ERP today |
|---|---|---|
| 1. Full payment of one invoice | Record Payment ▾ → Record Payment → Save as Paid: **3 clicks**. About 11 fields (2-3): amount received (full balance), bank charges, TDS, date (today), payment #, received on, **mode**, **deposit to**, reference, notes, attachments | **Pay** → **Pay**: **2 clicks**. 3 fields (0): "How was it paid?" (first cash/bank way), amount (full balance), date (today). The rest sits under More options. Picking another way to pay adds 2 clicks. A new walk-in sale needs no second step: **Paid now** on the new invoice, then pick the way (Cash by default), confirms and pays in the same save (+1 click) |
| 2. Partial payment | As case 1, but type the amount: 3 clicks, 1 field typed. The invoice becomes Partially Paid | As case 1, but type the amount: 2 clicks, 1 field typed. The invoice becomes partly paid. No balance-after-payment hint, and no "close the difference" choice |
| 3. One payment for two invoices | Payments Received → **+ New** → customer → the customer's unpaid invoices are listed → amount received → **Pay in Full** on each invoice (or tick "Received full amount") → Save: about **7 clicks on one screen**, 2 fields | No one-step way. Either **Pay each invoice** (2 × 3 clicks), which makes two payments for one deposit and two lines to match in bank reconciliation (R-4), or Payments → **New** → payment type (Receive: no default) → customer → amount (starts at 0) → Create → **Confirm** → open invoice 1 → Outstanding credits **Add** → open invoice 2 → **Add**: about **10 clicks over 3 screens**, 3 fields |
| 4. Payment before the invoice (advance) | Customer → New Transaction → Customer Payment → **Customer Advance** tab → fields → Save: about 5 clicks. Later, on the invoice: **Credits Available → Apply Now** → amount → Apply Credits: 3 clicks. An overpayment is kept as unused credit, which can be refunded from Unused Credits | Payments → New → Receive → customer → amount → Create → Confirm: about 7 clicks. It stays as unused money ("Unused amount" column, U93). Once the invoice is posted, it shows **Outstanding credits** with **Add**: 1 click, and the amount applied is worked out. A Pay amount above the balance follows the same code path and is left as outstanding credit (code reading, not executed). Nothing on a new invoice says the customer has credit, and there is no refund-of-credit screen |

Where we are already simpler: one question instead of "mode" plus
"deposit to" (U39, decided); pay-on-create (U42, decided); applying credit
is one click and needs no amount typed.

Where Zoho is simpler: several invoices in one payment, the payment form
that lists the customer's open invoices, and the credit notice on the
invoice itself. *Superseded 2026-11-27:* those three are built on
`feature/backlog-b` (U95, U96, U97). The click counts above are the
2026-11-25 reading.

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U95 | One deposit covering two invoices needs either two payments (two bank lines to reconcile) or about 10 clicks over 3 screens | "Record payment" from the invoice list: select the customer's open invoices, then **one** payment that fills the oldest first, with an amount per invoice the person can change (Zoho's "Pay in full"). One payment, one bank line. Supersedes U38 | M | **Built** 2026-11-27 (`feature/backlog-b`) |
| U96 | The Payments list form starts blank: no payment type, amount 0, nothing about the customer's open invoices, and the payment is applied invoice by invoice afterwards | In the Customers cluster default the type to Receive. After a customer is picked, list their open invoices with "Pay in full" each and apply on Confirm. Draft plus Confirm become one Save for a received payment | M | **Built** 2026-11-27 (`feature/backlog-b`, with U95) |
| U97 | A customer with unused credit gets a new invoice and nothing says so until someone opens Outstanding credits | On confirm (and in the Pay window), "This customer has GH₵ X unused. Apply it?" with Apply as the default answer | S | **Built** 2026-11-27 (`feature/backlog-b`) |
| U98 | "How was it paid?" always starts on the first cash/bank way, so a business that is mostly Mobile Money changes it every time | Default to the way this user last used for this company, in Pay and in Paid now | S | **Built** 2026-11-27 (`feature/backlog-b`) |
| U99 | A partial payment gives no sign of what remains | Live "Balance after this payment: X" under the amount. Above the balance: "X will be kept as credit for this customer" | S | **Built** 2026-11-27 (`feature/backlog-b`) |
| U100 | Money kept as credit can only be applied, not refunded (Zoho: Unused Credits → Refund) | "Refund unused amount" on a payment with an unused amount, posting a payment out through the chosen way | M | **Built** 2026-11-27 (`feature/backlog-b`). Company Admin and up only |

**Simplifications, in priority order** (U95–U100 built 2026-11-27 on `feature/backlog-b`; U40 and U41 are still open):

1. U95 + U96: one payment for several invoices, from the invoice list or the payment form. Built 2026-11-27. This is the biggest gap, and it also gives bank reconciliation (R-4) one line per deposit.
2. U97: offer unused credit when an invoice is confirmed or paid. Built 2026-11-27.
3. U98: remember the last way to pay. Built 2026-11-27.
4. U99: show the balance after a part payment, and what an overpayment becomes. Built 2026-11-27.
5. U100 is built 2026-11-27 (Company Admin and up, the whole unused amount). U40 (reference beside the date for bank and Mobile Money) and U41 (bank charges) are still open, as TRACE365 asks.

Sources: Zoho Books help, [Record Payment for
Invoice](https://www.zoho.com/us/books/help/invoice/record-payment-for-invoice.html),
[Invoice partial
payment](https://www.zoho.com/us/books/kb/invoices/record-partial-payment.html),
[Record multiple
payments](https://www.zoho.com/en-ng/books/kb/payments/multi-payment.html),
[Record advance
payments](https://www.zoho.com/us/books/kb/payments/record-advance-payment.html),
[Functions in Payments
Received](https://www.zoho.com/in/books/help/payments-received/functions.html),
[Refund excess
payment](https://www.zoho.com/us/books/kb/payments/refund-excess-payment.html)
(read 2026-11-25). Click counts for Zoho come from those steps. Its form
fields come from the 2026-11-20 live session, because the help pages show
them only as screenshots.

## Expenses (2026-11-26, plan #10 Z1)

Seen while building the approved mockup; no browser check yet (see the change-log entry).

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U101 | Editing a saved expense always asks "Reason for the change", even to fix a typo in the note | Ask only when an amount, date, account, tax or paid-from changes; a note or receipt change rewrites nothing in the books | S | **Built** 2026-11-26 (user decision A), feature/expenses |
| U102 | "Paid from" is a row of buttons; a company with many bank and mobile-money accounts gets a long wrapped row on a phone | Over five accounts, switch to a searchable select with the last used first | S | **Built** 2026-11-26 (`feature/backlog-a`) |
| U103 | The amount and its currency sit side by side; on a phone the currency select is narrow | Currency as a suffix chip inside the amount field (as the mockup drew it) | S | **Built** 2026-11-26 (`feature/backlog-a`) |
| U104 | A bank statement line for an expense cannot be matched to it in reconciliation (only payments are matched) | "Match to an expense" beside "Match to a payment" in bank reconciliation, linking the line without posting again | M | **Built** 2026-11-26 (user decision C), feature/expenses |
| U105 | The receipt opens in a new tab only from the view page | A paperclip in the list row that opens the receipt directly | S | **Built** 2026-11-26 (`feature/backlog-a`) |
| U106 | On the invoice line, the item box placeholder ("Type or choose an item or service") and the description placeholder are cut off at 1440 px (seen in production, v1.17.18) | Shorter placeholders ("Item or service", "Description") or a wider first column | S | **Built** 2026-11-26 (`feature/backlog-a`): placeholders shortened in all seven locales |

| U107 | The statement import dialog said "CSV" only, and the DEKA template download had no translated label, so the button showed a translation key | The dialog explains the template, and "Download DEKA template" is translated. Headings inside the file stay English so it still imports | S | Built (`feature/r4-statement`) |
| U108 | Report pages ran their whole query on opening, before a period was chosen; on a large company they crawled or failed (user, 2026-12-01) | Choose filters and grouping, then "Show report"; exports appear once shown | M | **Built** 2026-12-01 (all 12 table reports and 10 accounting reports, `ShowsReportOnDemand`) |
| U109 | TRACE365 kept a separate monthly sales sheet (SKU, country, month subtotals, in stock, next-month forecast) | Sales by product carries it: SKU, Country, Unit price, Month grouping, Stock and next month with a suggested and an own forecast | M | **Built** 2026-12-01 (v1.18.20 and this release) |
| U110 | The accounting reports' filters recompute the figures on every change, so a half-chosen date range briefly shows a misleading report | Hide the figures when a filter changes until Show report is pressed again | S | **Built** 2026-12-01 (with U108) |
| U111 | A bill confirmed in a perpetual company now creates a purchase order and receipt silently; the bill page does not say so or link to them (2026-12-02) | Show "Purchase order PO/… made from this bill — goods received / waiting" on the bill view, through a schema slot on the bill infolist (none exists yet) | S | **Built** 2026-12-02 (any bill linked to an order; Goods received button) |
| U112 | The Stock value report's period is a header button showing the dates; the other report types use filters, so the two ways of choosing a period differ (2026-12-02) | One shared period control for all report pages (date range above the table, with presets: this month, last month, this year) | M | **Built 2026-12-14 (unreleased):** shared `PeriodFilter` on every table report |
| U115 | TRACE365 (2026-12-02): on the reports the Filters button is hard to find, and "Show report" does not read as the step that makes the report | Filters always open above the table, in columns, and the button renamed "Generate report" (all report pages, one trait) | S | **Built** 2026-12-02 |
| U114 | Receipts and attachments of Zoho-imported expenses and bills stay in Zoho (plan "Everyday flows" Z3, carried over 2026-12-02 when that plan moved to completed) | After an import is checked, a second read-only pass downloads each receipt or attachment from Zoho and attaches it to the imported entry | M | Decided 2026-12-14 (owner): fetch them, read-only from Zoho, after ZS-6 is live for HiTrace. To build |
| U113 | TRACE365 and HiTrace staff could not choose between "Supplier bills (pay later)" and "Expenses (paid now)": electricity "comes from a supplier", so it looked like a supplier bill (2026-12-02) | Name them by whether the cost is still owed ("Bills to pay", "Expenses"; "Paid expenses" for one release, then plain "Expenses" by the user's choice) and add "Record a cost", which asks "goods for stock?" and "paid already?" and opens the right form | S | **Built** 2026-12-02 |

## Stock counts, FIFO and printed logos (2026-12-03, code review; no browser tool connected)

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U117 | Stock counts: after **Submit**, the counter cannot see which lines differ most from the expected quantity until the reviewer opens the count | A "Differences" view on the count, sorted by value of the difference, for the person who applies it | S | Fixed 2026-12-14 (unreleased) |
| U118 | FIFO: the product category's **Costing** choice gives no hint that stock already on hand becomes the first batch at today's average cost | One line of help under the field saying what happens to stock on hand when the choice changes | S | Fixed earlier (help line under Costing, all locales); closed 2026-12-14 |
| U119 | 4 of 7 production companies print invoices and orders with no logo; nothing told them a logo was missing | "Add your company logo" in Needs attention for whoever may edit the company, linking to the company page | S | Built 2026-12-03 (`feature/document-logos`) |
| U120 | Purchase orders, requests for quotation and purchase agreements printed on an older plain layout with no logo, unlike invoices and quotations | Print them on the shared document layout, with the company logo and the Taxes column only when a line is taxed | M | Built 2026-12-03 (`feature/document-logos`) |
| U121 | Sales dashboard, "Sales over time": a company with a single sale this year (My Company, $10 in December) shows a flat line at 0, while Revenue above says $10. Seen in the DB-4 browser check on production, 2026-12-03 | Draw the month that holds the sale. A single point at the right edge may be drawn with no visible point marker | S | Fixed 2026-12-14 (unreleased) |
| U122 | Sales dashboard in dark mode: the "To invoice" icon in Order activity is barely visible, unlike the other three icons | Give it the same icon colour as the other three | S | Fixed 2026-12-14 (unreleased) |

## New companies for Zambia and DRC (CR-6 check on production, 2026-12-03)

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U123 | Company create form: with the account type set to Test, an empty "Trial days" field stops the submit with no visible message. The button seems to do nothing | Show the field's error under it, or start the field at 14 days | S | **Done** in v1.18.44: the field starts at 14 |
| U124 | Company create form: no module is ticked, so a Super Admin who forgets to tick them creates a company that can do nothing | Tick the chosen plan's modules, or Starter's for a Test company | S | **Done** in v1.18.44: every installed module starts ticked (the set a new company is provisioned with); choosing a plan ticks exactly its modules; unticking a plan module is refused |
| U125 | Choosing Zambia or DRC as the country left the currency on USD (as U21 for Ghana) | Same proposal as U21: fill the currency from the country while it was not touched by hand | S | Not a bug (2026-12-05): production has Zambia → ZMW and DRC → CDF, both active, and the form sets it after the server round trip, as U21. The scripted check read the field too early |
| U126 | A Super Admin who switches to a new company sees Purchase, Logistics and Employees in the menu although the company was not given them; staff cannot tell from the menu what the client sees | Show staff the client's own menu, or mark modules the company does not have | M | **Built 2026-12-14 (unreleased):** "Not in plan" tag in the module sidebar for staff |
| U127 | New companies created from the form had no chart of accounts, journals or taxes, so they could not invoice, and nothing on screen said so | Fixed at the root (company events reached no plugin, see change log 2026-12-03). The company page could still show "Accounting not set up" when a company has no journals | S | Root cause fixed; prompt **built 2026-12-14 (unreleased)**: "Accounting is not set up" with a set-up button for staff on the company page |

## Icon-only buttons (user, 2026-12-05, while building Customer messages)

| # | Finding | Proposal | Size | State |
|---|---|---|---|---|
| U128 | Record pages carry rows of long text buttons (Send test, Stop schedule, Stop messages), which crowd the header on a phone and push the main action off the screen | Secondary actions as icon-only buttons with a hover/long-press tooltip, the main action keeps its label (user: "make the app clean and simple to use, adapt it where needed"). Done in the Customer messages screens; apply app-wide as its own change | M | Open (app-wide) |

## Overview against Zoho Books' dashboard (production check for HiTrace, 2026-12-07)

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U129 | "Money out GHS 0.00" although the company records expenses every week | Count posted expenses with vendor payments | S | Built 2026-12-07 |
| U130 | No view of where the money went; Zoho has "Top expenses" | An Expenses panel: total, trend, top three accounts | S | Built 2026-12-07 |
| U131 | Cash at bank: every line reads "in account currency; company total: ... (GHS)", three lines of it | One amount per account; the long form only for a foreign-currency account | S | Built 2026-12-07 |
| U132 | Headline amounts cut with "..." ("GHS 18,63...") in Sales and Invoices & bills | Let amounts wrap and scale with the panel | S | Built 2026-12-07 |
| U133 | Purchases panel shows "GHS 0.00" and "0" for a company that buys nothing through purchase orders | Hide the panel while the period and the one before have no purchase orders | S | Fixed 2026-12-14 (unreleased) |
| U134 | "Cash at bank (reconciled)" is negative for Bank and Cash because unreconciled receipts are left out; a clerk reads it as an overdraft | Show the book balance, with "to reconcile" beside it | M | Open (needs the user's decision) |
| U135 | The greeting chips and the "Needs attention" panel list the same four items twice on one screen | Keep the count in the greeting and the list only in the panel | S | Fixed 2026-12-14 (unreleased) |


## Investor demo dry run (production, company #10, 2026-12-10)

| # | Seen | Proposal | Effort | Status |
|---|---|---|---|---|
| U136 | A Growth company without Logistics or Attendance still has "Logistics" (Configuration) and "Employees" (Attendance settings) in its menu. Logistics configuration was left open on purpose so it can be set up before the company switch, but it never checks the module grant | Keep setup before the switch, but require the company's Logistics grant (and Attendances' for its settings page) | S | Open (fix next) |
| U137 | Add user starts on "Standard Employee"; the role is easy to leave unchanged | Leave the role empty and required, or put it first | S | Fixed 2026-12-14 (unreleased) |
| U138 | Users page shows "Resend invitation" and "Revoke invitation" with no pending invitation | Show them only while one is pending | S | Fixed 2026-12-14 (unreleased) |
| U139 | Platform Billing lists (Subscriptions, Invoices, Payments) show only the company in the switcher, so a Super Admin on "My Company" reads "No subscriptions yet" | On the platform billing pages, list every company, or say which company is shown and offer All companies | S | Built 2026-12-19 (unreleased): the list says which company it shows and how to see all; the switcher rule is unchanged |
| U140 | Company Billing panel offers "Switch to commercial" on a company already commercial | Hide it once the account is commercial | S | **Built 2026-12-14 (unreleased):** shown only on a test company |
| U141 | After granting Logistics the administrator sees only Configuration until someone presses Enable Logistics; the grant gives no hint | After a grant, say "Logistics is granted; enable it in Logistics → Settings" on the company page | S | Fixed 2026-12-14 (unreleased) |
| U142 | Additional currencies are listed by name only; staff type "USD" and find nothing | Search and show the ISO code too ("USD, United States dollar") | S | Fixed 2026-12-14 (unreleased) |
| U143 | The Super Admin's notifications repeat "Someone created All 5 days ago, a new Category was created" on every save | Name the actor or "System"; do not re-show old notifications | S | Part fixed 2026-12-14: names "System" when nobody acted; why old ones reappear still to check on production |
| U144 | New invoice opens with an empty invoice date | Start it on today | S | Already so (checked in code 2026-12-19): the form's invoice date starts on today |
| U145 | Invitation email is always in English ("Dec 18, 2026"), even for a French-speaking invitee (owner's phone, 2026-12-14) | Send it in the inviting company's or inviter's language and format the date for that locale | M | Fixed 2026-12-14 (v1.21.17) |
| U146 | Invitation email: the long signed fallback link wraps over five lines on a phone and dominates the footer | Shorten the visible text ("Open the invitation page") and keep the full link only as the target, or a short invitation code | S | Fixed 2026-12-14 (v1.21.17) |

## Demo readiness check (production, company #10, 2026-12-16, v1.22.4)

Read-only crawl of 160 pages, five Deka AI questions, and one booking
(request, approve, pick-up, return) on a test vehicle, deleted afterwards.

| # | What | Better | Size | State |
|---|---|---|---|---|
| U147 | Vehicle bookings list prints times with seconds ("14:52:00") | Show "16 Dec 2026, 14:52", as the notifications already do | S | Built 2026-12-17 (unreleased): "18 Dec 2026, 09:00" |
| U148 | At 1440 px the bookings list pushes Status off the right edge; the purpose text runs into it | Wrap the purpose under the badge or drop it below md, so Status stays visible | S | Built 2026-12-17 (unreleased): the reason wraps under the purpose, cut at 60 characters; checked by test, not yet at 1440 px in a browser |
| U149 | A reviewer who books for themselves lands on "To review", which never shows their own request, and the list looks empty | Open on "My bookings" right after creating a booking, or count the person's own pending request on the tab | S | Built 2026-12-17 (unreleased): after Book, the list opens on My bookings |
| U150 | Deka AI cannot explain how to book and pick up a vehicle: the guide has no Fleet bookings article | Write the guide article (book, approve, pick up, return, damage) | S | Written 2026-12-16 (unreleased): Help › Fleet |

## Production check (test admin, company #1, 2026-12-17, v1.22.4)

View only: Overview (All), Fleet › Vehicle bookings, the customer invoices
list and one invoice. No console errors, no Sentry issue in 24 hours.
Settings › Integrations answers 404 as expected: it ships with v1.24.0.

| # | What | Better | Size | State |
|---|---|---|---|---|
| U151 | The empty bookings list reads "No Vehicle bookings", with a capital V in the middle of the sentence | "No vehicle bookings yet", with a short line on what to do | S | Built 2026-12-17 (unreleased): "No vehicle bookings yet", in all seven languages |

## Procedures screens (plan 12 Task 5, 2026-12-18, tests only)

Built from the approved mockup; not yet checked in a browser or on a phone.

| # | What | Better | Size | State |
|---|---|---|---|---|
| U156 | Step photos open full size in a new tab | A lightbox with swipe between a step's photos | S | Open |
| U157 | The editor is one long form; a 30-step procedure scrolls far | Collapse finished steps by default on edit, or a step list beside the form | M | Open |
| U158 | Library search matches titles of drafts and published text only after publishing; an editor searching a word they just wrote in a draft step finds nothing | Task 6 search: let editors search draft text too, labelled | S | Open (Task 6) |
| U159 | A new company has no spaces, so the editor can only point to "Manage spaces and folders" | Offer one starter space and folder on first open, or create them from the editor | S | Open |
| U160 | The phone opens step by step automatically, but there is no way to keep the full view on a phone once closed except scrolling | Remember the reader's choice for the session | S | Open |

## Procedures in a browser (local copy, sample data, 2026-12-19)

Editor at 1360 px and reader at 390 px: library, reading, step by step, editor,
spaces, tracks, import. No page or script errors, no sideways scrolling.

| # | What | Better | Size | State |
|---|---|---|---|---|
| U161 | Every entry of the Procedures side menu appeared twice | One entry each | S | Built 2026-12-19 (unreleased) |
| U162 | Reading a procedure on a phone showed an empty menu box above the first step | No side menu while reading; the panel with steps and owner now fits beside the text on a laptop | S | Built 2026-12-19 (unreleased) |
| U163 | A training track's button read "Add to items" | "Add a procedure", in seven languages | S | Built 2026-12-19 (unreleased) |
| U164 | On a phone the Library puts the list of spaces above the search box, so a worker scrolls before searching | Search first, spaces as a row of chips | S | Built 2026-12-19 (unreleased) |
| U165 | The Procedures side menu cuts "Import from Google Docs" | "Import", with the full name on the page | S | Built 2026-12-19 (unreleased) |
| U166 | Factory reports count 30 sachets to a bag for every product, and the shift form says "Rejected sachets" even for bottled water, so a bottled line's yield is wrong | The number of pieces in a pack set per product, and the form named after the piece | M | Open |
| U167 | On the Plugins page Water factory has a broken picture and is called "Water-factory" | Its own icon, and "Water factory" | S | Open |
