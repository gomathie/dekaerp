# Backlog review — 2026-11-28

The owner delegated remaining business decisions while away for seven hours.
This is the review index; an item is complete only after its checks and records
are finished. Nothing here authorizes deployment. User changes to `LICENSE`
and the untracked `.claude/` folder are outside this work.

| Item | Branch | Status |
| --- | --- | --- |
| A — DEKA bank/cash/Mobile Money statement template | `feature/r4-statement` | Verified; existing implementation retained |
| B — Zoho receipts and bills | `feature/zoho-receipts-bills` | Implemented and verified within the documented unpaid-bill scope |
| C — bulk/automatic reminders and PDF | `feature/invoice-reminders` | In progress in `.worktrees/invoice-reminders` |
| D — quick-create customer currency | Not started | Pending |
| E — simpler Company Admin user creation | Not started | Pending |
| F — vendor bill Paid now | Not started | Pending |
| G — monthly company summary PDF | Not started | Pending |
| H — per-company SMTP/SMS | Not started | Pending |
| I — CR-10 review | Not started | Pending |
| J — landing page | Not started | Pending |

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

Verification so far: `aureuserp_testing_invoice_reminders`. Initial affected
run: 24 passed, 2 failed, 90 assertions. Fixed missing permission names so they
deny rather than throw, and preserved API context across synchronous jobs.
Rerun: **28 passed, 104 assertions**, exit 0, 61.83 seconds. All 19 PHP files
passed syntax checks and explicit-file Pint. Accounts and Invoices suites are
running with additional Company Admin and actual-module integration cases.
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
