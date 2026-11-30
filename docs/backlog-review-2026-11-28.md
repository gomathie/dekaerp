# Backlog review — 2026-11-28

The owner delegated remaining business decisions while away for seven hours.
This is the review index; an item is complete only after its checks and records
are finished. Nothing here authorizes deployment. User changes to `LICENSE`
and the untracked `.claude/` folder are outside this work.

| Item | Branch | Status |
| --- | --- | --- |
| A — DEKA bank/cash/Mobile Money statement template | `feature/r4-statement` | Verified; existing implementation retained |
| B — Zoho receipts and bills | `feature/zoho-receipts-bills` | Implemented and verified within the documented unpaid-bill scope |
| C — bulk/automatic reminders and PDF | `feature/invoice-reminders` | Implemented and verified; uncommitted |
| D — quick-create customer currency | `feature/quick-customer-currency` | Implemented and verified; uncommitted |
| E — simpler Company Admin user creation | `feature/company-admin-add-user` | Implemented and verified; uncommitted |
| F — vendor bill Paid now | `feature/vendor-bill-paid-now` | Implemented and verified; uncommitted |
| G — monthly company summary PDF | Not started | Pending |
| H — per-company SMTP/SMS | Not started | Pending |
| I — CR-10 review | Not started | Pending |
| J — landing page | `gomathie/deka-landing` (separate repo, folder `../deka-landing`) | Lives outside this repo (user, 2026-11-30) |

## Decisions for review

- A follows the owner's explicit selection of the bank template, superseding
  the pasted task's customer-statement wording.
- F: keep vendor payments as drafts, consistent with the existing protected
  decision; the new entry flow must use the existing payment service.
