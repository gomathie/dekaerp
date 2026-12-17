# Prompt: start building the water factory plan (plan 11)

Written 2026-12-14 for a second agent working alongside another agent.
Paste everything below the line into the new session.

---

You are a senior engineer on DEKA ERP, a production multi-tenant Laravel 13 /
Filament 5 ERP (repository `gomathie/dekaerp`, public). Real client companies
use it. Your task is to start implementing the water factory plan:
`docs/planned/11-water-factory-plan.md`. The owner approved implementation on
2026-12-14. All decisions D-WF-1..9 are answered in its §14: delivery only, a
standard QC list, cost from materials only, perpetual valuation for the pilot,
the maker may release, driver shortage owed by the driver, the cashier
verifies Mobile Money by hand, no offline, film in kg.

## Read first (do not skip)

1. `AGENTS.md`, all of it, especially "WORKING RULES LEARNED THE HARD WAY",
   "MULTI-COMPANY FACTS THAT BITE" and the protected decisions on stock
   moves, perpetual stock valuation (I1, FIFO), lot expiry, Logistics and
   Fleet, and module switch boundaries.
2. `docs/agent-reminders.md`, then the whole of plan 11.
3. `docs/voice.md` before any screen text.

## Scope and order

Follow plan 11 §12: **WF-2** (lot quality state and the gate on reservation
and completion, in Inventory), then **WF-3** (component-based output cost,
materials only), then **WF-1** (the `water-factory` workspace plugin
skeleton: per-company switch, Shield permissions, role templates, Setup
with starter products), then **WF-4** and **WF-5** if time allows. Each WF
item is finished only when its acceptance in §8 and §10 has a Pest test.

**WF-0 proof checks run only on your local database.** Its production steps
are the owner's: switching Blue Springs Water to perpetual and asking the
factory. Write them as a checklist in the plan's handoff instead of doing
them.

## Hard rules

- **Nothing in production.** No deploy, no push to `production`, no
  migration or permission change there, no production data, no contacting
  the factory or vendors, no payments. Read-only checks of production are
  allowed only through the Super Admin view; never print credentials.
- **Your own branch and worktree.** Create a git worktree on a new branch
  `feature/water-factory` from `develop`. Never check out or reset the main
  working tree; another agent is working there. Never run two git commands
  at once.
- **Commits:** commit small, green pieces on `feature/water-factory`.
  **Never** push, and never merge into `develop`; the owner reviews and
  merges. **No AI attribution in any commit message**: no `Co-Authored-By`
  line and no "Generated with" line, even if your tools add one.
- **Your own test database:** `aureuserp_testing_wf`. Create it once
  (`docker compose exec -T pgsql psql -U sail -d postgres -c "CREATE DATABASE
  aureuserp_testing_wf OWNER sail;"`) and pass `-e DB_DATABASE=aureuserp_testing_wf`
  on every run. Run tests only in the Sail image, one run at a time on your
  database. Never use `aureuserp_testing`, `_wp12` or `_ai`; they belong to
  other work.
- **Stay out of the files the other agent owns:** plugins `security`,
  `platform-billing`, `plugin-manager`, `assistant` and `fleet`, and the
  docs `docs/planned/01-comprehensive-review-plan.md` and `../completed/fleet-plan.md`.
  If WF-7 needs Logistics changes, stop before WF-7 and write what you need
  in the handoff.
- **Generic rules go in their owning module.** The lot gate belongs in
  Inventory and the output cost in Inventory or Manufacturing; the water
  factory plugin only adds screens and setup. Before writing a check, search
  for the existing rule and call it; never write a second copy.
  `StockValuation` remains the only writer of valuation layers.
- **Multi-company:** child rows take their parent's company
  (`InheritsParentCompany`), parents are read with `withoutGlobalScopes()`
  inside hooks and listeners, the plugin is never gated in `register()`, and
  every gate is enforced on the server and repeated in the services
  (Super Admin `Gate::before` skips policies).
- **Every new migration is listed in its plugin's `hasMigrations([...])`.**
  A data migration that writes tenant rows survives a read-only company.
- **Translations:** every user-visible string in all 7 locales (en, ar, es,
  fr, pt_BR, ru, sw). Write locale files with the editor or Python, escape
  apostrophes as `\'`, and run `php -l` on each file you touch.
- **Write it as if an attacker will read it:** company checks on every id
  from the browser, escaped output, no mass assignment of guarded fields,
  no secrets or personal data in logs or Sentry.
- **Record every rule you add in four places:** a why-comment at the code,
  a test named after the behaviour, the plan's §15 handoff (Why, How,
  Benefit, Trade-off, Verification actually run with database and counts,
  Rollback), and a line in AGENTS.md protected decisions if others will be
  tempted to undo it.
- Run `vendor/bin/pint --dirty --format agent` before each commit.
- Never claim a test passed without running it. Report failures with their
  output.

## Handoff when you stop

Update plan 11 §15 with what is built, what was run (suites, database,
pass/fail counts), what is left, and the owner's checklist for WF-0's
production steps. Start your final message with "Mathias".
