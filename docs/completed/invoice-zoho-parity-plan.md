# Invoice page: what Zoho Books shows that DEKA does not yet

Status: **done, moved to completed 2026-12-14** (user: "move plan 11 to
completed"). IZ-1 to IZ-8 are in production; IZ-9 (Pay now) is out of this
plan and needs a payment gateway and a plan of its own.

Earlier: **building** (user, 2026-12-11: "start building the Zoho invoice
plan"). IZ-D1 to IZ-D6 were decided as recommended on 2026-12-11 (user:
"accept all").

Progress:

- **IZ-8 Share link, built 2026-12-11 (unreleased).**
  - "Share" menu on a posted customer invoice: Share link (expiry date,
    90 days by default, at most 365, a warning that anyone with the link
    can see the invoice) and Disable all links. The link is shown once in
    the notification with Copy; only its SHA-256 hash is stored
    (`accounts_invoice_share_links`). Every rule is in
    `Account\Services\InvoiceShareLinks`; who may share is
    `InvoiceReminders::maySend()`, checked again in the service.
  - The public page `share/invoice/{token}` (and `/pdf`) is the printed
    invoice with a download bar. No session and no sign-in are read (not in
    the web group), the invoice's own company is forced while it renders,
    it is never indexed (`X-Robots-Tag`), sends no Referer, and is
    throttled per token and per address. Unknown, expired, disabled,
    cancelled or reset invoices and a removed module all answer the same
    404. Each opening is counted on the link.
  - Public only (IZ-D4); Private through the customer portal waits for it.
  - Test: accounts `Workflows/InvoiceShareLinkTest`.
- **IZ-2 and IZ-3, built 2026-12-11.**
  - A status badge ("Overdue by N days", "Due in N days", "Due today",
    "Paid", "Draft") and a "What's next" line at the top of every customer
    invoice. Both come from `Account\Support\InvoiceNextStep`. Overdue is
    `MoveWorkflow::canSendReminder()`, the same rule as Send reminder.
  - The ribbon is on screen only (IZ-D1). DEKA's view is a form page, not a
    printed preview, so the "ribbon" is this badge.
  - Test: accounts `Filament/InvoiceNextStepTest`.
- **IZ-1, found to exist already.** The invoice totals box lists each
  applied payment, linked, with "Amount due" under it. Two defects in it
  were fixed: "Paid on" printed the date as "Nov Wed, 2026" (format
  `M D, Y`), and "Paid on" and "Amount Due" were English only. A separate
  payments panel would repeat that list, so none was added.
- **IZ-4, built 2026-12-11 (tests running at writing).**
  - The invoice email opens with a card: company, "Invoice <number>", the
    amount (or the balance due when part is paid), invoice date and due
    date (`MoveWorkflow::emailSummary()`, rendered escaped in
    `mail/invoice/actions/invoice`). Customer invoices and credit notes
    only.
  - Print & Send has "Attach the invoice PDF" (on) and "Send me a copy"
    (off). The PDF is made when the mail is sent, after a draft is
    confirmed. The copy goes to the signed-in sender's own address only,
    once, not once per recipient (`EmailService::send(cc:)`).
  - "Attach customer statement" (off) was added with IZ-D2 below.
  - Test: accounts `Workflows/InvoiceEmailMessageTest` (two IZ-4 cases).
- **IZ-D2, built 2026-12-11 (customer statement PDF).**
  - `Account\Support\CustomerStatement`: what this customer still owes
    this company, in the invoice's currency, as of today. Open receivable
    lines only, posted only (the Aged receivables rules): invoices add,
    credit notes and unmatched payments subtract. One row per document,
    the total due, then one ageing row (current, 1–30, 31–60, 61–90, over
    90 days). Printed through the shared report layout
    (`support::pdfs.report`, landscape) with the invoice's own company
    header and logo.
  - Built from the invoice only (its company, commercial customer and
    contact, currency), every read filtered past the scopes, so no other
    company's or customer's line can appear, whoever sends it.
  - Print & Send has "Attach the customer statement" (off), customer
    invoices only.
  - Accounts cannot call Accounting's `AgedBalanceReport` (Accounting
    depends on Accounts), so the statement repeats its residual rules for
    one customer; both read the same receivable lines.
  - Test: accounts `Workflows/CustomerStatementTest`.