- H: initial provider choices are SMTP, Twilio SMS and Africa's Talking SMS.
  No credentials, paid accounts or live sending are part of implementation.
  A failing company override must never fall back to the application provider.
  Research references: [Twilio Messages API](https://www.twilio.com/docs/messaging/api/message-resource)
  and [Africa's Talking SMS setup](https://help.africastalking.com/en/articles/2258472-how-do-i-start-sending-messages).
- J: no invented prices, testimonials or product screenshots. Use the brief's
  approved claims and existing branding. Hosting remains a review/deployment step.

## A — verified implementation

Worktree: `C:/Users/gomat/Downloads/DEV PROJECTS/DEKA ERP/dekaerp-r4-statement`.
No new source changes were necessary. Updated the existing change log and plan
with the final suite result; those two documentation edits remain uncommitted.

Verification: local database `aureuserp_testing_r4_statement`; AccountingFeature
**136 passed, 365 assertions**, exit 0. Pint `--dirty --format agent` passed.
All seven touched page locale files passed `php -l`.
`translations:check --plugin=accounting` passed six locale checks with no failures.
`git diff --check` passed. No production operations were performed.

Review note: this branch is behind develop and contains pre-existing commits.
Integrate it carefully alongside subsequent accounting changes. Its pre-existing
HEAD commit has an attribution-only subject; this session did not rewrite it.

## B — implemented and verified

Sales receipt normalization already existed and remains the shared source for
invoice/payment totals. Added optional bill parsing, purchase tax mapping keys,
bill import through the existing invoice builder, monthly bill comparison and
unmatched-document/trial-balance coverage. Draft/void bills retain their states.
Settled bills are refused before writes because importing them without their
vendor payments would invent outstanding payables. Vendor-payment import is
not yet implemented; this limitation must remain visible during review.

Tests use invented fixture data only and dedicated local database
`aureuserp_testing_zoho_receipts_bills`. Company 5 and managed databases have
not been used. Source-only Docker snapshots exclude environment files.

Affected Zoho run: **45 cases, 199 assertions**, exit 0, 1408.18 seconds.
All 45 cases were marked with the same warning: phpdotenv attempted to read
the snapshot's absent `.env`. Added an empty file only in the disposable Docker
volume, then started `SaleFeature` with the latest source and added tests.
The final Sales suite passed **283 tests, 1,084 assertions**, exit 0,
969.70 seconds. It included the later malformed-section, expanded-status and
taxable-bill cases. After localizing the messages, final focused runs passed
**7 tests / 66 assertions** and **2 tests / 4 assertions**, exit 0, with no
warnings. The second run explicitly covered the malformed sections omitted by
the earlier Windows-shell filter. All six Sales translation checks passed.

Final review covered company-filtered product/contact/tax mappings, purchase
tax purpose, bill period-lock dates, cut-off filtering, per-document rollback
and Zoho IDs, unchanged expense posting, and exclusion of duplicate bank-side
transactions. No new SQL dialect dependency, schema change or package was added.
New bill messages and the monthly comparison label are in all seven locales;
their syntax checks, locale-presence test and Pint passed. `git diff --check`
passed. No browser pass was performed. Work remains uncommitted for review.

Files: four existing Zoho services, `ZohoImportTest.php`, seven
`resources/lang/*/filament/pages/zoho-import.php` files, AGENTS, release notes,
agent reminders, change log, UX findings and this review index. The existing
runner is reused unchanged. The shared Laravel/Filament workflow also received
the verified Docker snapshot/testing procedure, with a dated changelog entry.

## C — implemented and verified, 2026-11-29

Branch `feature/invoice-reminders`, checkout `.worktrees/invoice-reminders`,
from develop. The parent checkout remains on item B. Local worktree artifacts
are excluded through `.git/info/exclude`; no tracked ignore rule was changed.

Implemented the existing reminder's shared-layout PDF attachment in memory,
bulk queueing from invoice lists, an opt-in Company Admin schedule, a delivery
ledger and a daily command. Defaults: off, 7 overdue days, adjustable 1–365,
no batch of reminders dated before activation. Automatic reminders deduplicate
by invoice/due date; bulk reminders by invoice/day, with 200 selected rows max.
Queued work rechecks eligibility and the responsible user's current authority.
Original web/API authentication and forced company context are restored.
Posted invoice selection has its own server-side refusal against deletion.

Migration `2026_11_28_211147_add_invoice_reminders` adds four fields to the
existing accounting company settings and the reminder delivery table. It does
not change accounting entries. Schedule: 08:00 in the application's timezone.
Known send failures retry through the queue. A worker that stops while sending
leaves an uncertain delivery for operator review instead of automatically
repeating it; review the email log before a manual resend.

Verification: `aureuserp_testing_invoice_reminders`. Initial affected
run: 24 passed, 2 failed, 90 assertions. Fixed missing permission names so they
deny rather than throw, and preserved API context across synchronous jobs.
Rerun: **28 passed, 104 assertions**, exit 0, 61.83 seconds. All 19 PHP files
passed syntax checks and explicit-file Pint. Broader suites included additional
Company Admin and actual-module integration cases.
Accounts suite: **716 passed, 2,252 assertions**, exit 0, 907.19 seconds.
Invoices suite: **104 passed, 447 assertions**, exit 0, 220.78 seconds. Final reminder file: **23 passed, 97
assertions**, exit 0, before the final native selection cap; bounded selection
cases passed afterward: **6 tests, 37 assertions**, no failures or errors. The invoice-list selection cap of 200 also
applies to draft bulk deletion. All six Accounts translation checks and final diff review passed;
no browser pass performed.

Details and rollback are in that checkout's `docs/change-log.md`; its release
notes, agent reminders, protected decisions, flow plan and UX findings are
updated. Test logs are in Docker volume `dekaerp-reminders-work` under
`storage/logs/reminders-account.*` and `reminders-invoice.*`.

## Local tooling contribution

Created `.agents/skills/pest-testing/SKILL.md` in the parent checkout to supply
the missing project-local Pest 4 workflow. The skill-creator validator passed.
It is local/ignored rather than an application dependency. Updated the shared
Laravel/Filament workflow with source snapshots, empty test-only environment
files, independent vendor temporary files, native-shell quoting and explicit
Pint file lists for Windows worktrees. No production configuration changed.

## D — implemented and verified, 2026-11-29

Branch `feature/quick-customer-currency`, checkout
`.worktrees/quick-customer-currency`, from develop. The invoice's short customer
dialog reuses the full contact currency field. Quotations already show it
through CustomerResource; selection now applies DocumentCurrency and the
existing line conversion handler. Empty/unusable defaults preserve the current
currency. All existing translated labels are reused; no dependency or schema
change. Tests exercise the actual dialogs, including inactive and unpermitted
currency refusal. Focused run: **8 passed, 61 assertions**, exit 0 (84.14 seconds),
DB `aureuserp_testing_quick_customer_currency`. Syntax checks passed for all five
PHP files. Required Pint dirty check and explicit-file formatting passed.
Accounts and Sales suites passed against the formatted source. No browser
pass or production operations. Implementation and tests remain uncommitted.
Accounts currency suite: **697 passed, 2,191 assertions**, 979.97 seconds.
Sales suite: **276 passed, 1,067 assertions**, 926.52 seconds, exit 0. Final diff review passed.

## E — implemented and verified, 2026-11-29

Branch `feature/company-admin-add-user`, checkout `.worktrees/company-admin-add-user`,
from develop. One short Company Admin modal offers invitation by default when
enabled, or a password set now with a required change at sign-in. Uses the
active company and existing assignable role templates; More options retains
the full form. Reuses the seat lock, invitation service, shared after-commit
sender and tenant-role assigner. Client company/account flags are ignored.
All seven locales are included. No schema or application dependency changes.

Focused tests: **15 passed, 165 assertions**, exit 0, 19.96 seconds, DB
`aureuserp_testing_company_admin_add_user`. Initial fixture failures are recorded
in that branch's change log. All 13 PHP files passed syntax checks and Pint.
Full Security suite passed: **218 tests, 918 assertions**, exit 0 (116.47 seconds). All six locale checks, Pint and final diff review passed. The earlier attempt
was not executed because automatic approval review hit a usage limit. Review
became available again and the checks resumed on the next continuation.
No production operations, browser pass or live mail; work remains uncommitted.
Testing skill corrected from installed Laravel 13 source and observed callback behavior: the test transaction manager can execute after-commit callbacks at application commit, even with a wrapping test transaction. Validator passed.

## F — implemented and verified, 2026-11-29

Branch `feature/vendor-bill-paid-now`, checkout `.worktrees/vendor-bill-paid-now`,
from develop. Shared invoice/bill payment fields; vendor Paid now confirms the
bill and prepares a linked draft payment. The bill remains unpaid until that
payment is reviewed, posted and applied. No paid event or reconciliation is
emitted for the draft. Existing Record payment keeps its current behavior.
The existing payment register and payment permission remain
in use; a locked fresh bill rejects replays. All seven locales explain the
remaining review step. No schema or dependency changes.

Initial affected run: 27 passed, 4 failed, 159 assertions. Fixed the generated
payment's in-process default and form error mapping; corrected the negative
tenant fixture to use an ordinary actor. Rerun passed on dedicated local DB
`aureuserp_testing_vendor_bill_paid_now`. All 16 PHP files passed syntax checks
and Pint. Full Accounts suite: **701 passed, 2,215 assertions**, exit 0 (887.85 seconds). All six locale checks, final Pint and diff review passed. No browser
pass, production activity or live payments. Work remains uncommitted.
F affected rerun: **31 passed, 173 assertions**, exit 0 (92.50 seconds). Full Accounts suite and locales passed on the same dedicated local database.
