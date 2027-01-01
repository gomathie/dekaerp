# Zoho Books sync (DEKA to Zoho, one way)

Status: **in progress** (user, 2026-12-07: "yes now. start and save the plan,
show me the mock up then go ahead"). Raised for HiTrace's parallel run.
Decisions below were delegated to the agent the same day ("all decisions are
yours"); each can be changed by the user.

## 1. Goal

What staff confirm, change or delete in DEKA appears in the company's Zoho
Books by itself. DEKA is where people work. Zoho is a copy. This ends the
double entry of the HiTrace parallel run; the Zoho comparison page stays as
the check that both sides agree.

Not a goal: bringing changes made in Zoho back into DEKA.

## 2. What already exists

- `Sale\Services\ZohoImport\*`: the one-time import, its comparison page and
  `sales_zoho_import_records`, which links a Zoho id to the DEKA record it
  became (contacts, items, taxes, accounts, invoices, payments, expenses).
- Expenses are written only by `Account\Services\ExpenseRecorder`; invoices
  post through `MoveWorkflow`; payments through `PaymentRegistrar`.
- Per-company providers with an encrypted options bag and "test before it is
  used": `Support\Services\CompanyMailer`, `CompanySms`.
- Queue work on Laravel Cloud is delivered at least once and a scaled-down
  worker gets 90 s (see the import's 45 s steps).

## 3. Decisions

| # | Decision | Why |
|---|---|---|
| ZS-D1 | One direction, DEKA to Zoho | Two-way sync creates conflicts nobody can resolve on a phone. |
| ZS-D2 | First version sends customers, customer invoices, payments received and expenses | That is what HiTrace enters every day. Quotations, credit notes, bills and items wait for a real need. |
| ZS-D3 | Only confirmed documents are sent. A draft never reaches Zoho | A draft can still change or vanish. |
| ZS-D4 | Invoice cancelled or reset to draft: voided in Zoho. Confirmed again: updated and marked sent. Deleted: deleted in Zoho | Mirrors what the clerk did; a void keeps Zoho's number. |
| ZS-D5 | Payment or expense cancelled or deleted: deleted in Zoho | Zoho has no "cancelled" payment. |
| ZS-D6 | DEKA's own numbers are used in Zoho (invoice and expense reference) | One number to quote to a customer. |
| ZS-D7 | A failed send never blocks the clerk. The record is saved in DEKA and listed under "Not sent to Zoho" with a plain reason and Retry | DEKA is the source of truth; Zoho being down must not stop work. |
| ZS-D8 | Vendor-agnostic storage: a `provider` column and an encrypted options bag, table `sales_books_connections` | Standing rule: never name a column after one vendor. Zoho Books is the first provider. |
| ZS-D9 | Connected with Zoho's own sign-in (OAuth), by a Company Admin who is a member of that company, or a Super Admin. DEKA never sees a Zoho password | Tokens can be revoked in Zoho at any time. |
| ZS-D10 | One DEKA-wide Zoho API client (id and secret in the environment), not one per company | One click for the client instead of a developer console visit. |
| ZS-D11 | Records the import brought in are updated through their existing link, never created again | No duplicates. |
| ZS-D12 | Nothing dated before the connection is sent on connect. Only what is confirmed, changed or deleted afterwards | The import already loaded history; a bulk resend would burn the daily call limit and risk duplicates. |
| ZS-D13 | The daily call limit is respected: when Zoho answers "limit reached", sending pauses until the next day and the page says so | HiTrace is on Zoho's free plan. |
| ZS-D14 | Accounts, taxes and paid-from accounts are matched through the import's links first, then by exact name. No match: the record waits under "Not sent" with the missing match named | Never guess an account in someone's books. |

## 4. How it works

1. **Connect.** Sales › Configuration › "Zoho Books". The button opens
   Zoho's consent page. Zoho returns to DEKA with a one-time code; DEKA
   exchanges it for a refresh token, reads the organisation list, and the
   admin picks the organisation. A test call must pass before the connection
   is active.
2. **Outbox.** When a record is confirmed, changed, cancelled or deleted, a
   row is written to `sales_books_sync_items` (company, record, action,
   status). Several changes to one record before it is sent collapse into
   one row.
3. **Send.** A queued job takes the oldest waiting rows of a company, in
   steps of at most 45 s, and calls Zoho. Success stores Zoho's id in
   `sales_zoho_import_records`. Failure stores a short reason and a retry
   time (three automatic tries, then it waits for a person).
4. **See.** The Zoho Books page shows: connected organisation, sent today,
   waiting, not sent. An invoice, payment and expense page shows one small
   line: "In Zoho Books" or "Not sent to Zoho: reason".

## 5. Security

- Tokens and the options bag are encrypted, never shown, never logged, never
  sent to Sentry. Errors keep a code and Zoho's message only.
- The OAuth `state` is random, kept in the session and bound to the company
  and user; the callback refuses anything else.
- Calls go only to Zoho's own hosts (allow-list per data centre). No URL
  comes from user input.
- Connect, disconnect, retry: Company Admin who is a member of that company,
  or Super Admin. A global role is not enough. The services check it, not
  only the page.
- The sender reads each record past the scopes by its own key and the outbox
  row's company, and sends only records of that company.
- Outbox status changes are query updates, so a job with no user is not
  refused for a read-only company; nothing is written into tenant documents.
- Disconnect deletes the tokens. Links to Zoho ids stay, so a reconnect does
  not duplicate.

## 6. Work packages

| # | Package | State |
|---|---|---|
| ZS-0 | Plan and mockup | Done 2026-12-07 |
| ZS-1 | Connection: tables, OAuth, organisation choice, test, disconnect, page | Done 2026-12-07 (unreleased) |
| ZS-2 | Outbox and sender; customers and invoices (create, update, void, delete) | Done 2026-12-07 (unreleased) |
| ZS-3 | Payments received | Done 2026-12-07 (unreleased) |
| ZS-4 | Expenses | Done 2026-12-07 (unreleased) |
| ZS-5 | "Not sent" list with Retry; status line on records; daily-limit pause | Done 2026-12-07 (unreleased; status line on customer invoices only) |
| ZS-6 | HiTrace go-live: Zoho API client, environment values, connect, one live invoice checked on both sides | Needs the user (section 7) |
| ZS-7 | "Bring in from Zoho": the one-time import fed by the connection instead of an uploaded export file (user, 2026-12-07) | Approved 2026-12-14 (owner: build it); also fetch receipts and attachments read-only (UX U114). *Widened 2026-12-16 into ZS-8, see §7b* |
| ZS-8 | Pull from Zoho, ongoing, per company and per record type (§7b) | Decided 2026-12-16 (owner); not built |

## 7. What the user must do once

1. In Zoho's API console (api-console.zoho.com), create a "Server-based
   Application" named DEKA with the redirect address
   `https://cloud.dekacentral.com/admin/settings/zoho-books`.
2. Put its client id and secret in Laravel Cloud as `ZOHO_BOOKS_CLIENT_ID`
   and `ZOHO_BOOKS_CLIENT_SECRET` (no comment on the same line).
3. A HiTrace administrator presses Connect and signs in to Zoho.

## 7a. Bring in from Zoho (ZS-7, proposed)

User, 2026-12-07: "can the zoho sync bring in invoices from zoho, and also
pull any needed data to make it easy to migrate?" Yes, as a second option on
the same page, for migration only:

- The connection reads the same records the export file holds (accounts,
  taxes, bank accounts, items, contacts, estimates, invoices, payments,
  bills, expenses) and hands them to the existing importer, so every import
  rule stays one rule: mapping approved first, totals checked, Zoho numbers
  kept, one-time initial load with its cut-off.
- Not continuous. Zoho to DEKA all the time would be two-way sync (ZS-D1):
  the same invoice changed on both sides has no right answer.
- Zoho gives line items only one document per call, and the free plan
  allows about 1,000 calls a day. Reading is therefore resumable and may
  take more than a day for large books; the page shows progress.
- Needs read scopes added to the sign-in (bills, vendor payments, estimates,
  items), so a company connected before ZS-7 presses Connect again.
- Super Admin starts it, as today's import.

## 7b. Pull from Zoho, ongoing (ZS-8, decided 2026-12-16)

Owner, 2026-12-16: "I should be able to decide to pull items from zoho books
and choose to not send deka over to zoho books". Answers given the same day
to the follow-up questions:

| # | Decision | Answer |
| --- | --- | --- |
| ZS-D15 | What can be pulled | Items, contacts, invoices and bills, and payments |
| ZS-D16 | How a company chooses | Two switches on the Zoho connection page: "Send DEKA to Zoho" and "Pull from Zoho", set by whoever manages the connection (`BooksSync::mayManage()`). Sending off: no new outbox rows; rows already queued stay, unsent |
| ZS-D17 | No document counted twice | **One master per record type.** For each type (items, contacts, invoices, bills, payments) the company says where it is entered: Zoho or DEKA. DEKA sends only the types it masters and pulls only the types Zoho masters. A record pulled from Zoho is never sent back |
| ZS-D18 | When | A "Pull from Zoho now" button, and an hourly run while the switch is on; both count against Zoho's daily call limit and share the ZS-5 pause |
| ZS-D19 | A pulled document changed or voided in Zoho | DEKA follows Zoho with a trail: reset the copy to draft, apply Zoho's version and post again, reason "changed in Zoho" in its history; a void cancels it. In a locked month nothing is changed: the document is listed for an accountant on the comparison page |

What this changes (to build with the owner's agreement already given):

- **Supersedes in part ZS-D1 (one way) and the protected decision "Zoho
  Books import, one-time initial load"** for companies that switch pull on.
  The one-time import and its cut-off stay for the first load; ZS-8 pulls
  only records created or changed in Zoho after the cut-off, through the
  same importer rules (approved mapping, Zoho rounding, totals checked,
  link per Zoho id, update through the link and never create again).
- Pulled money (invoices, bills, payments) is posted through the existing
  paths (`MoveWorkflow`, `PaymentRegistrar`, `ExpenseEntry`), with the
  period lock, read-only company guard and company scoping as for any
  write. A job has no user: it runs under `CompanyContext::runFor()` with
  the connection's company and is skipped and logged for a read-only
  company, never forced.
- A record type mastered in Zoho is shown read-only in DEKA (edit hidden and
  refused in the service), so nobody types into the copy.
- Not built yet. Effort estimate: 6-9 days, after ZS-6 go-live.

## 8. Open questions

- ZS-Q1: *Answered 2026-12-14 from Zoho's own documentation:* the Free
  plan allows 1,000 API requests a day per organisation, 100 a minute
  (HTTP 429 above that) and 5 at once; Zoho can raise the daily limit on
  request. Paid plans allow more. Sources:
  zoho.com/books/api/v4/introduction and the help article "What is the per
  day API calls limit?" (zoho.com/us/books/kb/automation/per-day-api-limit.html).
  The sender's daily-limit pause (ZS-5) already handles a 429.
- ZS-Q2: whether HiTrace wants quotations sent too. *Answered 2026-12-14
  (owner): yes.* Confirmed (sent) quotations go to Zoho as estimates,
  through the same outbox; a new step after ZS-6, each send counts
  against Zoho's daily limit. *When (owner, 2026-12-14):* once it is sent
  to the customer (emailed or marked sent); drafts never go. Later changes
  update the estimate; a cancelled quotation is voided in Zoho (the
  invoice pattern, ZS-D3/D4).

## 9. Handoff log

- 2026-12-07 (user): "there will be different companies using zoho": yes,
  and ZS-D10 already covers it. The client id names DEKA the application,
  not a company. Each company presses Connect and signs in to its own Zoho
  organisation; its tokens are stored for that company alone. A company
  needs no developer console. The user creates the one client, guided.
- 2026-12-07: plan written, mockup published. Protected decision "Zoho Books
  import, one-time initial load" stays in force; this plan replaces only the
  manual double entry after the cut-off.