- **IZ-5, built 2026-12-11.**
  - A "Reminders" menu on a customer invoice holds Send reminder, Stop
    reminders (Resume when stopped) and Expected payment date.
  - Both values live in `accounts_invoice_follow_ups` (one row per invoice,
    nothing fillable), written only by `Account\Services\InvoiceFollowUps`.
    Who may change them is who may send that invoice a reminder
    (`InvoiceReminders::maySend()`), checked again in the service; only a
    posted customer invoice. Each change is a note in the invoice's history,
    escaped.
  - Automatic reminders skip a stopped invoice when queueing
    (`InvoiceReminders::queueDue()`) and when delivering one queued before
    the stop. A manual Send reminder still works.
  - The expected date and its note show at the top of the invoice; a date
    before the invoice date and a note over 255 characters are refused.
  - Deferred: the expected date as a list column and in Aged receivables.
    Both are reports changes of their own, not needed to use the date.
  - Test: accounts `Workflows/InvoiceFollowUpTest`.
- **IZ-6, built 2026-12-11.** "Write off" in the More menu (not under
  Record payment, to keep the header short).
  - `Account\Services\InvoiceWriteOff`: one entry in the company's general
    journal, debiting the chosen expense account and crediting the
    customer's receivable (built by `ExpenseEntry::post()`), reconciled with
    the invoice. The amount is the open balance read under a row lock,
    never from the form. The whole balance or nothing.
  - Who: `QuickPayment::mayDecideMoneyFor()`, the Refund unused rule lifted
    into one company-level method (Super Admin, assigned Multi-Company
    Admin, member Company Admin). Accounts: `QuickPayment::expenseAccounts()`,
    the bank-charges list. A reason is required and kept in the history.
    The period lock and read-only guard apply through Move's hooks.
  - Test: accounts `Workflows/InvoiceWriteOffTest`.
  - **Account per company (IZ-D3, user confirmed 2026-12-11).** The first
    build let the administrator pick an account in the dialog. Now the
    company chooses it once ("Write-off account" on the company page,
    `accounts_company_settings.write_off_account_id`, migration
    `2026_12_11_000002`); the dialog shows it and cannot change it, and
    Write off is refused until one is set. `InvoiceWriteOff::accountIdFor()`
    ignores a stored account that is not one of the company's own active
    expense accounts.
- **IZ-7, built 2026-12-11.** A "More" menu on the invoice page.
  - **Clone** (Accounts, `Account\Services\InvoiceCloner`): a draft in the
    source invoice's own company, dated today, with the same customer,
    product, section and note lines and taxes. Today's rate, never the old
    confirmed rate; no number, payments or order links. It needs the create
    permission in that company and membership (`mayClone()`, repeated in the
    service). An archived customer is refused.
  - **Make recurring** (Invoices, contributed through `InvoiceSchemaRegistry`
    slot `view.more`): opens the new recurring invoice form filled in from the
    invoice. Nothing is saved until the form is saved. The id in the address
    is read through the scoped model in the current company. Lines without a
    product are left out, with a notice, because the template form has no
    account field.
  - **View journal entry** (Accounting, same slot): a posted invoice only,
    for someone who may open journal entries in a company with Accounting.
  - Credit note and Reverse stay where they were: moving working buttons was
    not needed for the new items.
  - Tests: accounts `Workflows/InvoiceCloneTest`, invoices
    `RecurringInvoiceTemplateTest` (two cases), accounting
    `Filament/InvoiceJournalEntryLinkTest`.

## Why

On 2026-12-11 the user asked to "log onto Zoho Books, open an invoice, also
open an unpaid invoice to see all that is on the flow ... on a paid invoice,
click send email ... what shows when you click on share invoice ... and some
nice to haves, then create a plan to implement them one by one". HiTrace runs
Zoho and DEKA side by side (`docs/planned/03-zoho-books-sync-plan.md`), so
whatever Zoho does on an invoice that DEKA does not is what that client
notices first.

The walkthrough used HiTrace's live Zoho organisation and was view only.
Overdue invoice INV-2250883 and paid invoice INV-2250881 were opened. The
Reminders, Record Payment, more (⋯) and Share menus and the Send Email
screen were opened and then closed without choosing anything. No email was
sent and no share link was generated. Screenshots are in `.playwright-mcp/`,
which is not committed because they show client data.

## What Zoho shows

### Unpaid or overdue invoice

- **Toolbar:** Edit · Send Email · Share · Reminders ▾ · PDF/Print ▾ ·
  Record Payment ▾ · ⋯
- **Reminders ▾:** Send Email (a manual reminder), Stop Reminders (for this
  invoice), Expected Payment Date.
- **Record Payment ▾:** Record Payment, Write Off.
- **⋯ menu:** Make Recurring, Create Credit Note, Clone, View Journal,
  Delete, Invoice Preferences.
- **"What's next?" banner** at the top, worded for the invoice's state.
  Overdue: "Payment is overdue. Send a payment reminder or record payment",
  with a Record Payment button. Below it: "Get paid faster by setting up
  online payment gateways".
- **Payments Received (n)** panel, collapsed. Opened, it lists each payment:
  date, applied on, payment number (a link), reference, status, payment
  mode and amount, with a ⋯ menu per row.
- **The invoice document itself** carries a corner ribbon (Overdue, Paid)
  and "Balance Due" under the number. Under the total it shows "Payment
  Made (−) 2,000.00" and a shaded "Balance Due" row.
- **Below the document:** "PDF Template: 'Standard Template' Change", then
  "More Information" (salesperson, email recipients), then the journal
  entry ("Amount is displayed in your base currency GHS").
- **The left side** is the invoice list itself, filtered (Unpaid Invoices).
  Each row shows the customer, number, date, amount and a coloured status
  such as "Overdue by 16 days", "Due in 12 days" or "Partially paid".

### Paid invoice

The same page with a shorter toolbar: Edit · Send Email · Share ·
PDF/Print · ⋯. Reminders and Record Payment are gone. The ribbon says Paid,
the Payments Received panel lists the payment, and Balance Due shows 0.00.

### Send Email (paid invoice)

A full page titled "Email To <customer>":

- **From:** the company name and address.
- **Send To**, with Bcc on request.
- **Cc:** the sender, filled in by default.
- **Subject:** "Invoice - INV-2250881 from HiTrace Solutions Ltd".
- **Rich-text body, branded:** the logo, a coloured band reading "Invoice
  #INV-2250881", then "Dear <name>, Thank you for your business. Your invoice
  can be viewed, printed and downloaded as PDF from the link below. You can
  also choose to pay it online." It ends with an **amount card** (Invoice
  amount, Invoice No, Invoice Date, Due Date), a **PAY NOW** button and the
  signature.
- **Checkboxes:** "Attach Customer Statement" (off) and "Attach Invoice PDF"
  (on, shown with the PDF's name), plus an Attachments ▾ menu for adding
  more files.
- Buttons: Send, Cancel.

### Share invoice

A dialog titled "Share Invoice Link":

- **Visibility ▾**, with two choices:
  - *Public:* anyone with the link sees the complete invoice until the link
    expires.
  - *Private & Secure:* the customer sees the invoice only through the
    customer portal.
- A warning that anyone who has the link can view, print or download the
  invoice.
- **Link Expiration Date**, required. It defaults to three months ahead.
- Buttons: **Generate Link** and **Disable All Active Links**.

## What DEKA already has

These work today and only need matching, not building:

- Print & Send. It confirms a draft first, and it is hidden on a cancelled
  invoice.
- Send reminder, manual, for a posted invoice past its due date.
- Automatic reminders, opt-in per company (plan #10 C).
- Preview and print receipt.
- Record payment (Pay), with Paid now, bank charges and remembered
  payment way.
- Credit note from invoice.
- Reverse, cancel, reset to draft.
- Recurring invoice templates (Z4).
- A Payments page on the invoice (`ManagePayments`).
- The invoices list shows how many days a row is overdue.

## Plan, one piece at a time

The pieces are ordered smallest and most visible first. Each is its own
hotfix, because HiTrace raised this and HiTrace work ships as hotfixes
(project rule, 2026-11-25). Each piece follows the project's four-place rule:
a why-comment, a test, a change-log entry and, where it guards something, a
protected decision.

| # | Piece | What it does in DEKA | Size |
| --- | --- | --- | --- |
| IZ-1 | Payments on the invoice | A "Payments received (n)" section on the invoice page: date, number (links to the payment), reference, way paid, amount. It reads the invoice's own reconciled payments, filtered by the invoice's company. It is hidden from someone who may not view payments. | S |
| IZ-2 | What's next | One line under the header, worded for the state: draft → "Confirm it, or send it (sending confirms it)"; posted and due → "Send it or record a payment"; overdue → "Payment is overdue. Send a reminder or record a payment"; paid or cancelled → nothing. Its buttons are the existing actions, so their permission and visibility rules apply unchanged. | S |
| IZ-3 | Status ribbon and balance due | On the on-screen document: a corner ribbon (Draft, Overdue, Partly paid, Paid, Cancelled), "Payment made (−)" and a shaded "Balance due" under the total. The printed PDF gets the balance rows; whether it also gets the ribbon is IZ-D1. | S |
| IZ-4 | Invoice email layout | Print & Send's default body becomes the card layout: the logo, then "Invoice #…", the greeting, then the amount, number, invoice date and due date. Three switches: Attach invoice PDF (on), Attach customer statement (off), Copy me (Cc the sender). Every value goes through `e()`, as the protected decision of 2026-11-26 requires. Mail still goes through `CompanyMailer` and `Partner::recipientsForCompany()`. The statement attachment waits on a customer statement PDF; see IZ-D2. | M |
| IZ-5 | Reminders menu per invoice | Group the existing Send reminder with two new items. **Stop reminders:** automatic reminders skip this invoice until it is switched back on. **Expected payment date:** a date and a note, shown on the invoice and in the list, and usable in Aged receivables. Both are stored in an accounts table of their own, keyed by move, and are not fillable from the API. Changing either is logged in the invoice's history. | M |
| IZ-6 | Write off the rest | "Record payment ▾ Write off" for a posted customer invoice with a balance due. It posts the balance to an account the company chooses (bad debts or discounts allowed), with a required reason. The period lock applies (`PeriodLock`), as do the Company Admin or permission check, membership of the company, and the read-only guard. It goes through the reconcile path that payments use, never through editing residuals by hand. | M |
| IZ-7 | More menu | A ⋯ group holding the existing Credit note and Reverse plus three new items. **Clone:** a new draft in the same company, dated today, with the same lines and today's rate; never another company's. **Make recurring:** opens a new recurring template filled in from this invoice. **View journal entry:** shown only to someone who may view journal entries. | S–M |
| IZ-8 | Share link | A link that opens the invoice and its PDF without signing in, for when email is not used (WhatsApp is common). It expires (90 days by default, never more than a year). The token is stored hashed, is per invoice and can be revoked; "Disable all links" revokes them all. Opening one is rate limited and recorded. The page shows that one invoice only, with no other customer or company data, and is never indexed. Only someone who may send the invoice may make a link. A link to a cancelled or deleted invoice answers 404. "Private" (through the customer portal) waits for the Website portal; see IZ-D4. | L |
| IZ-9 | Pay now | An online payment button in the email and on the share page. It needs a payment gateway (Paystack, Flutterwave, Mobile Money), so it gets its own plan once a client asks for it. Not in this plan. | — |

A nice-to-have not in this list is Zoho's split view: the invoice list stays
on the left while one invoice is open on the right. It is a large layout
change, so it goes to `docs/ux-findings.md` instead.

## Decisions for the user

- **IZ-D1.** Should the status ribbon print on the PDF too? Zoho prints it.
  Recommended: on screen only, because a printed "Paid" stamp is read as a
  receipt.
- **IZ-D2.** Should a customer statement PDF be built so it can be attached
  (IZ-4)? Recommended: yes, as a small step of its own, reusing the
  aged-balance data.
- **IZ-D3.** Which account should Write off post to? Recommended: the company
  picks it once in accounting settings (per company, never the shared
  settings store). The write-off dialog then shows it but does not let it
  be changed.
- **IZ-D4.** Should share links be public only for now? Recommended: yes,
  with the Private option added when the customer portal is switched on.
- **IZ-D5.** Who may write off? Recommended: Company Admin, or a new
  `write_off_invoice` permission that no template grants by default.
- **IZ-D6.** In what order should the pieces be built? Recommended: IZ-1,
  IZ-2 and IZ-3 together as one small hotfix, then IZ-4, IZ-5, IZ-7, IZ-6
  and IZ-8.
